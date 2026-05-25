<?php

// 00 09 21 12 * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runContactArchiver.php 20 > /home/bitrix/www/local/log/contacts_to_archive/result.log &
// php -f /home/bitrix/www/local/php_interface/cron/runContactArchiver.php > /home/bitrix/www/local/log/contacts_to_archive/result.log &

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

/*$partsNumber = intval(htmlspecialcharsbx($argv[1]));

try {
    $contacts = \Bitrix\Crm\ContactTable::getList(
        [
            'filter' => [
                [
                    'LOGIC' => 'OR',
                    ['!ASSIGNED_BY_ID' => 1],
                    ['=ASSIGNED_BY_ID' => null]
                ],
                '!OPENED' => 'N'
            ],
            'select' => ['ID'],
            'order' => ['ID' => 'ASC'],
        ]
    )->fetchAll();
} catch (\Bitrix\Main\ObjectPropertyException|\Bitrix\Main\SystemException $e) {
    die($e->getMessage());
}
$contactsNumber = count($contacts);

$range = intval($contactsNumber / $partsNumber);*/

echo 'Скрипт запущен: ' . date('D, d M Y H:i:s') . PHP_EOL;

$paramSet = [
    [
        'PART' => 0,
        'START_ID' => 408148,
        'END_ID' => 433068
    ],
    [
        'PART' => 1,
        'START_ID' => 651043,
        'END_ID' => 661205
    ],
    [
        'PART' => 2,
        'START_ID' => 829499,
        'END_ID' => 916435
    ],
    [
        'PART' => 3,
        'START_ID' => 1086804,
        'END_ID' => 1118664
    ],
    [
        'PART' => 4,
        'START_ID' => 1284664,
        'END_ID' => 1345116
    ],
    [
        'PART' => 5,
        'START_ID' => 1373434,
        'END_ID' => 1569497
    ],
    [
        'PART' => 6,
        'START_ID' => 1586077,
        'END_ID' => 1731192
    ],
    [
        'PART' => 7,
        'START_ID' => 1867598,
        'END_ID' => 1912617
    ],
    [
        'PART' => 8,
        'START_ID' => 2031662,
        'END_ID' => 2102106
    ],
    [
        'PART' => 9,
        'START_ID' => 2236382,
        'END_ID' => 2256802
    ],
    [
        'PART' => 10,
        'START_ID' => 2385265,
        'END_ID' => 2385265
    ],
    [
        'PART' => 11,
        'START_ID' => 2636893,
        'END_ID' => 2636893
    ],
    [
        'PART' => 12,
        'START_ID' => 2774591,
        'END_ID' => 2866909
    ],
    [
        'PART' => 13,
        'START_ID' => 3158366,
        'END_ID' => 3193224
    ],
    [
        'PART' => 14,
        'START_ID' => 3383247,
        'END_ID' => 3383247
    ],
    [
        'PART' => 15,
        'START_ID' => 3636511,
        'END_ID' => 3729634
    ],
    [
        'PART' => 16,
        'START_ID' => 3985902,
        'END_ID' => 3985902
    ],
    [
        'PART' => 17,
        'START_ID' => 4215197,
        'END_ID' => 4215197
    ],
    [
        'PART' => 18,
        'START_ID' => 4287072,
        'END_ID' => 4513129
    ],
    [
        'PART' => 19,
        'START_ID' => 4530825,
        'END_ID' => 4811477
    ],
];

foreach ($paramSet as $params) {
    if (!file_exists('/home/bitrix/www/local/log/contacts_to_archive/part_' . $params['PART'] . '/')) {
        if (!mkdir('/home/bitrix/www/local/log/contacts_to_archive/part_' . $params['PART'] . '/', 0755, true)) {
            die('Ошибка при создании директории: ' . error_get_last()['message']);
        }
    }

    $config = base64_encode(
        json_encode(
            [
                'PART' => $params['PART'],
                'START_ID' => $params['START_ID'],
                'END_ID' => $params['END_ID']
            ]
        )
    );

    exec('php /home/bitrix/www/local/tools/execContactArchiver.php ' . $config . ' > /home/bitrix/www/local/log/contacts_to_archive/part_' . $params['PART'] . '/result.log &');

    sleep(30);
}

/*$offset = 0;
$endDealNumber = 0;
for ($part = 0; $part < $partsNumber; $part++) {
    $endDealNumber += $range;

    if (!file_exists('/home/bitrix/www/local/log/contacts_to_archive/part_' . $part . '/')) {
        if (!mkdir('/home/bitrix/www/local/log/contacts_to_archive/part_' . $part . '/', 0755, true)) {
            die('Ошибка при создании директории: ' . error_get_last()['message']);
        }
    }

    $contactChunk = array_slice($contacts, $offset, $range);
    $startId = array_shift($contactChunk)['ID'];
    $endId = array_pop($contactChunk)['ID'];

    $config = base64_encode(
        json_encode(
            [
                'PART' => $part,
                'START_ID' => $startId,
                'END_ID' => $endId
            ]
        )
    );

    exec('php /home/bitrix/www/local/tools/execContactArchiver.php ' . $config . ' > /home/bitrix/www/local/log/contacts_to_archive/part_' . $part . '/result.log &');

    $offset = $endDealNumber + 1;
    sleep(30);
}*/

echo 'Скрипт успешно разделил 2566079 контактов на 20 частей, по 128303 контактов каждая.' . PHP_EOL;

\CMain::FinalActions();