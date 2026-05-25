<?php

define("NOT_CHECK_PERMISSIONS", true);
define("TOKEN", 'oD61C8I7pd');
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");
require_once($_SERVER['DOCUMENT_ROOT'] . "/local/circulation-status/function.php");

if ($_REQUEST['tk'] == TOKEN && CModule::IncludeModule("crm")) {
    $dealId = $_REQUEST['number'];

    $priemnayaNumber = $_REQUEST['check'];
    $arSelect = [];
    $arNumber = [];
    if ($priemnayaNumber == 'Y') {
        $arFilter = array(
            "UF_CRM_1618320132521" => $dealId, //выбираем определенную сделку по ID
            "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
        );

    } elseif ($priemnayaNumber != 'Y') {
        $arFilter = array(
            "ID" => $dealId, //выбираем определенную сделку по ID
            "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
        );
    }
    $res = CCrmDeal::GetList(array(), $arFilter, $arSelect);
    $k = -1;
    $obEnum = new \CUserFieldEnum;
    while ($row = $res->Fetch()) {
        $k++;
        $arNumber[$k] = $row;
        $task = taskVSdeal($row['ID']);

        if (is_array($task)) {
            $arNumber[$k]['TASK'] = $task;
            $rsEnum = $obEnum->GetList(array(), array("USER_FIELD_NAME" => "UF_VARIANT_OTVETA"));
            while ($arEnum = $rsEnum->Fetch()) {
                $arNumber[$k]['TASK']['VARIANT'][$arEnum['ID']] = $arEnum;
            }
        } else if ($task == 'DEAL') {
            $arNumber[$k]['TASK'] = $task;
        }

        if ($priemnayaNumber == 'Y') {
            $arFilterDopen = array(
                "ID" => $row['ID'], //выбираем определенную сделку по ID
                "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
            );
            $arNumber[$k]['CHEK_PRIEMNAYA'] = 'Y';
        } else {
            $arFilterDopen = $arFilter;
        }

        $arSelectDopen = [];
        $dealNumber = CCrmDeal::GetListEx(array(), $arFilterDopen, false, false, $arSelectDopen);
        if ($rowdeal = $dealNumber->Fetch()) {
            unset($rowdeal['CLOSEDATE']);
            $arNumber[$k]['DOPEN'] = $rowdeal;
        }

        if (isset($arNumber[$k]['ID'])) {
            $yvalue = 55;
            $arSelectTheme = array("ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM", "PROPERTY_*");//IBLOCK_ID и ID обязательно должны быть указаны, см. описание arSelectFields выше
            $arFilterTheme = array("IBLOCK_ID" => IntVal($yvalue), "ID" => $arNumber[$k]['UF_CRM_THEME_OBRASHCHENIYA']);
            $res3 = CIBlockElement::GetList(array(), $arFilterTheme, false, array("nPageSize" => 50), $arSelectTheme);
            while ($ob = $res3->GetNextElement()) {
                $arFields = $ob->GetFields();
                $arProps = $ob->GetProperties();
                $arNumber[$k]['THEME'] = $arFields;
                $arNumber[$k]['THEME']['PROP'] = $arProps;
            }
        }
    }

    if ($arNumber[0]['ID']) {
        echo json_encode($arNumber);
    } else {
        $notNumber = [
            'error' => 'Y'
        ];
        echo json_encode($notNumber);
    }
}