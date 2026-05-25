<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Bizproc\FieldType;
use Bitrix\Main\ErrorCollection;
use Bitrix\Bizproc\Activity\PropertiesDialog;
Use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Lib\Handler;

class CBPPlanDataYmsh extends BaseActivity
{
    /**
     * @see parent::_construct()
     * @param void
     */
    public function __construct($name)
    {
        parent::__construct($name);

        $this->arProperties = [
            "STAGE" => '',
            // return
            'data' => '',
        ];

        $this->SetPropertiesTypes([
            'data' => ['Type' => FieldType::STRING],
        ]);
    }

    /**
     * Return activity file path
     * @return string
     */
    protected static function getFileName(): string
    {
        return __FILE__;
    }

    /**
     * @param PropertiesDialog|null $dialog
     * @return array[]
     */
    public static function getPropertiesDialogMap(?PropertiesDialog $dialog = null): array
    {
        $map = [
            'STAGE' => [
                'Name' => 'Этап',
                'FieldName' => 'stage',
                'Type' => FieldType::INT,
                'Required' => true,
                'Options' => [],
            ],
        ];
        return $map;
    }

    /**
     * @return ErrorCollection
     */
    protected function internalExecute(): ErrorCollection
    {
        $errors = parent::internalExecute();

        $stageId = $this->STAGE;

        Loader::includeModule("iblock");
        $rowElement = \Bitrix\Iblock\Elements\ElementPlanTimeTable::getList([
            'select' => ['ID', 'NUMBER_STAGE_' => 'NUMBER_STAGE', 'TIME_JOBS_'=> 'TIME_JOBS'],
            'filter' => ['NUMBER_STAGE_VALUE' => $stageId],
            'order'  => ['ID' => 'ASC'],
        ]);
        $currentDate = (new DateTime())->format(\Bitrix\Main\Type\Date::getFormat());
        if($listElement = $rowElement->fetch()){
            $days = (int)$listElement['TIME_JOBS_VALUE'];
            $rootActivity = $this->GetRootActivity();
            $day_inst = $rootActivity->GetVariable("day_inst");
            if($days == 0 && !empty($day_inst))
                $days = $day_inst;

            $this->preparedProperties['data'] = Handler::addInDateBusinessDays($currentDate, $days);
        }else{
            $this->preparedProperties['data'] = $currentDate;
        }

        $this->log($stageId.' - '.$this->preparedProperties['data']);

        return $errors;
    }

}