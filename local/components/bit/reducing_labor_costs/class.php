<?php
use Bitrix\Main\Engine\ActionFilter;
use \Bitrix\Main\Engine\Contract\Controllerable;
use \Bitrix\Main\Errorable;
use \Bitrix\Main\Loader;
class ReducingLaborCostsComponent extends \CBitrixComponent  implements Controllerable, Errorable
{
    private $dealId;
    private $options;

    // Сумма плановых часов
    private $APH;
    // Инициатор ЗНИ
    private $IZNI;

    private $Divisions = [];
    private $reporitory;

    protected \Bitrix\Main\ErrorCollection $errorCollection;

    /**
     *
     * Заменить при переносе на бой
     */
    const SUM_REDUCING_COSTS = 'UF_CRM_ZNI_SUM_CORRECT'; //Заменить при переносе на бой
    const SUM_FACT_TIME = 'UF_CRM_1612504876460'; //Заменить при переносе на бой
    const SUM_FACT_HR_TIME = 'UF_CRM_1621241348'; //Заменить при переносе на бой
    const UF_ID_ACTIVITY = 'UF_CRM_ZNI_ID_ACTIVITY';
    const UF_FACT_SET = 'UF_CRM_ZNI_FACT_SET';
    const UF_HR_FACT = 'UF_CRM_ZNI_HR_FACT';
    const IBLOCK_ST = 82;// Список сокращение трудозатрат
    const Srednyaya_obshchaya_stavka_po_kompanii = 603;
    private $COSTS_STATUS;
    private $UF_FACT_SET_STATUS;
    private $UF_HR_FACT_STATUS;
    private $stageId = '';
    private function getOptions()
    {
        $default = [
            // Сумма плановых часов (Поле из сделки)
            'APH' => 'UF_CRM_1611753285416',
            // Инициатор ЗНИ (Поле из сделки)
            'IZNI' => 'UF_CRM_1614328010',
            // Список доступных подразделений
            'IBLOCK_DEP' => 81,
        ];
        $this->options = \Bitrix\Main\Config\Option::get('crm', 'BIT_RLC_OPTIONS', $default);
    }

    public function onPrepareComponentParams($arParams): array
    {
        $this->errorCollection = new \Bitrix\Main\ErrorCollection();
        return $arParams;
    }

    public function getErrors(): array
    {
        return $this->errorCollection->toArray();
    }

    public function getErrorByCode($code)
    {
        return $this->errorCollection->getErrorByCode($code);
    }

