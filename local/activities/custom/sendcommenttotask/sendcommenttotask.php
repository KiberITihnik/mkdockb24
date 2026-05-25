<?php
use Bitrix\Bizproc\FieldType;
use Local\Tools\CTaskCommentItemOld;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

class CBPSendCommentToTask extends CBPActivity
{
    public function __construct($name)
    {
        parent::__construct($name);
        $this->arProperties = [
            "TASK_ID" => 0,
            "TEXT" => '',
            //"USER_ID" => CS_USER_ROBOT_ID
			"USER_ID" => '3873'
        ];
    }
    public function Execute()
    {
        $taskID = $this->__get('TASK_ID');
        $userID = $this->__get('USER_ID');
        $textComments = $this->__get('TEXT');
        if (!$taskID) {
            $this->WriteToTrackingService(GetMessage('Не заполнен id задачи'), 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }

        $chatId = CIMChat::GetEntityChat('TASKS_TASK', $taskID);
        if (empty($chatId)) {
            $this->WriteToTrackingService('Не удалось получить ID чата.', 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }

        if (empty($userID)) $userID = 3873;

        $addResult = CIMMessenger::Add([
            'TO_CHAT_ID' => $chatId,
            'FROM_USER_ID' => $userID,
            'MESSAGE'  => $textComments,
            'SKIP_USER_CHECK' => 'Y'
        ]);
        if ($addResult) {
            $this->WriteToTrackingService('Сообщение успешно добавлено в чат, ID сообщения: ' . print_r($addResult, true) . '.');
        } else {
            $this->WriteToTrackingService('При добавлении сообщения произошла ошибка.', 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }


        return CBPActivityExecutionStatus::Closed;
    }
    public static function GetPropertiesDialog($documentType, $activityName, $arWorkflowTemplate, $arWorkflowParameters, $arWorkflowVariables, $arCurrentValues = null, $formName = '')
    {
        $dialog = new \Bitrix\Bizproc\Activity\PropertiesDialog(__FILE__, [
            'documentType' => $documentType,
            'activityName' => $activityName,
            'workflowTemplate' => $arWorkflowTemplate,
            'workflowParameters' => $arWorkflowParameters,
            'workflowVariables' => $arWorkflowVariables,
            'currentValues' => $arCurrentValues
        ]);

        $dialog->setMap([
            'TASK_ID' => [
                'Name' => 'Номер задачи',
                'FieldName' => 'TASK_ID',
                'Type' => FieldType::INT,
                'Default' => 0
            ],
            'TEXT' => [
                'Name' => 'Текст комментария',
                'FieldName' => 'TEXT',
                'Type' => FieldType::STRING,
                'Default' => ''
            ],
            'USER_ID' => [
                'Name' => 'Пользователь',
                'FieldName' => 'USER_ID',
                'Type' => FieldType::STRING,
                'Default' => ''
            ],
        ]);

        return $dialog;
    }

    public static function GetPropertiesDialogValues($documentType, $activityName, &$arWorkflowTemplate, &$arWorkflowParameters, &$arWorkflowVariables, $arCurrentValues, &$errors)
    {
        $errors = [];
        $properties = $arCurrentValues;

        $errors = self::ValidateProperties($properties);
        if (count($errors) > 0) {
            return false;
        }

        $currentActivity = &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
        $currentActivity['Properties'] = $properties;

        return true;
    }
    public static function ValidateProperties($arTestProperties = array(), CBPWorkflowTemplateUser $user = null)
    {
        $errors = [];

        return array_merge($errors, parent::ValidateProperties($arTestProperties, $user));
    }
}