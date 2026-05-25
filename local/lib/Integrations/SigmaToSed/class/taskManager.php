<?php
namespace Local\Integrations\SigmaToSed;

use Bitrix\Main;
use Local\Integrations\Tools;


class TaskManager 
{
    const LOGS_MAIN_URL = CS_PATH_BITRIX_ROOT.'/local/log/integrations/sigmatosed/closetasks';
    const LOGS_BASE_FILE_NAME = '/closed';

    const DURATION_THEME_CLOSE = 3 * (24 * 60 * 60);          // 3 day

    const AR_DEAL_THEMES_TO_CLOSE =  
    [
		'3221577', 			// Консультация по заключению/изменению/расторжению договора энергоснабжения
		'3221583',			// Консультация по расчётам/начислению по счёту-фактуре/текущим платежам
		'3221586', 			// Консультация по оплате/долгам/ограничениям/пене/возврат денежных средств
		'3221590', 			// Консультация по замене/опломбировке/поверке прибора учёта и трансформаторов
		'3221591', 			// Заявление на замену/опломбировку/поверку прибора учёта и трансформаторов 
		'3221593', 			// Консультация по переходу на ЭДО
		'3221595', 			// Консультация по оформлению рассрочек/коммерческого кредита/гарантийного письма
		'3221597', 			// Консультация по переходу в Энергосбытовую Компанию "Новая Энергия" (фикс)
    ];

    const MS_BY_THEMES = 'Основная задача и текущее обращение [B]успешно завершены.[/B]'. 
                            ' Условие: Истечение [B]72 часов[/B] с момента последнего комментария в задаче';
    const MS_BY_SED_STATUS = 'Основная задача и текущее обращение [B]успешно завершены.[/B]'.
                            ' Условие: Получен окончательный [B]итоговый ответ[/B] из СЭД';
    const MS_ERROR_CLOSE = '[B]Ошибка[/B] при попытке закрыть задачу данного обращения';

    private static $logger;
    private static $svDeals;
    private static $svTasks;
    private static $svComments;
    private static $svTimeline;

    public function __construct()
    {
        $logFile = self::LOGS_MAIN_URL . self::LOGS_BASE_FILE_NAME;
        self::$logger = new Tools\Loggers\LogToFile($logFile);
        self::$svDeals = new Tools\Deals\DealService();
        self::$svTasks = new Tools\Tasks\TaskService();
        self::$svComments = new Tools\Comments\CommentService();
        self::$svTimeline = new Tools\Timeline\TimelineService();
    }


    public function Execute()
    {
        if ( !\Bitrix\Main\Loader::includeModule("crm") ||
            !\Bitrix\Main\Loader::includeModule("tasks") ) 
        {
            self::$logger->logData('Can not include some CRM modules...', [], true);
            return false;
        }

        $dealsByThemes = self::$svDeals->getDealsByThemesAndSemanticStages(self::AR_DEAL_THEMES_TO_CLOSE, ['P']);

        $couplesByThemes = self::getCouplesDealTask($dealsByThemes, $taskOrder = ['ID' => 'ASC']);  // Первая задача в обращении

        $couplesToCloseByConditions = self::getCouplesToCloseByConditions($couplesByThemes);
        self::$logger->logData('Couples of Deal-Task to close by Themes & Conditions:', $couplesToCloseByConditions);
        
        $dealsBySedStatus = self::$svDeals->getDealsBySedAnswerStatusAndSemanticStages([CS_LI_STATUS_SED_FINISH], ['P']);

        $couplesToCloseBySedStatus = self::getCouplesDealTask($dealsBySedStatus, $taskOrder = ['ID' => 'ASC']);  // Первая задача в обращении
        self::$logger->logData('Couples of Deal-Task to close by Sed Answer Status:', $couplesToCloseBySedStatus);

        $res1 = self::closeCouplesWithTimelineComment($couplesToCloseByConditions, self::MS_BY_THEMES);
        $res2 = self::closeCouplesWithTimelineComment($couplesToCloseBySedStatus, self::MS_BY_SED_STATUS);
        
        $notClosedTasks = [] + $res1 + $res2;
        if (isset($notClosedTasks) && count($notClosedTasks) > 0) {
            self::$logger->logData('Can not close some Couples of Deal-Task ...', $notClosedTasks, true);
            return;
        }

        self::$logger->logData('All Tasks have been closed with Success!', [], true);
    }

    
    private static function getCouplesDealTask($deals = [], $taskOrder) {  
        $result = [];
        if (!isset($deals) || count($deals) === 0) return $result;
        
        foreach($deals as $dealID) 
        {
            $taskID = self::$svTasks->getTaskByParentDeal($dealID, $taskOrder);
            if (!$taskID) $taskID = 0;
            $result[$dealID] = $taskID;
        }    
        unset($dealID);

        return $result;
    }

