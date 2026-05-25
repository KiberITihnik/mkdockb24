<?php

namespace ChelBit\CabinetIntegration\Controller;

use \Bitrix\Main\Engine\Controller;
use \Bitrix\Main\Application;
use \Bitrix\Main\Config\Option;
use ChelBit\CabinetIntegration\Dictionary;
use \ChelBit\CabinetIntegration\Entity\LkFlApiTable;

class TableData extends Controller
{
    /**
     * @return array
     */
    public function configureActions (): array
    {
        return [
            'getData' => [
                'prefilters' => []
            ]
        ];
    }

    public function getDataAction(): \Bitrix\Main\Engine\Response\Json
    {
        $isLoginCorrect = Option::get(GetModuleID(__DIR__), 'CABINET_INPUT_LOGIN') == $_SERVER['PHP_AUTH_USER'];
        $isPasswordCorrect = Option::get(GetModuleID(__DIR__), 'CABINET_INPUT_PASSWORD') == $_SERVER['PHP_AUTH_PW'];

        if (!$isLoginCorrect || !$isPasswordCorrect) {
            header('HTTP/1.1 401 Unauthorized');
            return new \Bitrix\Main\Engine\Response\Json(['result' => ['STATUS' => false, 'ERROR' => 'Unauthorized']]);
        }

        $request = Application::getInstance()->getContext()->getRequest();
        $params = $request?->getJsonList()?->getValues() ?: [];

        if ($params["ID"])
            $filter["@ID_DEAL"] = $params["ID"];
        elseif ($params["SENDING"])
            $filter["SENDING"] = $params["SENDING"];

        if ($params["DATE_FROM"])
            $filter[">=DATE_CREATE"] = new \Bitrix\Main\Type\DateTime($params["DATE_FROM"], "Y-m-d");

        if ($params["DATE_TO"])
            $filter["<=DATE_CREATE"] = new \Bitrix\Main\Type\DateTime($params["DATE_TO"], "Y-m-d");

        $resList = LkFlApiTable::getList([
            'filter' => $filter,
            'select' => [
                'ID',
                'ID_DEAL',
                'DATE_CREATE',
                'CONTRACT' => Dictionary::DEAL_USER_ACCOUNT_FIELD,
                'DOWNLOAD_URL',
                'PHONE',
                'EMAIL'
            ]
        ])->fetchAll();
        if($params["ID"] || $params["SENDING"] == 'N'){
            foreach ($resList as &$item) {
                LkFlApiTable::setSended($item["ID"]);
                unset($item["ID"]);
            }
        }
        return new \Bitrix\Main\Engine\Response\Json(['result' => $resList]);
    }
}