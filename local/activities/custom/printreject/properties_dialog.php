<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Bizproc\FieldType;
/** @var \Bitrix\Bizproc\Activity\PropertiesDialog $dialog */
foreach ($dialog->getMap() as $field)
{

    $controlHtml = $dialog->renderFieldControl(
        $field,
        $dialog->getCurrentValue($field),
        true,
        FieldType::RENDER_MODE_DESIGNER
    );

    echo sprintf(
        '<tr><td align="right" width="40%%">%s:</td><td width="60%%">%s</td></tr>',
        htmlspecialcharsbx($field['Name']),
        $controlHtml
    );
}
