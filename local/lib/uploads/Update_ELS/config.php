<?php

const ELS_ID = 136;         // Bitrix2 ID = 148
const IDYC = 79;            // Bitrix2 ID = 79
const FIELD_PRINC = 'UF_CRM_1614705167584';

const FIELD_LS = 'UF_CRM_1613818666735';
const FIELD_ELS = 'UF_CRM_1624979509';
/** Название поля "Код услуги" в Компании. */
const FIELDS_SERVICE_CODE = 'UF_CRM_1614705167584';

define('FIELD_PARENT_ELS_ID', 'PARENT_ID_'.ELS_ID);

define('MAIN_DIR', pathinfo(__FILE__, PATHINFO_DIRNAME));
define('DIR_LOGS', MAIN_DIR.'/logs');

define('DIR_CSV',       MAIN_DIR.'/CSV');
define('DIR_CSV_PARTS', MAIN_DIR.'/CSV-Parts');
define('MASK_CSV_PARTS', '/Part_');

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
define('DIR_CSV_SRC', '/home/bitrix/intdb');

$currentDate = new \DateTime();
$prevMonth   = $currentDate->sub(new \DateInterval('P1M'))->format('Ym');

$fileUpdate = '/UPDATE_ELS_';
$fileUpdate .= $prevMonth.'.csv';
define('FILE_CSV', $fileUpdate);

define('FILE_CSV_KEYS', 
[
    'ЕЛС НКР', 'ЛС_УЭС', 'ЛС_УСТЭК'
]);
