<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\Controllers;

use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Error;
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\Response;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Engine\Response\AjaxJson;
use BIT\QuickPhrases\Helpers\QuickPhrasesIblock;
use BIT\QuickPhrases\Helpers\DialogHelper;
use BIT\QuickPhrases\Helpers\ResultTask;

class QuickPhrasesController extends Controller
{
    private static $requiredModules = [
        'iblock',
    ];

    public function configureActions(): array
    {
        return [
            'loadPhrases' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                ],
            ],
        ];
    }

    /**
     * Запрос сформированных элементов для передачи EntitySelector.Dialog
     *
     * @return AjaxJson
     */
    public function loadDialogDataAction(): AjaxJson
    {
        $modulesIncluded = $this->checkModules();
        if (!$modulesIncluded->isEmpty()) {
            return AjaxJson::createError($modulesIncluded);
        }

        $dialogHelper = new DialogHelper();
        $tabs = $dialogHelper->getTabs();
        $items = $dialogHelper->getDialogItems();

        $dialogData = [
            'tabs' => $tabs,
            'items' => $items
        ];

        return AjaxJson::createSuccess($dialogData);
    }

    /**
     * Запрос на добавление сообщения из чата в результат задачи
     *
     * @return AjaxJson
     */
    public function resultMessageTaskDataAction($taskId): AjaxJson
    {
        $modulesIncluded = $this->checkModules();
        if (!$modulesIncluded->isEmpty()) {
            return AjaxJson::createError($modulesIncluded);
        }

        $resultTask = new ResultTask();
        $result = $resultTask->processLastMessageToTaskResult((int)$taskId);

        $dialogData = [
            '$result' => $result,
        ];

        return AjaxJson::createSuccess($dialogData);
    }

    /**
     * Проверка необходимых модулей
     *
     * @return ErrorCollection $errorCollection
     */
    private function checkModules(): ErrorCollection
    {
        $errorCollection = new ErrorCollection();

        foreach (self::$requiredModules as $moduleId) {
            if (!Loader::includeModule($moduleId)) {
                $error = new Error(
                    'Проблема с подключением модулей',
                    '',
                    [
                        "{$moduleId} не подключен",
                    ]
                );
                $errorCollection->add([$error]);
            }
        }

        return $errorCollection;
    }
}