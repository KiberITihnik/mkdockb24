<?php
use Bitrix\Main\Engine\ActionFilter;
use \Bitrix\Main\Engine\Contract\Controllerable;
use \Bitrix\Main\Loader;
use \Bitrix\Iblock\PropertyTable;
use Bitrix\Main\Type\DateTime;
use Bitrix\Tasks\Integration\Forum\Task\Comment;
use Lib\Handler;
use Lib\Event;
use Bitrix\Main\SystemException;

class HistoryZniComponent extends \CBitrixComponent  implements Controllerable
{
    private $IBLOCK_ID;
    private $IBLOCK_CODE    = 'HISTORY_ZNI';
    private $FILTER_ID      = 'history_zni_filter';
    private $GRID_ID        = 'history_zni_grid';
    private $classHistory;
    private $ROWS_ALL       = 0;
    private $filter_id_deal = 'CRM_DEAL_LIST_V12_C_1';

    const ROWS_PER_PAGE     = 100;
    const NAME_REPORT       = 'Отчёт на отражение сроков  реализации';

    public function configureActions()
    {
        return [
            'addCommentTask' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
            ],
            'excelHistory' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
            ],
            'startHistory' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
            ],
        ];
    }

    public function addCommentTaskAction(int $taskId, string $deadline, string $message, array $ufTaskCrm): void
    {
        if(trim($message) && Loader::includeModule('tasks') && Loader::includeModule('forum')){
            $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
            $result = Comment::add($taskId, [
                'AUTHOR_ID' => $userID,
                'POST_MESSAGE' => $message,
            ]);
            if($result->isSuccess()){
                $zni = 0;
                if(!empty($ufTaskCrm)){
                    foreach ($ufTaskCrm as $item) {
                        if(strpos($item,'D_') !== false){
                            $zni = preg_replace( '/[^0-9]/', '', $item);
                            break;
                        }
                    }
                }
                $dealData = Event\CrmDeal::getNewDatasDeal($zni, [Event\CrmDeal::UF_DATA_PLAN, Event\CrmDeal::UF_DATA_PLAN_FINISH]);
                $newDatePlanTimestamp = strtotime($deadline);

                $newDates = $dealData[Event\CrmDeal::UF_DATA_PLAN_FINISH];
                $stageId = $dealData['STAGE_ID'];
                $newDatePlanFinishTimestamp = strtotime($newDates);
                $result = Event\CrmDeal::logComparDatesDeal($zni, $stageId, $newDatePlanTimestamp, $newDatePlanFinishTimestamp);

                $logMessage = $result['logMessage'];
                $datePlanFinish = $result['datePlanFinish'];
                if (isset($logMessage)) {
                    $notifyDateShiftByEmail = Event\CrmDeal::notifyDateShiftByEmail($dealData, $newDates, $datePlanFinish, $zni);

                    self::addHistory((int)$zni, $datePlanFinish, $message, $datePlanFinish);
                } else {
                    self::addHistory((int)$zni, $deadline, $message);
                }

                Handler::setDateFieldDeal((int)$zni, $deadline, 'UF_DATA_PLAN');
            }
        }
    }

    public function excelHistoryAction(array $params): array
    {
        if (Loader::IncludeModule('crm') && Loader::IncludeModule('iblock') )
        {
            $filter_data_deal = self::getFilterOption();
            $entityResult = \CCrmDeal::GetListEx(
                ['ID' => 'DESC'],
                $filter_data_deal,
                false,
                ['iNumPage' => $params['PAGE'], 'nPageSize' => self::ROWS_PER_PAGE],
                ['ID', 'UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI']
            );
            $tipeDikumentaZni = self::getEnum('UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI');
            $excel = [];
            while($result = $entityResult->fetch()){
//                $excel[$result['ID']]['ID'] = $result['ID'];
                $excel[$result['ID']]['TYPE'] = $tipeDikumentaZni[$result['UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI']];
            }

            self::saveJsonFileData(self::getHistoryZNI($excel));
            $params['CURRENT']+=self::ROWS_PER_PAGE;
            $params['PAGE']++;
            if($params['CURRENT'] >=$params['ROWS_ALL']){
                $params['STATUS'] = 'FINISH';
                $params['URL'] = self::saveFileXLSX();
                $params['FILE_NAME'] = end(explode('/', $params['URL']));
            }
        }
        return $params;
    }

    private function getHistoryZNI(array $ids): array
    {
        $result = $taskStage = $startTask = $termStage = [];
        Loader::includeModule("iblock");
        $elements = \Bitrix\Iblock\Elements\ElementHistoryzniTable::getList([
            'order'     => ['ID_ZNI_VALUE' => 'DESC', 'ID' => 'DESC'],
            'select'    => ['ID', 'NAME', 'ID_ZNI_' => 'ID_ZNI', 'STADIYA_ZNI_' => 'STADIYA_ZNI', 'ID_STAGE_SISTEMNYY_' => 'ID_STAGE_SISTEMNYY', 'PLANOVAYA_DATA_ZAVERSHENIYA_' => 'PLANOVAYA_DATA_ZAVERSHENIYA', 'FAKTICHESKAYA_DATA_ZAVERSHENIYA_' => 'FAKTICHESKAYA_DATA_ZAVERSHENIYA', 'PROGNOZ_' => 'PROGNOZ', 'NACHALO_STADII_' => 'NACHALO_STADII'],
            'filter'    => ['ID_ZNI_VALUE' => array_keys($ids)],
        ])->fetchAll();

        $termStage = Handler::getListPlan();
        if($elements){
            foreach ($elements as $element) {

                $key = $element['ID_ZNI_VALUE'].$element['ID_STAGE_SISTEMNYY_VALUE'];

                $result[$key]['ID'] = $element['ID_ZNI_VALUE'];
                $result[$key]['TYPE'] = $ids[$element['ID_ZNI_VALUE']]['TYPE'];
                $result[$key]['STAGE'] = $element['STADIYA_ZNI_VALUE'];
                $result[$key]['TERM'] = $termStage[$element['ID_STAGE_SISTEMNYY_VALUE']] ?? '?';
                $result[$key]['FAKT_DLINA_PLAN'] += $element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE'] ? Handler::getWorkingDaysDifference(self::convertDateFormat($element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']), self::convertDateFormat($element['PLANOVAYA_DATA_ZAVERSHENIYA_VALUE'])) : 0;
                $result[$key]['FAKT_DLINA_PROG'] += $element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE'] ? Handler::getWorkingDaysDifference(self::convertDateFormat($element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']), self::convertDateFormat($element['PROGNOZ_VALUE'])) : 0;

                $statusSdvig = $taskStage[$element['ID_STAGE_SISTEMNYY_VALUE']] ? $taskStage[$element['ID_STAGE_SISTEMNYY_VALUE']] : Handler::getListParamsTask($element['ID_STAGE_SISTEMNYY_VALUE'], $element['ID_ZNI_VALUE'])['STATUS'];
                $taskStage[$element['ID_STAGE_SISTEMNYY_VALUE']] = $statusSdvig;

                if(!isset($result[$key]['DLIN_STAGE'])){
                    $result[$key]['DLIN_STAGE'] = 0;
                }

                if(!$startTask[$element['ID_ZNI_VALUE'].'-'.self::convertDateFormat($element['PROGNOZ_VALUE'])]){
                    $startTask = array_merge($startTask, self::getTaskStartData($element['ID_ZNI_VALUE']));
                }

                if($element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']){

                    $result[$key]['DLIN_STAGE'] += !$statusSdvig ?
                        abs(Handler::getWorkingDaysDifference(self::convertDateFormat($element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']), self::convertDateFormat($element['NACHALO_STADII_VALUE']), false)) :
                        abs(Handler::getWorkingDaysDifference(self::convertDateFormat($element['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']), (string)$startTask[$element['ID_ZNI_VALUE'].'-'.self::convertDateFormat($element['PROGNOZ_VALUE'])], false));
                }

                if(!isset($result[$key]['COUNT_ITERACIU_SDVIG'])){
                    $result[$key]['COUNT_ITERACIU_SDVIG'] = -1;
                }

                if($statusSdvig){
                    $result[$key]['COUNT_ITERACIU_SDVIG']++;
                }else{
                    $result[$key]['COUNT_ITERACIU_SDVIG'] = 0;
                }

                $result[$key]['COUNT_ITERACIU']++;
            }
        }
        return $result;
    }

    private function getEnum(string $code): array
    {
        $result = [];
        $rsEnum = CUserFieldEnum::GetList(array(), array("USER_FIELD_NAME"=>$code));
        while($arEnum = $rsEnum->GetNext()){
            $result[$arEnum['ID']] = $arEnum['VALUE'];
        }
        return  $result;
    }

    private function getTaskStartData(int $id): array
    {
        $data = [];
        if(Loader::includeModule("tasks")){
            $tasks = \Bitrix\Tasks\Internals\TaskTable::getList([
                "filter" => ["UF_CRM_TASK" => 'D_'.$id, "TAG_LIST_NAME" => Lib\Event\Task::tag],
                'select' => ['ID', 'START_DATE_PLAN', 'DEADLINE', 'TAG_LIST_'=> 'TAG_LIST', 'CREATED_DATE']
            ])->fetchAll();
            foreach ($tasks as $task){
                $data[$id.'-'.$task['DEADLINE']->format('d.m.Y')] = $task['START_DATE_PLAN'] ? $task['START_DATE_PLAN']->format('d.m.Y') : $task['CREATED_DATE']->format('d.m.Y');
            }
        }
        return $data;

    }

    public function startHistoryAction(string $id): array
    {
        \Bitrix\Main\UI\Extension::load("ui.progressbar");
        $rowsAll  = self::getRowsAll();
        return [
            'ID' => $id,
            'STATUS' => 'PROGRESS',
            'PAGE' => 1,
            'ROWS_ALL' => $rowsAll,
            'CURRENT' => 0
        ];

    }

    private function saveFileXLSX() : string
    {
        $writer = new Lib\XLSXWriter();
        $writer->setAuthor('УЭС');

        $filename = '/upload/'.self::NAME_REPORT.'.xlsx';
        $header = [
            'Номер ЗНИ' => 'string',
            'Тип документа ЗНИ' => 'string',
            'Стадия' => 'string',
            'Дни' => 'string',
            'Факт. длительность  от плановой, раб. дн.' => 'string',
            'Факт. длительность от прогноза, раб. дн.' => 'string',
            'Длительность по стадии фактическая, раб. дн.' => 'string',
            'Кол-во итераций сдвига прогноза – в динамике' => 'string',
            'Кол-во итераций' => 'string',
        ];
        $writer->writeSheetHeader(
            self::NAME_REPORT, $header,
            $col_options = ['widths'=>[20,60,60,20,20,20,20,20], 'wrap_text'=>true]
        );
        $zni  = [];
        if(file_exists(__DIR__.'/zni.json')){
            $zni = json_decode(\Bitrix\Main\IO\File::getFileContents(__DIR__.'/zni.json'),true);
            unlink(__DIR__.'/zni.json');
        }

        if(!empty($zni)){
            foreach ($zni as $row) {
                $writer->writeSheetRow(self::NAME_REPORT, (array)$row);
            }
        }

        $writer->writeToFile($_SERVER['DOCUMENT_ROOT'].$filename);
        return $filename;
    }

    private function saveJsonFileData(array $data) : void
    {
        $zni = [];
        if(file_exists(__DIR__.'/zni.json'))
            $zni = json_decode(\Bitrix\Main\IO\File::getFileContents(__DIR__.'/zni.json'),true);

        \Bitrix\Main\IO\File::putFileContents(__DIR__.'/zni.json', json_encode(array_merge((array)$zni, $data)));

    }

    private function getRowsAll(): int
    {
        $rows = 0;
        if (Loader::IncludeModule('crm') ) {
            $filter_data_deal = self::getFilterOption();
            $entityResult = \CCrmDeal::GetListEx(
                ['ID' => 'DESC'],
                $filter_data_deal,
                false,
                false,
                ['ID']
            );
            $rows = $entityResult->SelectedRowsCount();
        }
        return (int)$rows;
    }

    private function getFilterOption(): array
    {
        $filterOption = new Bitrix\Main\UI\Filter\Options($this->filter_id_deal);
        $filterOption->getFilter(['CHECK_PERMISSIONS' => 'N', 'CATEGORY_ID' => 1]);
        return \Bitrix\Main\Application::getInstance()->getSession()['CRM_GRID_DATA'][$this->filter_id_deal]['FILTER'];
    }

    public static function addHistory(int $zni, string $deadline, string $message, string $messageDatePlanFinish = null): bool
    {
        if ($zni == 0) {
            throw new SystemException('Invalid ZNI value: 0');
        }

        $el = new \CIBlockElement;
        $elements = \Bitrix\Iblock\Elements\ElementHistoryzniTable::getList([
            'order'     => ['ID' => 'DESC'],
            'select'    => [
                'ID',
                'NAME',
                'ID_ZNI_' => 'ID_ZNI',
                'NACHALO_STADII_' => 'NACHALO_STADII',
                'STADIYA_ZNI_' => 'STADIYA_ZNI',
                'ID_STAGE_SISTEMNYY_' => 'ID_STAGE_SISTEMNYY',
                'PLANOVAYA_DATA_ZAVERSHENIYA_' => 'PLANOVAYA_DATA_ZAVERSHENIYA',
                'FAKTICHESKAYA_DATA_ZAVERSHENIYA_' => 'FAKTICHESKAYA_DATA_ZAVERSHENIYA',
                'UF_DATA_PLAN_FINISH_' => 'UF_DATA_PLAN_FINISH',
            ],
            'filter'    => ['ID_ZNI_VALUE' => $zni],
            'limit'     => 1
        ])->fetch();

        if (!$elements) {
            throw new SystemException('No elements found for the given ZNI value.');
        }
        file_put_contents("/home/bitrix/www/local/log/logDeal.log", "categoryId = " . print_r($elements, true) . PHP_EOL, FILE_APPEND);

        $PROP = [
            'STADIYA_ZNI' => $elements['STADIYA_ZNI_VALUE'],
            'NACHALO_STADII' => self::convertDateFormat($elements['NACHALO_STADII_VALUE']),
            'PLANOVAYA_DATA_ZAVERSHENIYA' => self::convertDateFormat($elements['PLANOVAYA_DATA_ZAVERSHENIYA_VALUE']),
            'PROGNOZ' => $deadline,
            'ID_ZNI' => $zni,
            'ID_STAGE_SISTEMNYY' => $elements['ID_STAGE_SISTEMNYY_VALUE'],
            'PRICHINA_IZMENENIYA_SROKOV' => $message,
            'UF_DATA_PLAN_FINISH' => $messageDatePlanFinish,
        ];
        $arLoadProductArray = [
            "IBLOCK_ID"      => \Bitrix\Iblock\IblockTable::getList(['filter'=>['CODE'=>IBLOCK_CODE_LIST_ZNI]])->Fetch()["ID"],
            "PROPERTY_VALUES"=> $PROP,
            "NAME"           => $elements['NAME'],
            "ACTIVE"         => "Y",
        ];
        if ($el->Add($arLoadProductArray)) {
            return true;
        } else {
            throw new SystemException('Failed to add element to the history.');
        }
    }

    private function createGridParamsMap(): array
    {
        $this->IBLOCK_ID = self::getIdByCode($this->IBLOCK_CODE);
        return [
            'GRID_ID' => $this->GRID_ID,
            'FILTER_ID' => $this->FILTER_ID,
        ];
    }

    private static function getIdByCode(string $code): int
    {
        return (int)\Bitrix\Iblock\IblockTable::getList(['filter'=>['CODE'=>$code]])->Fetch()["ID"];
    }

    private function createColumns(): array
    {
        $properties = PropertyTable::getList([
            'filter' => [
                'IBLOCK_ID' => $this->IBLOCK_ID,
                '!CODE' => ['ID_ZNI', 'ID_STAGE_SISTEMNYY'],
            ],
            'order'=>['SORT' => 'DESC']
        ]);
        $gridCols = [];
        while ($property = $properties->fetch()) {
            $gridCols[] = [
                'id' => $property['CODE'],
                'name' => $property['NAME'],
                'sort' => $property['SORT'],
                'default' => true,
            ];
        }

        return $gridCols;
    }

    private function createRows(): array
    {
        $this->classHistory = \Bitrix\Iblock\Iblock::wakeUp($this->IBLOCK_ID)->getEntityDataClass();
        $elementLists = $this->classHistory::getList([
            'order' => ['ID' => 'DESC'],
            'select' => [
                'ID',
                'STADIYA_ZNI_' => 'STADIYA_ZNI',
                'NACHALO_STADII_' => 'NACHALO_STADII',
                'PLANOVAYA_DATA_ZAVERSHENIYA_' => 'PLANOVAYA_DATA_ZAVERSHENIYA',
                'FAKTICHESKAYA_DATA_ZAVERSHENIYA_' => 'FAKTICHESKAYA_DATA_ZAVERSHENIYA',
                'PROGNOZ_' => 'PROGNOZ',
                'PRICHINA_IZMENENIYA_SROKOV_' => 'PRICHINA_IZMENENIYA_SROKOV',
                'ID_ZNI_' => 'ID_ZNI',
                'UF_DATA_PLAN_FINISH_' => 'UF_DATA_PLAN_FINISH',
            ],
            'filter' => [
                'ID_ZNI_VALUE' => $this->arParams['ID']
            ]
        ])->fetchAll();
        $rowsResult = [];

        foreach ($elementLists as $key => $elementList) {
            $rowsResult[$key]['data']['STADIYA_ZNI']                        = $elementList['STADIYA_ZNI_VALUE'];
            $rowsResult[$key]['data']['NACHALO_STADII']                     = self::convertDateFormat($elementList['NACHALO_STADII_VALUE']);
            $rowsResult[$key]['data']['PLANOVAYA_DATA_ZAVERSHENIYA']        = self::convertDateFormat($elementList['PLANOVAYA_DATA_ZAVERSHENIYA_VALUE']);
            $rowsResult[$key]['data']['FAKTICHESKAYA_DATA_ZAVERSHENIYA']    = $key != 0 && empty($elementList['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']) ? '—' : self::convertDateFormat($elementList['FAKTICHESKAYA_DATA_ZAVERSHENIYA_VALUE']);
            $rowsResult[$key]['data']['PROGNOZ']                            = self::convertDateFormat($elementList['PROGNOZ_VALUE']);
            $rowsResult[$key]['data']['PRICHINA_IZMENENIYA_SROKOV']         = empty($elementList['PRICHINA_IZMENENIYA_SROKOV_VALUE']) ? '—' : $elementList['PRICHINA_IZMENENIYA_SROKOV_VALUE'];
            $rowsResult[$key]['data']['UF_DATA_PLAN_FINISH']                = $this->isDateValid($elementList['UF_DATA_PLAN_FINISH_VALUE']) ? $elementList['UF_DATA_PLAN_FINISH_VALUE'] : self::convertDateFormat($elementList['UF_DATA_PLAN_FINISH_VALUE']);
            $rowsResult[$key]['actions'] = [
                [
                    'text'    => 'Редактировать',
                    'onclick' => "window.open('/services/lists/".$this->IBLOCK_ID."/element/0/".$elementList['ID']."/', '_blank')",
                ],
            ];
            $rowsResult[$key]['id'] = $elementList['ID'];
        }

        return $rowsResult;
    }

    private static function convertDateFormat(?string $date): string
    {
        if(empty($date))
            return '';
        $dateTime = new DateTime($date, 'Y-m-d');
        return $dateTime->format('d.m.Y');
    }

    public function executeComponent(): void
    {
        Loader::includeModule("iblock");
        $this->arResult['GRID_PARAMS'] = $this->createGridParamsMap();
        $this->arResult['COLUMNS'] = $this->createColumns();
        $this->arResult['ROWS'] = $this->createRows();

        $this->IncludeComponentTemplate();
    }

    protected function isDateValid($date) {
        if (!is_string($date)) {
            return false;
        }
        $trimmedDate = trim($date);
        $dateTime = \DateTime::createFromFormat('d.m.Y', $trimmedDate);
        return $dateTime && $dateTime->format('d.m.Y') === $trimmedDate;
    }

}
