<?php
/**
 * @author Melnikov Daniil (1BIT)
 */
use \Bitrix\Main\Loader;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\Type\Date;
const OBJECT_ACCOUNT_NUMBER_FIELD_ID = "UF_CRM_1613818666735"; // ID поля "Лицевой счёт" Объекта
const ELS_FIELD_ID = "UF_CRM_1624979509"; // ID поля "ЕЛС" Объекта
const OBJECT_CLIENT_EMAIL_FIELD_ID = "UF_CLIENT_EMAIL"; // ID поля "Email клиента" Объекта
const OBJECT_IS_RECIEVING_MAILING_FIELD_ID = "UF_IS_RECIEVING_MAILING"; // ID поля "Подписка" Объекта
const RESULT_MESSAGE_SUCCESS = "Произведена рассылка квитанций за #MONTH# #YEAR#г."; // Сообщение об успешной рассылке
const RESULT_MESSAGE_ERROR = "Возникла ошибка при рассылке квитанций"; // Сообщение об ошибках при рассылки
const RESULT_MESSAGE_UNDEFINED = "Возникла ошибка при получении результата рассылки"; // Сообщение, если не удалось установить результат рассылки
/**
 * Записывает лицевые счета и почты Объектов в файл
 */
function writeObjectsToSendReceipts() {
    Loader::includeModule('crm');

    //$csvPath = $_SERVER["DOCUMENT_ROOT"]."/local/intdb/sendreceipts_".date('m.Y').".csv";
    $csvPath = "/home/bitrix/datafile/sendreceipts_".date('m.Y').".csv";
    $csv = fopen($csvPath,"w+");
    $objectsDBResult = \CCrmCompany::GetListEx([], [
        OBJECT_IS_RECIEVING_MAILING_FIELD_ID => true, // подписка на рассылку
        "CHECK_PERMISSIONS" => "N",
    ], false, false,
        [
            "ID",
            "TITLE",
            "ADDRESS",
            OBJECT_ACCOUNT_NUMBER_FIELD_ID, // лицевой счёт
            OBJECT_CLIENT_EMAIL_FIELD_ID, // email клиента
            OBJECT_IS_RECIEVING_MAILING_FIELD_ID,
            ELS_FIELD_ID,
            'UF_CRM_1618837700008'
        ]);



    while($object = $objectsDBResult -> Fetch()) {
        $objectTimeLineMessage = '';
        $errors = [];

        if(empty($object[OBJECT_ACCOUNT_NUMBER_FIELD_ID])) {
            $errors[] = 'Поле "Лицевой счёт" Объекта не заполнено';
        }
        else if(empty($object[OBJECT_CLIENT_EMAIL_FIELD_ID])) {
            $errors[] = 'Поле "Email клиента" Объекта не заполнено';
        }
        else {
            $writedCount = fputcsv($csv, [$object['UF_CRM_1618837700008'].$object[OBJECT_ACCOUNT_NUMBER_FIELD_ID], $object[OBJECT_CLIENT_EMAIL_FIELD_ID], $object['ADDRESS'], $object[ELS_FIELD_ID]], ';');
        }

        if(empty($writedCount) || !is_int($writedCount) || $writedCount <= 2) { // 1 символ сепаратор, 1 символ перевода строки
            $errors[] = 'Возникла ошибка при записи полей Объекта в файл. Рассылка выполняться не будет';
        }

        if($errors) {
            foreach($errors as $error) {
                $objectTimeLineMessage .= $error . chr(10);
            }
            $resId = \Bitrix\Crm\Timeline\CommentEntry::create(
                array(
                    'TEXT' => $objectTimeLineMessage,
                    'SETTINGS' => [],
                    'BINDINGS' => [['ENTITY_TYPE_ID' => CCrmOwnerType::Company, 'ENTITY_ID' => $object["ID"]]],
                ));
        }
    }

    fclose($csv);
    return 'writeObjectsToSendReceipts();';
}

/**
 * Получает результаты рассылки объектов
 */
