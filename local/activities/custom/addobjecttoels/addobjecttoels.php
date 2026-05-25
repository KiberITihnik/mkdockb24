<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();
use Bitrix\Crm\Service;

class CBPAddObjectToELS extends CBPActivity {
    public function __construct($name) {
        parent::__construct($name);
        // Определим свойство действия ElsId
        // Оно может быть задано в визуальном редакторе при
        // помещении действия в шаблон бизнес-процесса
        $this->arProperties = array('ElsId' => '', 'CompanyId' => '');
    }

    // Исполняющийся метод действия
    public function Execute() {
        if (!\Bitrix\Main\Loader::includeModule('crm')) return CBPActivityExecutionStatus::Closed;

        $elsID = $this->ElsId;
        $companyID = $this->CompanyId;
        if (!$elsID || !$companyID) {
            $this->WriteToTrackingService('Не заполнено хотя бы одно обязательное поле.', 0, CBPTrackingType::Error);
            return CBPActivityExecutionStatus::Closed;
        }
        $factoryCompany = Service\Container::getInstance()->getFactory(CCrmOwnerType::Company);
        $factoryDeal = Service\Container::getInstance()->getFactory(CCrmOwnerType::Deal);
        $itemCompany = $factoryCompany->getItem($companyID);
        $itemsDeal = $factoryDeal->getItems(['filter' => ['COMPANY_ID' => $companyID], 'select' => ['ID']]);
        $itemCompany->set('PARENT_ID_136', $elsID);
        foreach ($itemsDeal as $deal) {
            $deal->set('PARENT_ID_136', $elsID);
            $deal->save();
        }
        $itemCompany->save();

        return CBPActivityExecutionStatus::Closed;
    }

    // Статический метод возвращает HTML-код диалога настройки
    // свойств действия в визуальном редакторе. Если действие не имеет
    // свойств, то этот метод не нужен
    public static function GetPropertiesDialog($documentType, $activityName, $arWorkflowTemplate,$arWorkflowParameters, $arWorkflowVariables, $arCurrentValues = null, $formName = "") {
        $runtime = CBPRuntime::GetRuntime();

        if (!is_array($arWorkflowParameters)) $arWorkflowParameters = array();
        if (!is_array($arWorkflowVariables)) $arWorkflowVariables = array();

        // Если диалог открывается первый раз, то подгружаем значение
        // свойства, которое было сохранено в шаблоне бизнес-процесса
        if (!is_array($arCurrentValues)) {
            $arCurrentValues = array("els_id" => "", "company_id" => "");

            $arCurrentActivity= &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
            if (is_array($arCurrentActivity["Properties"])) {
                $arCurrentValues["els_id"] = $arCurrentActivity["Properties"]["ElsId"];
                $arCurrentValues["company_id"] = $arCurrentActivity["Properties"]["CompanyId"];
            }
        }

        // Код, формирующий диалог, расположен в отдельном файле
        // properties_dialog.php в папке действия.
        // Возвращаем этот код.
        return $runtime->ExecuteResourceFile(
            __FILE__,
            "properties_dialog.php",
            array(
                "arCurrentValues" => $arCurrentValues,
                "formName" => $formName,
            )
        );
    }

    // Статический метод получает введенные в диалоге настройки свойств
    // значения и сохраняет их в шаблоне бизнес-процесса. Если действие не
    // имеет свойств, то этот метод не нужен.
    public static function GetPropertiesDialogValues($documentType, $activityName, &$arWorkflowTemplate, &$arWorkflowParameters, &$arWorkflowVariables, $arCurrentValues, &$arErrors) {
        $arErrors = array();

        $runtime = CBPRuntime::GetRuntime();

        if (strlen($arCurrentValues["els_id"]) <= 0) {
            $arErrors[] = array(
                "code" => "emptyCode",
                "message" => "ЕЛС ID не заполнен",
            );
            return false;
        }
        if (strlen($arCurrentValues["company_id"]) <= 0) {
            $arErrors[] = array(
                "code" => "emptyCode",
                "message" => "ID объекта не заполнен",
            );
            return false;
        }

        $arProperties = array("ElsId" => $arCurrentValues["els_id"], "CompanyId" => $arCurrentValues["company_id"]);

        $arCurrentActivity = &CBPWorkflowTemplateLoader::FindActivityByName($arWorkflowTemplate, $activityName);
        $arCurrentActivity["Properties"] = $arProperties;

        return true;
    }
}