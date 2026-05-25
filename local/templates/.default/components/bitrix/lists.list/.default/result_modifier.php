<?
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

if (!empty($arResult["ELEMENTS_ROWS"]))
{
	foreach ($arResult["ELEMENTS_ROWS"] as $key => &$row)
	{
		if (!empty($row["actions"]))
		{
			foreach($row["actions"] as &$action)
			{
				if (isset($action['ID']) && $action["ID"] == "delete")
				{
					$action["ONCLICK"] = "javascript:BX.Lists['".$arResult['JS_OBJECT']."'].deleteElement('".
						$arResult["GRID_ID"]."', '".$row["id"]."')";
				}
			}
		}
	}
}
// ------------------  Custom  --------------------

global $USER;
$userId     = $USER->GetID();
$userGroups = $USER->GetUserGroup($userId);

if (in_array(74, $userGroups)) {
    if (!empty($arResult["ELEMENTS_ROWS"])) {
        foreach ($arResult["ELEMENTS_ROWS"] as $key => $row) {
            if (!empty($row["actions"])) {
                foreach($row["actions"] as $k => $action) {
                    if ($action["ID"] == "delete") {
                        unset($arResult["ELEMENTS_ROWS"][$key]["actions"][$k]);
                    }
                }
            }
        }
    }
    if (!empty($arResult["GRID_ACTION_PANEL"])) {
        foreach($arResult["GRID_ACTION_PANEL"]["GROUPS"] as $groupKey => $groupValue) {
            if (!empty($groupValue)) {
                foreach ($groupValue["ITEMS"] as $itemKey => $itemValue) {
                    if ($itemValue["ID"] == 'grid_remove_button') {
                        unset($arResult["GRID_ACTION_PANEL"]["GROUPS"][$groupKey]["ITEMS"][$itemKey]);
                    }
                }
            }
        }
    }
}