    private static function getCouplesToCloseByConditions($couples = []) {      // couple = [$dealID => $taskID]
        $couplesToClose = [];
        if (!isset($couples) || count($couples) === 0) return $couplesToClose;

        foreach($couples as $dealID => $taskID) {
            $taskObject = self::$svTasks::getTaskInstance($taskID, CS_USER_ADMIN_ID);

            if (!$taskObject) {
                $couplesToClose[$dealID] = $taskID;
                continue;
            }

            $task = $taskObject->getData();
            $taskComments = self::$svComments->getTaskSortedComments($task['ID'], $order = ['POST_DATE' => 'ASC']);

            $isNeedToCloseTask = self::checkCommentsByConditionsToCloseTask($taskComments);
            if ($isNeedToCloseTask) {
                $couplesToClose[$dealID] = $taskID;
            }
        }    
        unset($taskID);

        return $couplesToClose;
    }

    private static function checkCommentsByConditionsToCloseTask(array $comments = []) : bool
    {
        if (!isset($comments) || count($comments) === 0) return false;

        $userSigmaId = CS_USER_SIGMA_ID;
        $userAdminId = CS_USER_ADMIN_ID;
        $duration = self::DURATION_THEME_CLOSE;
        
        $isLastPostOfUserBitrix = false;
        foreach($comments as $comment)
        {
            $authorId = $comment['AUTHOR_ID'];
            if ($authorId == $userAdminId) continue;

            if ($authorId == $userSigmaId) {
                $isLastPostOfUserBitrix = false;
            } else {
                $isLastPostOfUserBitrix = true;
            }

            $lastComment = $comment;
        }    
        unset($comment);

        if (!$isLastPostOfUserBitrix) return false;

        $dateObject = new \DateTime($lastComment['POST_DATE']);
        $postTimestamp = $dateObject->getTimestamp();

        $dateObject = new \DateTime();
        $nowTimestamp = $dateObject->getTimestamp();

        $diff = $nowTimestamp - $postTimestamp;
        if ($diff < $duration) return false;

        return true;
    }

    private static function closeCouplesWithTimelineComment($couples = [], $message = '') {
        $closedCouples = [];
        $notClosedCouples = [];
        if (!isset($couples) || count($couples) === 0) return $notClosedCouples;
        
        $userId = CS_USER_ADMIN_ID;

        foreach($couples as $dealID => $taskID) {
            $res = self::$svTasks->closeTask($taskID);
            if ($res === false) {
                $notClosedCouples[$dealID] = $taskID;
                self::$svTimeline->commentToDeal($dealID, self::MS_ERROR_CLOSE, $userId);
                continue;
            }

            $closedCouples[$dealID] = $taskID;
            self::$svTimeline->commentToDeal($dealID, $message, $userId);
        }    
        unset($taskID);

        self::$logger->logData('Couples of Deal-Task are closed:', $closedCouples);
        return $notClosedCouples;
    }

}

