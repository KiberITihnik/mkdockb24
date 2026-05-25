<?php

// 50 22 * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runUploadPUUL.php BUL > /home/bitrix/www/local/log/uploads/ul/pu_bul/log/upload_`date +\%Y-\%m-\%d`.log

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NOT_CHECK_PERMISSIONS = true;
const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

const PROVIDERS = [
    'BUL',
];

$provider = strtoupper(trim(htmlspecialcharsbx($argv[1])));

if (!in_array($provider, PROVIDERS)) die('Ошибка! Поставщик "' . $provider .'" недействителен.');

\Local\Uploads\Ul\Pu\Service::startUpload($provider);

\CMain::FinalActions();