    public function configureActions()
    {
        return [
            'save' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\Csrf(),
                    new ActionFilter\HttpMethod([ActionFilter\HttpMethod::METHOD_POST]),
                ],
            ],
        ];
    }

    private function load($dealId)
    {
        \Bitrix\Main\Loader::includeModule('crm');
        \Bitrix\Main\Loader::includeModule('iblock');
        \Bitrix\Main\Loader::includeModule('intranet');

        $this->dealId = (int)$dealId;

        $this->getOptions();

        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($this->dealId);
        $this->APH = $deal->get($this->options['APH']) ?? 0;
        $this->IZNI = $deal->get($this->options['IZNI']) ?? 0;

        $this->COSTS_STATUS         = $deal->get(self::SUM_REDUCING_COSTS) ?? false;
        $this->UF_FACT_SET_STATUS   = $deal->get(self::UF_FACT_SET) ?? false;
        $this->UF_HR_FACT_STATUS    = $deal->get(self::UF_HR_FACT) ?? false;

        $this->stageId    = $deal->get('STAGE_ID');

        $this->reporitory = new \Bitrix\Iblock\Elements\ElementRLCTable();

        $this->loadDivisions();
    }

    public function executeComponent()
    {
        global $USER;

        $this->load($this->arParams['ENTITY_ID']);

        $this->arResult['DIVISIONS'] = $this->Divisions;
        $this->arResult['ROWS'] = $this->loadRows();
        $this->arResult['APH'] = $this->APH;
        $this->arResult['IZNI'] = $this->IZNI;
        $this->arResult['DEAL'] = $this->arParams['ENTITY_ID'];
        $this->arResult['STATUS'] = $this->COSTS_STATUS;
        $this->arResult['FACT_SET_STATUS'] = $this->UF_FACT_SET_STATUS;
        $this->arResult['HR_FACT_STATUS'] = $this->UF_HR_FACT_STATUS;

        $userReplaceManager = $this->getInitiatorManagerId();
        $hasAccess = $USER->GetID() == $this->IZNI || $USER->GetID() == $userReplaceManager['UF_REPLACEMENT_USER'] || $USER->GetID() == $userReplaceManager['ManagerId'] || $USER->IsAdmin();
        if ($hasAccess) {
            $allowedStages = ['C1:NEW', 'C1:10', 'C1:WON'];
            $isAllowedStage = in_array($this->stageId, $allowedStages);

            $status = ($USER->IsAdmin() || $isAllowedStage) ? true : ($this->COSTS_STATUS ? false : true);
            $statusZNI = $this->UF_FACT_SET_STATUS ? true : false;
            $statusHR = (CSite::InGroup([35]) && $this->UF_HR_FACT_STATUS) ? true : false;
            // Инициатор ЗНИ
            $this->arResult['EDITABLE'] = [
                'SHOW_MSG' => true,
                'INSERTING' => $status ?? $statusZNI,
                'DELETE' => $status,
                'DIVISION' => $status,
                'PLAN_RLC' => $status,
                'FACT_RLC' => $status ?? $statusZNI,
                'HR_FACT_RLC' => $statusHR,
            ];
        } elseif (CSite::InGroup([35]) && $this->arResult['HR_FACT_STATUS']) {
            $this->arResult['EDITABLE'] = [
                'SHOW_MSG' => true,
                'INSERTING' => false,
                'DELETE' => false,
                'DIVISION' => false,
                'PLAN_RLC' => false,
                'FACT_RLC' => false,
                'HR_FACT_RLC' => true,
            ];
        } else {
            // Останльные пользователи
            $this->arResult['EDITABLE'] = [
                'SHOW_MSG' => false,
                'INSERTING' => false,
                'DELETE' => false,
                'DIVISION' => false,
                'PLAN_RLC' => false,
                'FACT_RLC' => false,
                'HR_FACT_RLC' => false,
            ];
        }

        $this->includeComponentTemplate();
    }

    private function getInitiatorManagerId() {
        $num = 1;
        $userId = $this->IZNI;
        $result = [];
        if ($userId > 0) {
            CModule::IncludeModule("intranet");
            $dbUser = CUser::GetByID($userId);
            $arUser = $dbUser->Fetch();
            if ($arUser) {
                $result['UF_REPLACEMENT_USER'] = $arUser['UF_REPLACEMENT_USER'];
                $i = 0;
                $found = true;
                while ($i < $num && $found) {
                    $i++;
                    $found = false;
                    $arManagers = CIntranetUtils::GetDepartmentManager(
                        $arUser["UF_DEPARTMENT"],
                        $arUser["ID"],
                        true
                    );
                    if (!empty($arManagers)) {
                        $arUser = reset($arManagers);
                        $found = true;
                    }
                }
                if ($found) {
                    $result['ManagerId'] = $arUser["ID"];
                }
            }
        }
        return $result;
    }

    private function loadRows()
    {
        $elements = $this->reporitory::getList([
            'select' => [
                'ID',
                'DIVISION_' => 'DIVISION',
                'PLAN_RLC_' => 'PLAN_RLC',
                'FACT_RLC_' => 'FACT_RLC',
                'HR_FACT_RLC_' => 'HR_FACT_RLC',
                'DEAL_' => 'DEAL',
            ],
            'filter' => [
                'DEAL_VALUE' => $this->dealId,
            ],
            'order' => [
                'ID' => 'ASC',
            ],
        ])->fetchAll();
        $Rows = [];

        foreach ($elements as $element) {
            $Rows[] = [
                'ID' => (int)$element['ID'],
                'DIVISION' => (int)$element['DIVISION_IBLOCK_GENERIC_VALUE'],
                'PLAN_RLC' => $element['PLAN_RLC_IBLOCK_GENERIC_VALUE'] ? $element['PLAN_RLC_IBLOCK_GENERIC_VALUE'] : '',
                'FACT_RLC' => $element['FACT_RLC_IBLOCK_GENERIC_VALUE'] ? $element['FACT_RLC_IBLOCK_GENERIC_VALUE'] : '',
                'HR_FACT_RLC' => $element['HR_FACT_RLC_IBLOCK_GENERIC_VALUE'] ? $element['HR_FACT_RLC_IBLOCK_GENERIC_VALUE'] : '',
            ];
        }
        return $Rows;
    }

    /**
     * @param int $deal
     * @param int $sumPlanRlc
     * @return void
     */
    private function checkSumPlanPLC(int $deal, int $sumPlanRlc): void
    {
        $this->setDataStatusReducingCosts($deal, $sumPlanRlc == $this->APH);
    }

    /**
     * @param int $deal
     * @param bool $status
     * @return void
     */
    private function setDataStatusReducingCosts(int $deal, bool $status): void
    {

        Loader::includeModule('crm');
        Loader::includeModule('bizproc');
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($deal);
        $deal->set(self::SUM_REDUCING_COSTS, $status);
        $operation = $factory->getUpdateOperation($deal);
        $operation->disableCheckAccess();
        $operation->launch();
        $idActivityTask = (int)$deal->get(self::UF_ID_ACTIVITY);
        if($status && $idActivityTask > 0){
            $this->closeTaskUserActivity($idActivityTask);
        }
    }

    /**
     * @param int $idTask
     * @return void
     */
    private function closeTaskUserActivity(int $idTask): void
    {
        global $USER;
        $dbTask = CBPTaskService::GetList(
            array(),
            array("ID" => $idTask),
            false,
            false,
            array("ID", "WORKFLOW_ID", "ACTIVITY_NAME", "USER_ID")
        );
        if($task = $dbTask->fetch()){
            CBPDocument::SendExternalEvent($task['WORKFLOW_ID'], $task['ACTIVITY_NAME'], array("USER_ID"=>$USER->getID(), "APPROVE"=>true), $arErrors);
        }
    }

    /**
     * @param int $id
     * @return void
     */
    public static function setFactTime(int $id): void
    {
        Loader::includeModule('iblock');
        $classReduction = \Bitrix\Iblock\Iblock::wakeUp(self::IBLOCK_ST)->getEntityDataClass();
        $reductionLaborCostsResult = $classReduction::getList([
            'select' => ['ID', 'PLAN_RLC_' => 'PLAN_RLC', 'FACT_RLC_' => 'FACT_RLC', 'DEAL_' => 'DEAL'],
            'filter' => ['DEAL_VALUE' => $id],
        ]);
        $sumPlan = 0;
        while($listReduction = $reductionLaborCostsResult->fetch()){
            \CIBlockElement::SetPropertyValuesEx($listReduction['ID'], false,['FACT_RLC' => $listReduction['PLAN_RLC_VALUE']]);
            $sumPlan += $listReduction['PLAN_RLC_VALUE'];
        }

        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($id);
        $deal->set(self::SUM_FACT_TIME, $sumPlan);
        $operation = $factory->getUpdateOperation($deal);
        $operation->disableCheckAccess();
        $operation->launch();

    }
    public function saveAction($deal, $rows)
    {
        global $USER;

        $this->load($deal);

        $oldRows = $this->loadRows();

        // Функция для нормализации чисел
        $normalizeNumber = function($value) {
            if ($value === '' || $value === null) return '';
            return str_replace(',', '.', (string)$value);
        };

        // Удаляем
        foreach ($oldRows as $oldVal) {
            $findKey = $this->findArray($rows, 'ID', $oldVal['ID']);
            if ($findKey === false) {
                $this->reporitory::Delete($oldVal['ID']);
            }
        }
        // Создаём
        foreach ($rows as $val) {
            if (!isset($val['ID'])) {
                (new \CIBlockElement)->Add([
                    'NAME' => '0',
                    'IBLOCK_ID' => self::IBLOCK_ST,
                    'PROPERTY_VALUES' => [
                        'DIVISION' => $val['DIVISION'],
                        'DEAL' => $deal,
                        'PLAN_RLC' => $normalizeNumber($val['PLAN_RLC']),
                        'FACT_RLC' => $normalizeNumber($val['FACT_RLC'] ?? ''),
                        'HR_FACT_RLC' => $normalizeNumber($val['HR_FACT_RLC'] ?? ''),
                    ],
                ]);
            }
        }
        // Изменяем
        foreach ($rows as $val) {
            if (isset($val['ID'])) {
                $findKey = $this->findArray($oldRows, 'ID', $val['ID']);

                $PROP = $oldRows[$findKey];
                unset($PROP['ID']);

                $PROP['DEAL'] = $deal;

                if (isset($val['DIVISION']) && ($PROP['DIVISION'] != $val['DIVISION'])) {
                    $PROP['DIVISION'] = $val['DIVISION'];
                }

                if (isset($val['PLAN_RLC']) && ($PROP['PLAN_RLC'] != $val['PLAN_RLC'])) {
                    $PROP['PLAN_RLC'] = $normalizeNumber($val['PLAN_RLC']);
                }

                if (isset($val['FACT_RLC']) && ($PROP['FACT_RLC'] != $val['FACT_RLC'])) {
                    $PROP['FACT_RLC'] = $normalizeNumber($val['FACT_RLC']);
                }

                if (isset($val['HR_FACT_RLC']) && ($PROP['HR_FACT_RLC'] != $val['HR_FACT_RLC'])) {
                    $PROP['HR_FACT_RLC'] = $normalizeNumber($val['HR_FACT_RLC']);
                }

                (new \CIBlockElement)->Update((int)$val['ID'], [
                    'PROPERTY_VALUES' => $PROP,
                ]);
            }
        }

        // Нормализуем числа для расчетов
        $sumPlan = array_sum(array_map(function($v) use ($normalizeNumber) {
            return (float)$normalizeNumber($v['PLAN_RLC']);
        }, $rows));

        $sumFact = array_sum(array_map(function($v) use ($normalizeNumber) {
            return (float)$normalizeNumber($v['FACT_RLC'] ?? '');
        }, $rows));

        $sumFactHR = array_sum(array_map(function($v) use ($normalizeNumber) {
            return (float)$normalizeNumber($v['HR_FACT_RLC'] ?? '');
        }, $rows));

        $sumFactHR = $sumFactHR ?? 0;
        if($this->UF_HR_FACT_STATUS /*&& $sumFactHR > 0*/){
            $this->setDataStatusFactHRSetStatus($deal, false, $sumFactHR);
        }
        $sumFact = $sumFact ?? 0;
        if($this->UF_FACT_SET_STATUS || $this->stageId == 'C1:10' ||  $this->stageId == 'C1:WON' /*&& $sumFact > 0*/){
            $this->setDataStatusFactSetStatus($deal, false, $sumFact);
        }
        $this->checkSumPlanPLC($deal, $sumPlan);
        return true;
    }
    private function setDataStatusFactHRSetStatus(int $deal, bool $status, int $sum): void
    {
        Loader::includeModule('crm');
        Loader::includeModule('bizproc');
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($deal);
        $deal->set(self::UF_HR_FACT, $status);
        $deal->set(self::SUM_FACT_HR_TIME, $sum);
        $operation = $factory->getUpdateOperation($deal);
        $operation->disableCheckAccess();
        $operation->launch();
        $idActivityTask = (int)$deal->get(self::UF_ID_ACTIVITY);
        if($idActivityTask > 0){
            $this->closeTaskUserActivity($idActivityTask);
        }
    }
    private function setDataStatusFactSetStatus(int $deal, bool $status, float $sum): void
    {
        Loader::includeModule('crm');
        Loader::includeModule('bizproc');
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($deal);
        $deal->set(self::UF_FACT_SET, $status);
        $deal->set(self::SUM_FACT_TIME, $sum);
        if(!$this->UF_FACT_SET_STATUS && ($this->stageId == 'C1:10' ||  $this->stageId == 'C1:WON')){
            $deal->set('UF_CRM_1667203198170', ($sum*self::Srednyaya_obshchaya_stavka_po_kompanii));
        }
        $operation = $factory->getUpdateOperation($deal);
        $operation->disableCheckAccess();
        $operation->launch();
        $idActivityTask = (int)$deal->get(self::UF_ID_ACTIVITY);
        if($idActivityTask > 0){
            $this->closeTaskUserActivity($idActivityTask);
        }
    }

    private function findArray($array, $key, $value)
    {
        foreach ($array as $arKey => $arVal) {
            if (isset($arVal[$key]) && $arVal[$key] == $value) {
                return $arKey;
            }
        }
        return false;
    }

    private function loadDivisions()
    {
        $rsSect  = \CIBlockSection::GetList(
            [
                'NAME' => 'ASC',
            ],
            [
                'IBLOCK_ID' => $this->options['IBLOCK_DEP'],
            ],
            false,
            [
                'ID',
                'NAME',
            ],
        );
        while ($arSect = $rsSect->GetNext()) {
            $this->Divisions[] = [
                'ID' => (int)$arSect['ID'],
                'NAME' => $arSect['~NAME'],
            ];
        }
    }
}
