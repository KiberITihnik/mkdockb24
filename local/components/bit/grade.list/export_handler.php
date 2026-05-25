<?php

use Bitrix\Main\Mail\Event;
use Local\Components\Bit\GradeList\DealReportComponent;
use Local\Service\RabbitMQ\Consumer\RabbitMQConsumer;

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

@set_time_limit(0);
@ignore_user_abort(true);

// Инициализация консьюмера
$consumer = new RabbitMQConsumer();

try {
    $consumer->consume(function (array $data) {
        if (empty($data['filter']) ||
            empty($data['headers']) ||
            empty($data['email_to'])) {
            throw new Exception(print_r($data, true));
        } else {
            $filePath = (new DealReportComponent())->exportData($data['headers'], $data['filter']);
            Event::send([
                'EVENT_NAME' => 'GRADE_LIST_REPORT_COMPLETE',
                'LID' => 's1',
                'C_FIELDS' => [
                    'EMAIL_TO' => $data['email_to'],
                    'FILE_PATH' => $filePath,
                ]
            ]);
        }
    });
} catch (Exception $exception) {
    exit($exception->getMessage());
}

CMain::FinalActions();