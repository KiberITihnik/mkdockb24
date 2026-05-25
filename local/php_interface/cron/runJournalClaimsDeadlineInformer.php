<?php

declare(strict_types=1);

use Bitrix\Iblock\Elements\ElementJournalclaimsTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Loader;
use Bitrix\Main\Type\Date;

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

final class JournalClaimsDeadlineInformer
{
    private const IBLOCK_CODE = 'journalclaims';

    private const PROP_DONE = 'OTMETKA_O_VYPOLNENII_MEROPRIYATIY';
    private const PROP_DEADLINE = 'SROK_VYPOLNENIYA_MEROPRIYATIY';
    private const PROP_ATTENTION = 'REQUIRES_ATTENTION';
    private const PROP_DEPARTMENT = 'OTDELENIE';

    private const XML_OVERDUE = 'overdue';
    private const XML_ALMOST_OVERDUE = 'almost_overdue';

    private const DEPARTMENT_XML_ID = '186941d7e2815c5340b8fb44d71fd737';

    private const ALERT_DAYS = 7;
    private const DB_DATE_FORMAT = 'Y-m-d';

    private const LOG_FILE_RELATIVE = '/local/log/services/journal/inform_deadline_claims.log';
    private const LOCK_FILE_RELATIVE = '/local/log/services/journal/inform_deadline_claims.lock';

    private const MAIL_EVENT_NAME = 'JOURNAL_CLAIM_REQUIRES_ATTENTION';
    private const MAIL_SITE_ID = 's1';
    private const MAIL_TO = 'Alexander.Fedorov@uralsbyt.ru';

