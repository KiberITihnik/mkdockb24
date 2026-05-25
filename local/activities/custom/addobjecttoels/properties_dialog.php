<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
?>

<tr>
    <td align="right" width="40%"><span style="color:#FF0000;">ID ЕЛС (СП):</td>
    <td width="60%">
        <input type="text" name="els_id" id="id_els_id" value="<?= htmlspecialchars($arCurrentValues["els_id"]) ?>" size="50">
        <input type="button" value="..." onclick="BPAShowSelector('id_els_id', 'string');">
    </td>
</tr>
<tr>
    <td align="right" width="40%"><span style="color:#FF0000;">ID объекта:</td>
    <td width="60%">
        <input type="text" name="company_id" id="id_company_id" value="<?= htmlspecialchars($arCurrentValues["company_id"]) ?>" size="50">
        <input type="button" value="..." onclick="BPAShowSelector('id_company_id', 'string');">
    </td>
</tr>