function getSendReceiptsResults() {
    \CModule::IncludeModule('crm');

    $macrosFields = [
        0 => '#MONTH#',
        1 => '#YEAR#',
    ];
    $macrosReplace = [
        FormatDate('f'),
        FormatDate('Y'),
    ];

    $resultCsvPath = $_SERVER["DOCUMENT_ROOT"]."/local/intdb/sendresults.csv";
    $resultCsv = fopen($resultCsvPath,"a+");

    $csvRows = [];

    while(($row = fgetcsv($resultCsv)) !== false) {
        $row = explode(';', current($row));
        if(!empty(array_filter($row, function($value) { return !empty($value);})))
            $csvRows[$row[0]] = $row[1];
    }

    if(empty($csvRows))
        return "getSendReceiptsResults();";

    $companiesDBResult = \CCrmCompany::GetList([], [
        '@'.OBJECT_ACCOUNT_NUMBER_FIELD_ID => array_keys($csvRows),
        "CHECK_PERMISSIONS" => "N",
    ],
        [
            "ID",
            "TITLE",
            OBJECT_ACCOUNT_NUMBER_FIELD_ID, // лицевой счёт
        ]);

    while($company = $companiesDBResult->Fetch()) {
        if(!empty($company) && !empty($company["ID"])) {
            $objectTimeLineMessage = '';

            $result = $csvRows[$company[OBJECT_ACCOUNT_NUMBER_FIELD_ID]];

            if($result === 'success')
                $objectTimeLineMessage = str_replace($macrosFields, $macrosReplace, RESULT_MESSAGE_SUCCESS);
            else if ($result === 'error')
                $objectTimeLineMessage = str_replace($macrosFields, $macrosReplace, RESULT_MESSAGE_ERROR);
            else
                $objectTimeLineMessage = str_replace($macrosFields, $macrosReplace, RESULT_MESSAGE_UNDEFINED);

            $resId = \Bitrix\Crm\Timeline\CommentEntry::create(
                array(
                    'TEXT' => $objectTimeLineMessage,
                    'SETTINGS' => [],
                    'BINDINGS' => [['ENTITY_TYPE_ID' => CCrmOwnerType::Company, 'ENTITY_ID' => $company["ID"]]],
                ));
        }
    }

    // очищаем файл
    ftruncate($resultCsv, 0);
    fclose($resultCsv);

    return "getSendReceiptsResults();";
}

function sendZniReminders()
{
    if (!\Bitrix\Main\Loader::includeModule('crm')) {
        return false;
    }

    $filter = [
        'CATEGORY_ID' => 1,
        '!STAGE_ID' => ['C1:11', 'C1:WON', 'C1:LOSE', 'C1:APOLOGY', 'C1:10'],
    ];

    $nowDate = new Date();
    $weekDay = $nowDate->format('w');

    //Если сегодня ср или пт
    if ($weekDay == 3 || $weekDay == 5) {
        $filter[] = [
            'LOGIC' => 'OR',
            ['UF_DATA_PLAN' => false],
            ['<=UF_DATA_PLAN' => (new Date())->add('5 days')],
        ];
    } else {
        $filter['>=UF_DATA_PLAN'] = (new Date())->add('-3 days');
        $filter['<=UF_DATA_PLAN'] = (new Date())->add('5 days');
    }

    $dbRes = \Bitrix\Crm\DealTable::getList([
        'filter' => $filter,
        'select' => [
            'ASSIGNED_EMAIL' => 'ASSIGNED_BY.EMAIL',
            'STAGE_NAME' => 'STAGE.NAME',
            'UF_DATA_PLAN',
            'UF_CRM_1613722228802',
            'ID',
        ],
        'runtime' => [
            new \Bitrix\Main\Entity\ReferenceField(
                'STAGE',
                \Bitrix\Crm\StatusTable::class,
                ['=this.STAGE_ID' => 'ref.STATUS_ID'],
                ['join_type' => 'LEFT']
            )
        ],
    ]);

    $basePath = "https://" . getSiteDomainById(INTRANET_SITE_ID);

    while ($arRes = $dbRes->fetch()) {
        $emailFields = [
            "EMAIL_TO" => $arRes['ASSIGNED_EMAIL'],
            "NAME" => $arRes['ID'].' '.$arRes['UF_CRM_1613722228802'],
            "HREF" => $basePath . '/crm/deal/details/' . $arRes['ID'] . '/',
            "STATUS" => $arRes['STAGE_NAME'],
        ];

        if (!empty($arRes['UF_DATA_PLAN'])) {
            $diff = $arRes['UF_DATA_PLAN']->getDiff($nowDate);
            $diffDays = $diff->format('%a');
            $daysForm = $diffDays.' '.pluralForm($diffDays, ['день', 'дня', 'дней']);

            if ($diff->invert && in_array($diffDays, [1, 3, 5])) {
                $eventName = 'EXPIRATION_ZNI_PERIOD';

                $emailFields['UPPER_TEXT_DAYS'] = ($diffDays == 1 ? 'Остался' : 'Осталось').' '.$daysForm;
                $emailFields['LOWER_TEXT_DAYS'] = mb_strtolower($emailFields['UPPER_TEXT_DAYS']);
            } elseif (!$diff->invert && (in_array($diffDays, [1, 3]) || $diffDays > 3)) {
                $eventName = 'EXPIRED_ZNI_PERIOD';
                $emailFields['LOWER_TEXT_DAYS'] = $daysForm;
            } else {
                continue;
            }

            $emailFields['DAYS'] = $diffDays;
            $emailFields['PLAN_DATE'] = $arRes['UF_DATA_PLAN']->format('d.m.Y');
        } else {
            $eventName = 'ABSENT_PLANNED_DEADLINE';
        }

        if (!empty($eventName)) {
            Event::send([
                "EVENT_NAME" => $eventName,
                "LID" => INTRANET_SITE_ID,
                "C_FIELDS" => $emailFields
            ]);
        }
    }

    return 'sendZniReminders();';
}