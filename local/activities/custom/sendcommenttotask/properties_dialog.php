<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

/** @var \Bitrix\Bizproc\Activity\PropertiesDialog $dialog */
$map = $dialog->getMap();
$values = $dialog->getCurrentValues();
?>

<tr>
    <td align="right" width="40%" valign="top" style="padding-top: 12px;">
        <span class="adm-required-field"><?= $map['TASK_ID']['Name'] ?>:</span>

    </td>
    <td width="60%">
        <?
        echo $dialog->renderFieldControl($map['TASK_ID'], null, true, \Bitrix\Bizproc\FieldType::RENDER_MODE_DESIGNER);
        ?>
    </td>
</tr>
<tr>
    <td align="right" width="40%" valign="top" style="padding-top: 12px;">
        <span class="adm-required-field"><?= $map['TEXT']['Name'] ?>:</span>

    </td>
    <td width="60%">
        <?
        echo $dialog->renderFieldControl($map['TEXT'], null, true, \Bitrix\Bizproc\FieldType::RENDER_MODE_DESIGNER);
        ?>
    </td>
</tr>
<tr>
    <td align="right" width="40%" valign="top" style="padding-top: 12px;">
        <span class="adm-required-field"><?= $map['USER_ID']['Name'] ?>:</span>

    </td>
    <td width="60%">
        <?
        echo $dialog->renderFieldControl($map['USER_ID'], null, true, \Bitrix\Bizproc\FieldType::RENDER_MODE_DESIGNER);
        ?>
    </td>
</tr>