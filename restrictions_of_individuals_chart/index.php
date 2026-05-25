<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');?>
<?php
$request = Bitrix\Main\Application::getInstance()->getContext()->getRequest();
$chart = htmlspecialchars($request->getQuery('chart'));
$componentTemplate = match ($chart) {
    'unauthorized_activation_check_without_shutdown' => 'unauthorized_activation_check_without_shutdown',
    'restriction_control_with_repeated_shutdown' => 'restriction_control_with_repeated_shutdown',
    default => '.default',
};
$APPLICATION->IncludeComponent("ues:amcharts.restrictions_of_individuals", $componentTemplate); ?>
<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php');?>