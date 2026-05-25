<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

/** @var \Bitrix\Bizproc\Activity\PropertiesDialog $dialog */
$map = $dialog->getMap();
$values = $dialog->getCurrentValues();
?>
<tr>
    <td align="right" width="40%" valign="top" style="padding-top: 12px;">
        <span class="adm-required-field"><?= $map['STAGE']['Name'] ?>:</span>

    </td>
    <td width="60%">
        <?
        echo $dialog->renderFieldControl($map['STAGE'], $dialog->getCurrentValue($map['STAGE']), true, Bitrix\Bizproc\FieldType::RENDER_MODE_DESIGNER);
        ?>
    </td>
</tr>