    /**
     * @return int
     */
    public static function run(): int
    {
        $lockHandle = self::acquireLock();
        if (!$lockHandle) {
            self::log('Skip run: previous cron process is still active');
            return 0;
        }

        $stats = [
            'checked' => 0,
            'set_almost_overdue' => 0,
            'set_overdue' => 0,
            'cleared' => 0,
            'unchanged' => 0,
            'mail_sent' => 0,
            'mail_errors' => 0,
            'errors' => 0,
        ];

        try {
            if (!Loader::includeModule('iblock')) {
                throw new \RuntimeException('Module iblock is not loaded');
            }

            $iblockId = self::resolveIblockIdByCode(self::IBLOCK_CODE);
            $attentionEnumMap = self::resolveAttentionEnumMap($iblockId);
            $departmentEnumId = self::resolveDepartmentEnumIdByXmlId($iblockId);

            $today = new Date();
            $limitDate = (new Date())->add(self::ALERT_DAYS . ' days');

            self::synchronizeClaimsAttentionState(
                $iblockId,
                $attentionEnumMap,
                $departmentEnumId,
                $today,
                $limitDate,
                $stats
            );

            self::log('Cron completed successfully', $stats);

            return 0;
        } catch (\Throwable $e) {
            $stats['errors']++;

            self::log('Cron failed', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'stats' => $stats,
            ]);

            return 1;
        } finally {
            self::releaseLock($lockHandle);
        }
    }

    /**
     * @param int $iblockId
     * @param array $attentionEnumMap
     * @param int $departmentEnumId
     * @param Date $today
     * @param Date $limitDate
     * @param array $stats
     * @return void
     */
    private static function synchronizeClaimsAttentionState(
        int $iblockId,
        array $attentionEnumMap,
        int $departmentEnumId,
        Date $today,
        Date $limitDate,
        array &$stats
    ): void {
        $result = ElementJournalclaimsTable::getList([
            'filter' => [
                '=IBLOCK_ID' => $iblockId,
                self::PROP_DONE . '.VALUE' => false,
                [
                    'LOGIC' => 'OR',
                    [
                        self::PROP_ATTENTION . '.VALUE' => [
                            $attentionEnumMap[self::XML_OVERDUE]['ID'],
                            $attentionEnumMap[self::XML_ALMOST_OVERDUE]['ID'],
                        ],
                    ],
                    [
                        '!' . self::PROP_DEADLINE . '.VALUE' => false,
                        '<=' . self::PROP_DEADLINE . '.VALUE' => $limitDate->format(self::DB_DATE_FORMAT),
                    ],
                ],
            ],
            'select' => [
                'ID',
                'IBLOCK_ID',
                'NAME',
                'DONE_VALUE' => self::PROP_DONE . '.VALUE',
                'DEADLINE_VALUE' => self::PROP_DEADLINE . '.VALUE',
                'ATTENTION_VALUE' => self::PROP_ATTENTION . '.VALUE',
                'DEPARTMENT_VALUE' => self::PROP_DEPARTMENT . '.VALUE',
            ],
            'order' => [
                'ID' => 'ASC',
            ],
        ]);

        while ($claim = $result->fetch()) {
            $stats['checked']++;

            try {
                $elementId = (int)$claim['ID'];
                $currentEnumId = (int)$claim['ATTENTION_VALUE'];

                if (self::isPropertyFilled($claim['DONE_VALUE'] ?? null)) {
                    $stats['unchanged']++;
                    continue;
                }

                $targetEnumId = self::resolveTargetAttentionEnumId(
                    $claim['DEADLINE_VALUE'] ?? null,
                    $today,
                    $limitDate,
                    $attentionEnumMap
                );

                if ($targetEnumId === $currentEnumId) {
                    $stats['unchanged']++;
                    continue;
                }

                $shouldSendMail = self::shouldSendAttentionNotification(
                    $currentEnumId,
                    $targetEnumId,
                    $claim['DEPARTMENT_VALUE'] ?? null,
                    $departmentEnumId
                );

                if ($targetEnumId === null) {
                    self::clearAttentionProperty($elementId, $iblockId);
                    $stats['cleared']++;
                    continue;
                }

                self::updateAttentionProperty($elementId, $iblockId, $targetEnumId);

                if ($targetEnumId === (int)$attentionEnumMap[self::XML_OVERDUE]['ID']) {
                    $stats['set_overdue']++;
                } elseif ($targetEnumId === (int)$attentionEnumMap[self::XML_ALMOST_OVERDUE]['ID']) {
                    $stats['set_almost_overdue']++;
                } else {
                    $stats['unchanged']++;
                }

                if ($shouldSendMail) {
                    try {
                        self::sendAttentionEmail(
                            $elementId,
                            (string)($claim['NAME'] ?? ''),
                            (string)($claim['DEADLINE_VALUE'] ?? ''),
                            $targetEnumId,
                            $attentionEnumMap
                        );

                        $stats['mail_sent']++;
                    } catch (\Throwable $mailException) {
                        $stats['mail_errors']++;

                        self::log('Error while sending attention email', [
                            'claimId' => $elementId,
                            'message' => $mailException->getMessage(),
                            'file' => $mailException->getFile(),
                            'line' => $mailException->getLine(),
                        ]);
                    }
                }
            } catch (\Throwable $e) {
                $stats['errors']++;

                self::log('Error while synchronizing claim attention state', [
                    'claimId' => $claim['ID'] ?? null,
                    'message' => $e->getMessage(),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ]);
            }
        }
    }

    /**
     * @param $deadlineValue
     * @param Date $today
     * @param Date $limitDate
     * @param array $attentionEnumMap
     * @return int|null
     * @throws \Bitrix\Main\ObjectException
     */
    private static function resolveTargetAttentionEnumId(
        $deadlineValue,
        Date $today,
        Date $limitDate,
        array $attentionEnumMap
    ): ?int {

        $deadlineString = trim((string)$deadlineValue);
        if ($deadlineString === '') {
            return null;
        }

        $deadline = new Date($deadlineString, self::DB_DATE_FORMAT);

        if ($deadline->format('Ymd') > $limitDate->format('Ymd')) {
            return null;
        }

        $diff = $deadline->getDiff($today);
        $diffDays = (int)$diff->format('%a');
        $isOverdue = (!$diff->invert && $diffDays > 0);

        return $isOverdue
            ? (int)$attentionEnumMap[self::XML_OVERDUE]['ID']
            : (int)$attentionEnumMap[self::XML_ALMOST_OVERDUE]['ID'];
    }

    /**
     * @param int $currentEnumId
     * @param int|null $targetEnumId
     * @param $departmentValue
     * @param int $targetDepartmentEnumId
     * @return bool
     */
    private static function shouldSendAttentionNotification(
        int $currentEnumId,
        ?int $targetEnumId,
        $departmentValue,
        int $targetDepartmentEnumId
    ): bool {
        if ($targetEnumId === null) {
            return false;
        }

        if ($targetEnumId === $currentEnumId) {
            return false;
        }

        return self::departmentMatches($departmentValue, $targetDepartmentEnumId);
    }

    /**
     * @param $departmentValue
     * @param int $targetDepartmentEnumId
     * @return bool
     */
    private static function departmentMatches($departmentValue, int $targetDepartmentEnumId): bool
    {
        if ($targetDepartmentEnumId <= 0) {
            return false;
        }

        if (is_array($departmentValue)) {
            foreach ($departmentValue as $value) {
                if ((int)$value === $targetDepartmentEnumId) {
                    return true;
                }
            }

            return false;
        }

        return (int)$departmentValue === $targetDepartmentEnumId;
    }

    /**
     * @param int $elementId
     * @param string $elementName
     * @param string $deadlineValue
     * @param int $targetEnumId
     * @param array $attentionEnumMap
     * @return void
     */
    private static function sendAttentionEmail(
        int $elementId,
        string $elementName,
        string $deadlineValue,
        int $targetEnumId,
        array $attentionEnumMap
    ): void {
        $attentionXmlId = self::resolveAttentionXmlIdByEnumId($targetEnumId, $attentionEnumMap);
        $attentionTitle = self::resolveAttentionTitleByEnumId($targetEnumId, $attentionEnumMap);

        $eventFields = [
            'EMAIL_TO' => self::MAIL_TO,
            'ELEMENT_ID' => $elementId,
            'ELEMENT_NAME' => $elementName !== '' ? $elementName : ('Элемент #' . $elementId),
            'DEADLINE' => $deadlineValue,
            'ATTENTION_XML_ID' => $attentionXmlId,
            'ATTENTION_TITLE' => $attentionTitle,
        ];

        $sendResult = \CEvent::Send(
            self::MAIL_EVENT_NAME,
            self::MAIL_SITE_ID,
            $eventFields
        );

        if (!$sendResult) {
            throw new \RuntimeException('CEvent::Send returned false');
        }

        self::log('Attention email queued', [
            'elementId' => $elementId,
            'eventName' => self::MAIL_EVENT_NAME,
            'emailTo' => self::MAIL_TO,
            'attentionXmlId' => $attentionXmlId,
        ]);
    }

    /**
     * @param int $enumId
     * @param array $attentionEnumMap
     * @return string
     */
    private static function resolveAttentionXmlIdByEnumId(int $enumId, array $attentionEnumMap): string
    {
        if ($enumId === (int)$attentionEnumMap[self::XML_OVERDUE]['ID']) {
            return self::XML_OVERDUE;
        }

        if ($enumId === (int)$attentionEnumMap[self::XML_ALMOST_OVERDUE]['ID']) {
            return self::XML_ALMOST_OVERDUE;
        }

        throw new \InvalidArgumentException('Unknown attention enum ID: ' . $enumId);
    }

    /**
     * @param int $enumId
     * @param array $attentionEnumMap
     * @return string
     */
    private static function resolveAttentionTitleByEnumId(int $enumId, array $attentionEnumMap): string
    {
        if ($enumId === (int)$attentionEnumMap[self::XML_OVERDUE]['ID']) {
            return (string)$attentionEnumMap[self::XML_OVERDUE]['VALUE'];
        }

        if ($enumId === (int)$attentionEnumMap[self::XML_ALMOST_OVERDUE]['ID']) {
            return (string)$attentionEnumMap[self::XML_ALMOST_OVERDUE]['VALUE'];
        }

        throw new \InvalidArgumentException('Unknown attention enum ID: ' . $enumId);
    }

    /**
     * @param int $elementId
     * @param int $iblockId
     * @param int $enumId
     * @return void
     */
    private static function updateAttentionProperty(int $elementId, int $iblockId, int $enumId): void
    {
        if ($elementId <= 0 || $iblockId <= 0 || $enumId <= 0) {
            throw new \InvalidArgumentException('Invalid arguments for updateAttentionProperty');
        }

        \CIBlockElement::SetPropertyValuesEx(
            $elementId,
            $iblockId,
            [
                self::PROP_ATTENTION => $enumId,
            ]
        );
    }

    /**
     * @param int $elementId
     * @param int $iblockId
     * @return void
     */
    private static function clearAttentionProperty(int $elementId, int $iblockId): void
    {
        if ($elementId <= 0 || $iblockId <= 0) {
            throw new \InvalidArgumentException('Invalid arguments for clearAttentionProperty');
        }

        \CIBlockElement::SetPropertyValuesEx(
            $elementId,
            $iblockId,
            [
                self::PROP_ATTENTION => false,
            ]
        );
    }

    /**
     * @param $value
     * @return bool
     */
    private static function isPropertyFilled($value): bool
    {
        if (is_array($value)) {
            foreach ($value as $item) {
                if (trim((string)$item) !== '') {
                    return true;
                }
            }

            return false;
        }

        return trim((string)$value) !== '';
    }

    /**
     * @param string $iblockCode
     * @return int
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function resolveIblockIdByCode(string $iblockCode): int
    {
        $row = IblockTable::getList([
            'filter' => [
                '=CODE' => $iblockCode,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $iblockId = (int)($row['ID'] ?? 0);

        if ($iblockId <= 0) {
            throw new \RuntimeException('IBlock not found by code: ' . $iblockCode);
        }

        return $iblockId;
    }

    /**
     * @param int $iblockId
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function resolveAttentionEnumMap(int $iblockId): array
    {
        $enumMap = [];

        $enumResult = PropertyEnumerationTable::getList([
            'filter' => [
                '=PROPERTY.CODE' => self::PROP_ATTENTION,
                '=PROPERTY.IBLOCK_ID' => $iblockId,
            ],
            'select' => ['ID', 'XML_ID', 'VALUE'],
        ]);

        while ($row = $enumResult->fetch()) {
            $xmlId = (string)$row['XML_ID'];
            $enumId = (int)$row['ID'];
            $value = trim((string)$row['VALUE']);

            if ($xmlId !== '' && $enumId > 0) {
                $enumMap[$xmlId] = [
                    'ID' => $enumId,
                    'VALUE' => $value,
                ];
            }
        }

        if (
            empty($enumMap[self::XML_OVERDUE]['ID'])
            || empty($enumMap[self::XML_ALMOST_OVERDUE]['ID'])
        ) {
            throw new \RuntimeException(
                'Required enum values for property ' . self::PROP_ATTENTION . ' were not found'
            );
        }

        return $enumMap;
    }

    /**
     * @param int $iblockId
     * @return int
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function resolveDepartmentEnumIdByXmlId(int $iblockId): int
    {
        $row = PropertyEnumerationTable::getList([
            'filter' => [
                '=PROPERTY.CODE' => self::PROP_DEPARTMENT,
                '=PROPERTY.IBLOCK_ID' => $iblockId,
                '=XML_ID' => self::DEPARTMENT_XML_ID,
            ],
            'select' => ['ID'],
            'limit' => 1,
        ])->fetch();

        $enumId = (int)($row['ID'] ?? 0);

        if ($enumId <= 0) {
            throw new \RuntimeException(
                'Department enum not found for property ' . self::PROP_DEPARTMENT
                . ' and XML_ID ' . self::DEPARTMENT_XML_ID
            );
        }

        return $enumId;
    }

    /**
     * @return resource|null
     */
    private static function acquireLock()
    {
        $lockFilePath = self::buildAbsolutePath(self::LOCK_FILE_RELATIVE);
        self::ensureDirectoryExists(dirname($lockFilePath));

        $handle = fopen($lockFilePath, 'c+');
        if (!is_resource($handle)) {
            self::log('Unable to open lock file', ['path' => $lockFilePath]);
            return null;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return null;
        }

        ftruncate($handle, 0);
        fwrite($handle, (string)getmypid());
        fflush($handle);

        return $handle;
    }

    /**
     * @param resource|null $handle
     */
    private static function releaseLock($handle): void
    {
        if (is_resource($handle)) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param string $message
     * @param array $context
     * @return void
     */
    private static function log(string $message, array $context = []): void
    {
        $payload = [
            'time' => date('Y-m-d H:i:s'),
            'message' => $message,
            'context' => $context,
        ];

        Debug::writeToFile(
            $payload,
            'informDeadlineClaimsCron',
            self::LOG_FILE_RELATIVE
        );
    }

    /**
     * @param string $relativePath
     * @return string
     */
    private static function buildAbsolutePath(string $relativePath): string
    {
        return rtrim((string)$_SERVER['DOCUMENT_ROOT'], '/') . $relativePath;
    }

    private static function ensureDirectoryExists(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Failed to create directory: ' . $directory);
        }
    }
}

exit(JournalClaimsDeadlineInformer::run());