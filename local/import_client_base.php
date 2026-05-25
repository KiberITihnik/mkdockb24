<?php
/**
 * Импорт клиентской базы из Avelana и ЛК 2.0 в контакты CRM Битрикс24.
 *
 * Перед запуском:
 * 1) заполните пути к CSV-файлам;
 * 2) укажите код пользовательского поля контакта для ID клиента Avelana;
 * 3) при необходимости проверьте настройки привязки контактов к компаниям по ЕЛС.
 *
 * Запуск:
 *   php import_client_base.php --avelana=/path/example-avelana.csv --lk=/path/example-lk.csv --dry-run=1
 *
 * Скрипт рассчитан на коробочный Bitrix24 и запуск из CLI/консоли PHP.
 */

declare(strict_types=1);

use Bitrix\Crm\Binding\ContactCompanyTable;
use Bitrix\Crm\Merger\ContactMerger;
use Bitrix\Main\Loader;

const DEFAULT_CONFIG = [
    'avelana_csv' => '/home/bitrix/www/local/import/example-avelana.csv',
    'lk_csv' => '/home/bitrix/www/local/import/example-lk.csv',
    'dry_run' => true,
    'assigned_by_id' => 1,
    'log_file' => '',

    // Кастомное поле контакта, куда нужно сохранить CONTACT_PERSON.ID из Avelana.
    // Например: UF_CRM_1700000000
    'avelana_contact_id_field' => 'UF_CRM_CONTACT_AVELANA_CONTACT_PERSON_ID',

    // Поле-источник карточки клиента.
    // При создании нового контакта из Avelana записывается 4245375,
    // при создании из ЛК — 4245371.
    'client_card_source_field' => 'UF_CRM_CONTACT_CLIENT_CARD_SOURCE',
    'client_card_source_values' => [
        'AVELANA' => 4256583,
        'LK' => 4256579,
    ],

    // Нужны ли IM-контакты (соцсети/мессенджеры) как отдельные контакты в CRM.
    // Telegram сохраняется как IM / TELEGRAM, VK — как IM / VK,
    // а WhatsApp.MfHub — как IM / OTHER с номером телефона.
    // Внутри локального индекса скрипта они представлены ключами вида
    // telegram:123456, vk:987654 и other:79001234567, чтобы удобно искать совпадения.
    'store_socials_in_im' => true,

    // Настройки привязки контактов к компаниям по ЕЛС.
    // В компании номер ЕЛС хранится в текстовом поле UF_CRM_1624979509.
    'company_binding' => [
        'enabled' => true,
        'company_els_field' => 'UF_CRM_1624979509',
        'set_primary_company' => true,
        'update_primary_company_if_empty_only' => true,
        'company_search_limit' => 50,
    ],

    'merge' => [
        'user_id' => 1,
    ],
];

const ENTITY_ID_CONTACT = 'CONTACT';
const PHONE_TYPE = 'PHONE';
const EMAIL_TYPE = 'EMAIL';
const IM_TYPE = 'IM';
const PHONE_VALUE_TYPE_MOBILE = 'MOBILE';
const PHONE_VALUE_TYPE_OTHER = 'OTHER';
const EMAIL_VALUE_TYPE_HOME = 'HOME'; // "Частный"
const IM_VALUE_TYPE_OTHER = 'OTHER';
const IM_VALUE_TYPE_TELEGRAM = 'TELEGRAM';
const IM_VALUE_TYPE_VK = 'VK';

const SOURCE_AVELANA = 'AVELANA';
const SOURCE_LK = 'LK';

const SOCIAL_TELEGRAM = 'telegram';
const SOCIAL_VK = 'vk';
const SOCIAL_OTHER = 'other';

const NULL_LITERALS = ['NULL', 'null', 'Null', '(null)'];

bootstrapBitrix();
main();

/**
 * Точка входа скрипта.
 *
 * Последовательность работы:
 * 1) собираем конфиг и поднимаем логирование;
 * 2) валидируем входные файлы и строим индекс существующих контактов Bitrix;
 * 3) загружаем и импортируем группы из ЛК 2.0;
 * 4) загружаем и импортируем группы из Avelana;
 * 5) в конце делаем проверку дублей уже по актуальному локальному индексу.
 */
function main(): void
{
    // Собираем параметры запуска и сразу поднимаем файл логирования,
    // чтобы все следующие действия уже были зафиксированы.
    $config = buildConfig();
    Logger::init($config['log_file']);
    Logger::info('=== Старт импорта контактов ===');
    Logger::info('Конфиг: ' . json_encode(maskConfigForLog($config), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    validateConfig($config);

    $stats = createStats();
    // Строим локальный индекс только по OPENED=Y контактам.
    // Дальше он используется как основной быстрый справочник совпадений.
    $index = buildExistingContactIndex();

    Logger::info('Загрузка ЛК 2.0: ' . $config['lk_csv']);
    // ЛК 2.0 сначала приводим к общей групповой структуре, хотя там обычно
    // одна строка уже содержит основной набор данных клиента.
    $lkGroups = loadLkGroups($config['lk_csv'], $stats);
    importGroups($lkGroups, SOURCE_LK, $index, $config, $stats);

    Logger::info('Загрузка Avelana: ' . $config['avelana_csv']);
    // После ЛК загружаем Avelana и собираем строки в группы по столбцу «ИД КЛ»,
    // потому что один клиент там может быть размазан по нескольким строкам.
    $avelanaGroups = loadAvelanaGroups($config['avelana_csv'], $stats);
    importGroups($avelanaGroups, SOURCE_AVELANA, $index, $config, $stats);

    $duplicates = detectDuplicates($index);
    logDuplicateReport($duplicates);

    Logger::info('=== Импорт завершён ===');
    Logger::info('Итоговая статистика: ' . json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    echo PHP_EOL . 'Импорт завершён.' . PHP_EOL;
    echo 'Лог: ' . $config['log_file'] . PHP_EOL;
    echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
}

/**
 * Подготавливает окружение коробочного Bitrix для запуска из CLI.
 *
 * Здесь отключаем лишнюю статистику, выставляем DOCUMENT_ROOT и подключаем
 * prolog_before.php, после чего поднимаем модуль crm.
 */
function bootstrapBitrix(): void
{
    if (!defined('NO_KEEP_STATISTIC')) {
        define('NO_KEEP_STATISTIC', true);
    }
    if (!defined('NOT_CHECK_PERMISSIONS')) {
        define('NOT_CHECK_PERMISSIONS', true);
    }
    if (!defined('BX_CRONTAB')) {
        define('BX_CRONTAB', true);
    }

    if (!isset($_SERVER['DOCUMENT_ROOT']) || $_SERVER['DOCUMENT_ROOT'] === '') {
        $_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
    }

    $prolog = $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
    if (!is_file($prolog)) {
        fwrite(STDERR, 'Не найден prolog_before.php: ' . $prolog . PHP_EOL);
        exit(1);
    }

    require_once $prolog;

    if (!Loader::includeModule('crm')) {
        fwrite(STDERR, 'Не удалось подключить модуль crm' . PHP_EOL);
        exit(1);
    }
}

/**
 * Собирает итоговый конфиг запуска.
 *
 * Базой служит DEFAULT_CONFIG, после чего:
 * - подставляется путь к лог-файлу;
 * - при наличии применяются CLI-аргументы --avelana, --lk и --dry-run.
 */
function buildConfig(): array
{
    $config = DEFAULT_CONFIG;
    $config['log_file'] = '/home/bitrix/www/local/log/contact_import_' . date('Ymd_His') . '.log';
    $options = getopt('', ['avelana::', 'lk::', 'dry-run::']);

    if (!empty($options['avelana'])) {
        $config['avelana_csv'] = (string)$options['avelana'];
    }
    if (!empty($options['lk'])) {
        $config['lk_csv'] = (string)$options['lk'];
    }
    if (array_key_exists('dry-run', $options)) {
        $config['dry_run'] = filter_var($options['dry-run'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $config['dry_run'] = $config['dry_run'] ?? true;
    }

    return $config;
}

/**
 * Маскирует чувствительные или шумные части конфига перед записью в лог.
 *
 * Сейчас маскируются только технические пользовательские поля контакта.
 */
function maskConfigForLog(array $config): array
{
    $masked = $config;
    if (!empty($masked['avelana_contact_id_field'])) {
        $masked['avelana_contact_id_field'] = '[configured] ' . $masked['avelana_contact_id_field'];
    }
    if (!empty($masked['client_card_source_field'])) {
        $masked['client_card_source_field'] = '[configured] ' . $masked['client_card_source_field'];
    }
    return $masked;
}

/**
 * Проверяет наличие и читаемость CSV-файлов до старта импорта.
 *
 * Скрипт падает сразу, если хотя бы один обязательный файл не найден
 * или недоступен для чтения.
 */
function validateConfig(array $config): void
{
    foreach (['avelana_csv', 'lk_csv'] as $pathKey) {
        $path = $config[$pathKey];
        if (!is_file($path)) {
            throw new RuntimeException('Не найден CSV-файл: ' . $path);
        }
        if (!is_readable($path)) {
            throw new RuntimeException('CSV-файл недоступен для чтения: ' . $path);
        }
    }
}

/**
 * Создаёт заготовку для статистики импорта.
 *
 * Все счётчики инициализируются заранее, чтобы в конце лога и вывода
 * всегда была стабильная структура.
 */
function createStats(): array
{
    return [
        'avelana_groups_total' => 0,
        'avelana_groups_skipped_without_name' => 0,
        'lk_groups_total' => 0,
        'groups_processed' => 0,
        'groups_skipped_without_contacts' => 0,
        'existing_contacts_found' => 0,
        'lk_groups_with_matches' => 0,
        'lk_contacts_merged' => 0,
        'lk_merge_groups' => 0,
        'avelana_groups_with_matches' => 0,
        'avelana_contacts_merged' => 0,
        'avelana_merge_groups' => 0,
        'new_contacts_created' => 0,
        'contacts_updated' => 0,
        'phones_added' => 0,
        'emails_added' => 0,
        'socials_added' => 0,
        'company_links_added' => 0,
        'avelana_id_written' => 0,
        'warnings' => 0,
        'errors' => 0,
    ];
}

/**
 * Загружает CSV Avelana новой структуры и собирает строки в группы по столбцу «ИД КЛ».
 *
 * На этом этапе:
 * - валидируется наличие столбца «ИД КЛ»;
 * - чистится и оценивается ФИО;
 * - по CHANNEL.NAME раскладываются email / телефоны / соцсети;
 * - собираются ЕЛС для дальнейшей привязки к компаниям;
 * - в конце отбрасываются группы без валидного имени.
 */
function loadAvelanaGroups(string $filePath, array &$stats): array
{
    $expected = [
        'ИД Адреса',
        'Адрес',
        'Канал',
        'ИД КЛ',
        'Имя КЛ',
        'Фамилия КЛ',
        'Отчество КЛ',
        'ЕЛС',
    ];

    $groups = [];
    $lineNo = 0;

    foreach (iterateCsvAssoc($filePath, $expected) as $row) {
        $lineNo++;

        $sourceId = importNormalizeCell($row['ИД КЛ'] ?? '');
        if ($sourceId === '') {
            importWarn($stats, 'Avelana: строка без CONTACT_PERSON.ID, строка #' . $lineNo);
            continue;
        }

        if (!isset($groups[$sourceId])) {
            $groups[$sourceId] = createEmptyGroup(SOURCE_AVELANA, $sourceId);
        }

        $group = &$groups[$sourceId];
        // Запоминаем строки исходного файла, из которых была собрана группа.
        // Это удобно для последующей диагностики спорных кейсов.
        $group['meta']['line_numbers'][] = $lineNo;

        $firstName = sanitizeAvelanaFirstName(importNormalizeCell($row['Имя КЛ'] ?? ''));
        $lastName = sanitizeOptionalPersonName(importNormalizeCell($row['Фамилия КЛ'] ?? ''));
        $middleName = sanitizeOptionalPersonName(importNormalizeCell($row['Отчество КЛ'] ?? ''));

        if ($firstName !== '') {
            addFioVariant($group, $lastName, $firstName, $middleName);
            $group['meta']['has_valid_name'] = true;
        }

        // Конкретный тип контакта и его значение зависят от канала Avelana.
        $channel = importNormalizeCell($row['Канал'] ?? '');
        $address = importNormalizeCell($row['Адрес'] ?? '');
        appendAvelanaContactByChannel($group, $channel, $address);

        $els = importNormalizeEls(importNormalizeCell($row['ЕЛС'] ?? ''));
        if ($els !== null) {
            $group['els'][$els] = true;
        }
        unset($group);
    }

    foreach ($groups as $sourceId => $group) {
        $stats['avelana_groups_total']++;
        if (empty($group['meta']['has_valid_name'])) {
            unset($groups[$sourceId]);
            $stats['avelana_groups_skipped_without_name']++;
            Logger::info('Avelana: пропущена группа без валидного имени: ' . $sourceId);
        }
    }

    return $groups;
}

/**
 * Загружает CSV ЛК 2.0 и собирает строки в группы по внутреннему id.
 *
 * Для ЛК одна строка уже содержит набор полей клиента, поэтому логика проще:
 * - нормализуем email, телефон и ЕЛС;
 * - пытаемся разобрать "отображаемое имя" на ФИО;
 * - сохраняем всё в общую структуру группы.
 */
function loadLkGroups(string $filePath, array &$stats): array
{
    $expected = [
        'id',
        'email',
        'телефон',
        'email подтвержден',
        'получать уведомления',
        'els',
        'получать квитанцию',
        'отображаемое имя',
    ];

    $groups = [];
    $lineNo = 0;

    foreach (iterateCsvAssoc($filePath, $expected) as $row) {
        $lineNo++;

        $sourceId = importNormalizeCell($row['id'] ?? '');
        if ($sourceId === '') {
            importWarn($stats, 'ЛК: строка без id, строка #' . $lineNo);
            continue;
        }

        if (!isset($groups[$sourceId])) {
            $groups[$sourceId] = createEmptyGroup(SOURCE_LK, $sourceId);
        }

        $group = &$groups[$sourceId];
        $group['meta']['line_numbers'][] = $lineNo;

        $email = importNormalizeEmail(importNormalizeCell($row['email'] ?? ''));
        if ($email !== null) {
            $group['contacts']['emails'][$email] = true;
        }

        $phone = importNormalizePhone(importNormalizeCell($row['телефон'] ?? ''));
        if ($phone !== null) {
            $group['contacts']['phones'][$phone][PHONE_VALUE_TYPE_MOBILE] = true;
        }

        $els = importNormalizeEls(importNormalizeCell($row['els'] ?? ''));
        if ($els !== null) {
            $group['els'][$els] = true;
        }

        [$lastName, $firstName, $middleName] = splitDisplayName(importNormalizeCell($row['отображаемое имя'] ?? ''));
        if ($firstName !== '') {
            addFioVariant($group, $lastName, $firstName, $middleName);
        }
        unset($group);
    }

    $stats['lk_groups_total'] = count($groups);

    return $groups;
}

/**
 * Создаёт пустую универсальную структуру группы клиента.
 *
 * Эта структура используется и для Avelana, и для ЛК, чтобы дальше работать
 * с обеими выгрузками единообразно.
 */
function createEmptyGroup(string $source, string $sourceId): array
{
    return [
        'source' => $source,
        'source_id' => $sourceId,
        'contacts' => [
            'phones' => [],
            'emails' => [],
            'socials' => [],
        ],
        'els' => [],
        'fio_variants' => [],
        'meta' => [
            'line_numbers' => [],
            'has_valid_name' => false,
        ],
    ];
}

/**
 * Обрабатывает массив уже подготовленных групп из одного источника.
 *
 * И для ЛК, и для Avelana используется групповой поиск существующих контактов.
 * Если по контактам группы найдено несколько карточек Bitrix, они объединяются
 * в контакт с максимальным ID, после чего в итоговую карточку дозаписываются
 * недостающие данные из импортируемой группы.
 */
function importGroups(array $groups, string $source, array &$index, array $config, array &$stats): void
{
    foreach ($groups as $group) {
        $stats['groups_processed']++;

        if (!groupHasAnyImportableData($group)) {
            $stats['groups_skipped_without_contacts']++;
            Logger::info(sprintf('%s: пропуск группы %s — нет контактов и ЕЛС', $source, $group['source_id']));
            continue;
        }

        if ($source === SOURCE_LK) {
            importLkGroup($group, $index, $config, $stats);
            continue;
        }

        if ($source === SOURCE_AVELANA) {
            importAvelanaGroup($group, $index, $config, $stats);
            continue;
        }

        $contactId = createContactFromGroup($group, $index, $config, $stats);
        if ($contactId <= 0) {
            importError($stats, sprintf('%s: не удалось создать контакт для группы %s', $source, $group['source_id']));
            continue;
        }

        $stats['new_contacts_created']++;
        syncCompaniesByEls($contactId, array_keys($group['els']), $config, $stats);
    }
}

/**
 * Импортирует одну группу Avelana.
 *
 * Особенность Avelana в том, что перед обычным дозаполнением данных нужно:
 * 1) собрать все контакты Bitrix, найденные по любому контакту группы;
 * 2) выбрать основной контакт с максимальным ID;
 * 3) при необходимости объединить найденные контакты через mergeBatch();
 * 4) уже после этого дописать в основной контакт недостающие данные.
 */
function importAvelanaGroup(array $group, array &$index, array $config, array &$stats): void
{
    $candidateIds = findExistingContactIdsByGroup($group, $index);
    if (!empty($candidateIds)) {
        $stats['existing_contacts_found']++;
        $stats['avelana_groups_with_matches']++;

        // Основным контактом считаем контакт Bitrix с максимальным ID.
        $contactId = resolvePrimaryContactIdByMaxId($candidateIds, $group);
        if (count($candidateIds) > 1) {
            // Если совпало несколько контактов, сначала схлопываем их в один,
            // а уже потом дописываем в него данные из CSV.
            mergeMatchedContactsBatch(
                $contactId,
                $candidateIds,
                $group,
                $index,
                $config,
                $stats,
                'avelana_merge_groups',
                'avelana_contacts_merged'
            );
        }

        syncGroupToExistingContact($contactId, $group, $index, $config, $stats);
        return;
    }

    $contactId = createContactFromGroup($group, $index, $config, $stats);
    if ($contactId <= 0) {
        importError($stats, sprintf('%s: не удалось создать контакт для группы %s', SOURCE_AVELANA, $group['source_id']));
        return;
    }

    $stats['new_contacts_created']++;
    writeAvelanaContactId($contactId, $group['source_id'], $config, $stats);
    syncCompaniesByEls($contactId, array_keys($group['els']), $config, $stats);
}

/**
 * Импортирует одну группу ЛК.
 *
 * Для одной строки ЛК поиск выполняется сразу по телефону и email текущей группы.
 * Все найденные по этим контактам карточки Bitrix собираются в одно множество,
 * после чего объединяются в контакт с максимальным ID. Уже после merge в итоговый
 * контакт дозаписывается недостающий телефон и/или email из строки ЛК.
 */
function importLkGroup(array $group, array &$index, array $config, array &$stats): void
{
    $candidateIds = findExistingContactIdsByGroup($group, $index);
    if (!empty($candidateIds)) {
        $stats['existing_contacts_found']++;
        $stats['lk_groups_with_matches']++;

        $contactId = resolvePrimaryContactIdByMaxId($candidateIds, $group);
        if (count($candidateIds) > 1) {
            mergeMatchedContactsBatch(
                $contactId,
                $candidateIds,
                $group,
                $index,
                $config,
                $stats,
                'lk_merge_groups',
                'lk_contacts_merged'
            );
        }

        syncGroupToExistingContact($contactId, $group, $index, $config, $stats);
        return;
    }

    $contactId = createContactFromGroup($group, $index, $config, $stats);
    if ($contactId <= 0) {
        importError($stats, sprintf('%s: не удалось создать контакт для группы %s', SOURCE_LK, $group['source_id']));
        return;
    }

    $stats['new_contacts_created']++;
    syncCompaniesByEls($contactId, array_keys($group['els']), $config, $stats);
}

/**
 * Проверяет, есть ли в группе хоть что-то полезное для импорта.
 *
 * Если в группе нет ни контактов, ни ЕЛС, то её можно сразу пропустить.
 */
function groupHasAnyImportableData(array $group): bool
{
    return !empty($group['contacts']['phones'])
        || !empty($group['contacts']['emails'])
        || !empty($group['contacts']['socials'])
        || !empty($group['els']);
}

/**
 * Создаёт новый контакт Bitrix из подготовленной группы.
 *
 * При создании:
 * - берётся лучший вариант ФИО;
 * - ставится ASSIGNED_BY_ID и OPENED=Y;
 * - собирается массив FM для email / телефонов / IM;
 * - для Avelana при необходимости сразу записывается CONTACT_PERSON.ID
 *   в кастомное поле контакта;
 * - в UF_CRM_CONTACT_CLIENT_CARD_SOURCE записывается источник создания карточки.
 */
function createContactFromGroup(array $group, array &$index, array $config, array &$stats): int
{
    $fields = [];

    // Для нового контакта берём лучший вариант ФИО, собранный по всей группе.
    $bestFio = chooseBestFioVariant($group['fio_variants']);
    if ($bestFio !== null) {
        if ($bestFio['last'] !== '') {
            $fields['LAST_NAME'] = $bestFio['last'];
        }
        if ($bestFio['name'] !== '') {
            $fields['NAME'] = $bestFio['name'];
        }
        if ($bestFio['second'] !== '') {
            $fields['SECOND_NAME'] = $bestFio['second'];
        }
    }

    if (!empty($config['assigned_by_id'])) {
        $fields['ASSIGNED_BY_ID'] = (int)$config['assigned_by_id'];
    }

    $fields['OPENED'] = 'Y';
    // Все найденные контакты сразу готовим в штатный формат Bitrix-мультиполей.
    $fields['FM'] = buildFmPayloadForCreate($group, $config);

    if ($group['source'] === SOURCE_AVELANA && $config['avelana_contact_id_field'] !== '') {
        $fields[$config['avelana_contact_id_field']] = $group['source_id'];
    }

    $clientCardSourceField = trim((string)($config['client_card_source_field'] ?? ''));
    $clientCardSourceValue = (int)($config['client_card_source_values'][$group['source']] ?? 0);
    if ($clientCardSourceField !== '' && $clientCardSourceValue > 0) {
        $fields[$clientCardSourceField] = $clientCardSourceValue;
    }

    if ($config['dry_run']) {
        Logger::info('[DRY-RUN] CREATE CONTACT: ' . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $fakeId = generateDryRunId();
        registerGroupContactsInIndex($fakeId, $group, $index, $config);
        return $fakeId;
    }

    $contact = new CCrmContact(false);
    $contactId = (int)$contact->Add($fields, true, ['CURRENT_USER' => (int)($config['assigned_by_id'] ?: 1)]);

    if ($contactId <= 0) {
        Logger::error('Ошибка создания контакта: ' . $contact->LAST_ERROR);
        return 0;
    }

    Logger::info(sprintf('Создан контакт #%d из %s:%s', $contactId, $group['source'], $group['source_id']));
    registerGroupContactsInIndex($contactId, $group, $index, $config);

    return $contactId;
}

/**
 * Дозаписывает в уже существующий контакт недостающие данные из группы.
 *
 * Важно:
 * - ФИО существующего контакта не обновляется;
 * - добавляются только отсутствующие email / телефоны / соцсети;
 * - для Avelana при необходимости пишется ID источника;
 * - выполняется привязка к компаниям по ЕЛС.
 */
function syncGroupToExistingContact(int $contactId, array $group, array &$index, array $config, array &$stats): void
{
    if (!isOpenedContact($contactId)) {
        importWarn($stats, sprintf('%s:%s — контакт #%d пропущен, потому что OPENED != Y', $group['source'], $group['source_id'], $contactId));
        return;
    }

    // Этот флаг нужен только для статистики: считаем контакт обновлённым,
    // если в него реально было что-то дозаписано.
    $wasUpdated = false;

    foreach ($group['contacts']['emails'] as $email => $_) {
        if (!isset($index['contact_contacts'][$contactId]['emails'][$email])) {
            addContactMultiField($contactId, EMAIL_TYPE, EMAIL_VALUE_TYPE_HOME, $email, $config, $stats);
            $index['contact_contacts'][$contactId]['emails'][$email] = true;
            $index['email'][$email][$contactId] = true;
            $stats['emails_added']++;
            $wasUpdated = true;
        }
    }

    foreach ($group['contacts']['phones'] as $phone => $valueTypes) {
        $phone = (string)$phone;
        $existingValueTypes = $index['contact_contacts'][$contactId]['phones'][$phone] ?? [];

        if (isset($valueTypes[PHONE_VALUE_TYPE_MOBILE]) && empty($existingValueTypes)) {
            addContactMultiField($contactId, PHONE_TYPE, PHONE_VALUE_TYPE_MOBILE, $phone, $config, $stats);
            $index['contact_contacts'][$contactId]['phones'][$phone][PHONE_VALUE_TYPE_MOBILE] = true;
            $index['phone'][$phone][$contactId] = true;
            $stats['phones_added']++;
            $wasUpdated = true;
        }

        if (isset($valueTypes[PHONE_VALUE_TYPE_OTHER]) && !isset($existingValueTypes[PHONE_VALUE_TYPE_OTHER])) {
            addContactMultiField($contactId, PHONE_TYPE, PHONE_VALUE_TYPE_OTHER, $phone, $config, $stats);
            $index['contact_contacts'][$contactId]['phones'][$phone][PHONE_VALUE_TYPE_OTHER] = true;
            $index['phone'][$phone][$contactId] = true;
            $stats['phones_added']++;
            $wasUpdated = true;
        }
    }

    if (!empty($config['store_socials_in_im'])) {
        foreach ($group['contacts']['socials'] as $socialKey => $_) {
            if (!isset($index['contact_contacts'][$contactId]['socials'][$socialKey])) {
                $socialField = importResolveSocialFieldData($socialKey);
                if ($socialField === null) {
                    continue;
                }

                addContactMultiField(
                    $contactId,
                    IM_TYPE,
                    $socialField['value_type'],
                    $socialField['value'],
                    $config,
                    $stats
                );
                $index['contact_contacts'][$contactId]['socials'][$socialKey] = true;
                $index['social'][$socialKey][$contactId] = true;
                $stats['socials_added']++;
                $wasUpdated = true;
            }
        }
    }

    if ($group['source'] === SOURCE_AVELANA) {
        if (writeAvelanaContactId($contactId, $group['source_id'], $config, $stats)) {
            $wasUpdated = true;
        }
    }

    syncCompaniesByEls($contactId, array_keys($group['els']), $config, $stats);

    if ($wasUpdated) {
        $stats['contacts_updated']++;
    }
}

/**
 * Записывает CONTACT_PERSON.ID из Avelana в пользовательское поле контакта.
 *
 * Поле не перетирается, если в нём уже лежит другое непустое значение:
 * в этом случае пишется предупреждение в лог.
 */
function writeAvelanaContactId(int $contactId, string $avelanaId, array $config, array &$stats): bool
{
    $fieldName = trim((string)$config['avelana_contact_id_field']);
    if ($fieldName === '') {
        return false;
    }

    if (!isOpenedContact($contactId)) {
        importWarn($stats, sprintf('Контакт #%d: запись ID Авеланы пропущена, потому что OPENED != Y', $contactId));
        return false;
    }

    $existing = getContactFieldValue($contactId, $fieldName);
    if ($existing !== null && $existing !== '' && (string)$existing !== $avelanaId) {
        Logger::warning(sprintf(
            'Контакт #%d: поле %s уже заполнено другим значением (%s), новое значение %s не записано',
            $contactId,
            $fieldName,
            (string)$existing,
            $avelanaId
        ));
        return false;
    }

    if ((string)$existing === $avelanaId) {
        return false;
    }

    $fields = [$fieldName => $avelanaId];

    if ($config['dry_run']) {
        Logger::info(sprintf('[DRY-RUN] CONTACT #%d update %s=%s', $contactId, $fieldName, $avelanaId));
        $stats['avelana_id_written']++;
        return true;
    }

    $contact = new CCrmContact(false);
    $result = $contact->Update($contactId, $fields, true, true, ['CURRENT_USER' => (int)($config['assigned_by_id'] ?: 1)]);
    if (!$result) {
        Logger::error(sprintf('Контакт #%d: ошибка записи %s: %s', $contactId, $fieldName, $contact->LAST_ERROR));
        return false;
    }

    $stats['avelana_id_written']++;
    return true;
}

/**
 * Возвращает значение произвольного поля контакта, но только для OPENED=Y.
 *
 * Используется для безопасного чтения перед обновлением пользовательских полей.
 */
function getContactFieldValue(int $contactId, string $fieldName)
{
    $res = CCrmContact::GetListEx([], ['=ID' => $contactId, '=OPENED' => 'Y', 'CHECK_PERMISSIONS' => 'N'], false, false, ['ID', $fieldName]);
    $row = $res ? $res->Fetch() : false;
    return $row[$fieldName] ?? null;
}

/**
 * Добавляет одно мультиполе контакту через CCrmFieldMulti.
 *
 * В сухом прогоне только пишет действие в лог, без записи в CRM.
 */
function addContactMultiField(int $contactId, string $typeId, string $valueType, $value, array $config, array &$stats): void
{
    if (!isOpenedContact($contactId)) {
        importWarn($stats, sprintf('Контакт #%d: добавление мультиполя %s/%s пропущено, потому что OPENED != Y', $contactId, $typeId, $valueType));
        return;
    }

    $fields = [
        'ENTITY_ID' => ENTITY_ID_CONTACT,
        'ELEMENT_ID' => $contactId,
        'TYPE_ID' => $typeId,
        'VALUE_TYPE' => $valueType,
        'VALUE' => (string)$value,
    ];

    if ($config['dry_run']) {
        Logger::info('[DRY-RUN] ADD FM: ' . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return;
    }

    $multi = new CCrmFieldMulti();
    $multiId = $multi->Add($fields);
    if (!(int)$multiId) {
        importError($stats, 'Не удалось добавить мультиполе: ' . json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return;
    }

    Logger::info(sprintf('Контакт #%d: добавлено мультиполе %s/%s=%s', $contactId, $typeId, $valueType, $value));
}

/**
 * Формирует массив FM для создания нового контакта.
 *
 * Bitrix ожидает мультиполя в формате:
 *   FM[TYPE][nX] = ['VALUE' => ..., 'VALUE_TYPE' => ...]
 * Поэтому здесь собирается именно такая структура.
 */
function buildFmPayloadForCreate(array $group, array $config): array
{
    $fm = [];
    $counter = 0;

    foreach (array_keys($group['contacts']['emails']) as $email) {
        $counter++;
        $fm[EMAIL_TYPE]['n' . $counter] = [
            'VALUE' => $email,
            'VALUE_TYPE' => EMAIL_VALUE_TYPE_HOME,
        ];
    }

    foreach ($group['contacts']['phones'] as $phone => $valueTypes) {
        $phone = (string)$phone;
        if (isset($valueTypes[PHONE_VALUE_TYPE_MOBILE])) {
            $counter++;
            $fm[PHONE_TYPE]['n' . $counter] = [
                'VALUE' => $phone,
                'VALUE_TYPE' => PHONE_VALUE_TYPE_MOBILE,
            ];
        }
        if (isset($valueTypes[PHONE_VALUE_TYPE_OTHER])) {
            $counter++;
            $fm[PHONE_TYPE]['n' . $counter] = [
                'VALUE' => $phone,
                'VALUE_TYPE' => PHONE_VALUE_TYPE_OTHER,
            ];
        }
    }

    if (!empty($config['store_socials_in_im'])) {
        foreach (array_keys($group['contacts']['socials']) as $socialKey) {
            $socialField = importResolveSocialFieldData($socialKey);
            if ($socialField === null) {
                continue;
            }

            $counter++;
            $fm[IM_TYPE]['n' . $counter] = [
                'VALUE' => $socialField['value'],
                'VALUE_TYPE' => $socialField['value_type'],
            ];
        }
    }

    return $fm;
}

/**
 * Регистрирует контакты группы в локальном индексе.
 *
 * Индекс нужен, чтобы в рамках одного запуска скрипта повторно не искать
 * уже созданные/обновлённые значения напрямую в Битриксе.
 */
function registerGroupContactsInIndex(int $contactId, array $group, array &$index, array $config): void
{
    foreach (array_keys($group['contacts']['emails']) as $email) {
        $index['email'][$email][$contactId] = true;
        $index['contact_contacts'][$contactId]['emails'][$email] = true;
    }

    foreach ($group['contacts']['phones'] as $phone => $valueTypes) {
        $phone = (string)$phone;
        $index['phone'][$phone][$contactId] = true;
        foreach (array_keys($valueTypes) as $valueType) {
            $index['contact_contacts'][$contactId]['phones'][$phone][$valueType] = true;
        }
    }

    if (!empty($config['store_socials_in_im'])) {
        foreach (array_keys($group['contacts']['socials']) as $socialKey) {
            $index['social'][$socialKey][$contactId] = true;
            $index['contact_contacts'][$contactId]['socials'][$socialKey] = true;
        }
    }
}

/**
 * Возвращает один найденный контакт для группы.
 *
 * Если найдено несколько контактов, основным считается контакт с максимальным ID.
 * В актуальном сценарии для ЛК и Avelana используется более полная логика merge,
 * но этот helper оставлен как безопасный fallback.
 */
function findExistingContactIdByGroup(array $group, array $index): int
{
    $ids = findExistingContactIdsByGroup($group, $index);
    if (empty($ids)) {
        return 0;
    }

    return resolvePrimaryContactIdByMaxId($ids, $group);
}

/**
 * Ищет все контакты Bitrix, которые совпали с группой хотя бы по одному контакту.
 *
 * Источники поиска:
 * - email
 * - телефон
 * - IM-контакты (соцсети и мессенджеры, если они хранятся в IM)
 *
 * Возвращается уникальный отсортированный список ID контактов.
 */
function findExistingContactIdsByGroup(array $group, array $index): array
{
    $candidateIds = [];

    foreach (array_keys($group['contacts']['emails']) as $email) {
        foreach (array_keys($index['email'][$email] ?? []) as $contactId) {
            $candidateIds[(int)$contactId] = true;
        }
    }

    foreach (array_keys($group['contacts']['phones']) as $phone) {
        $phone = (string)$phone;
        foreach (array_keys($index['phone'][$phone] ?? []) as $contactId) {
            $candidateIds[(int)$contactId] = true;
        }
    }

    foreach (array_keys($group['contacts']['socials']) as $socialKey) {
        foreach (array_keys($index['social'][$socialKey] ?? []) as $contactId) {
            $candidateIds[(int)$contactId] = true;
        }
    }

    $ids = array_values(array_unique(array_filter(array_map('intval', array_keys($candidateIds)))));
    sort($ids, SORT_NUMERIC);

    return $ids;
}

/**
 * Выбирает основной контакт для импортируемой группы.
 *
 * По ТЗ основным считается контакт Bitrix с максимальным ID.
 */
function resolvePrimaryContactIdByMaxId(array $candidateIds, array $group): int
{
    $candidateIds = array_values(array_unique(array_filter(array_map('intval', $candidateIds))));
    if (empty($candidateIds)) {
        return 0;
    }

    rsort($candidateIds, SORT_NUMERIC);
    $primaryId = $candidateIds[0];

    Logger::info(sprintf(
        '%s:%s — по группе найдено контактов: [%s], основным выбран контакт с максимальным ID #%d',
        $group['source'],
        $group['source_id'],
        implode(', ', $candidateIds),
        $primaryId
    ));

    return $primaryId;
}

/**
 * Выполняет batch-объединение найденных контактов в основной контакт.
 *
 * Логика:
 * - основным остаётся контакт с максимальным ID;
 * - остальные контакты передаются как seedIDs в ContactMerger::mergeBatch();
 * - перед merge запоминается ФИО основного контакта;
 * - после merge ФИО основного контакта восстанавливается обратно.
 *
 * После merge локальный индекс тоже обновляется, чтобы дальнейшая обработка
 * работала уже с одной итоговой карточкой.
 */
function mergeMatchedContactsBatch(
    int $primaryContactId,
    array $candidateIds,
    array $group,
    array &$index,
    array $config,
    array &$stats,
    string $mergeGroupsStatKey,
    string $mergedContactsStatKey
): void {
    $candidateIds = array_values(array_unique(array_filter(array_map('intval', $candidateIds))));
    if ($primaryContactId <= 0 || count($candidateIds) <= 1) {
        return;
    }

    rsort($candidateIds, SORT_NUMERIC);
    $secondaryIds = array_values(array_filter($candidateIds, static fn(int $id): bool => $id !== $primaryContactId));
    if (empty($secondaryIds)) {
        return;
    }

    if (!isOpenedContact($primaryContactId)) {
        importWarn(
            $stats,
            sprintf(
                '%s:%s — batch merge пропущен, основной контакт #%d не имеет OPENED=Y',
                $group['source'],
                $group['source_id'],
                $primaryContactId
            )
        );
        return;
    }

    foreach ($secondaryIds as $secondaryContactId) {
        if (!isOpenedContact($secondaryContactId)) {
            importWarn(
                $stats,
                sprintf(
                    '%s:%s — batch merge пропущен, вторичный контакт #%d не имеет OPENED=Y',
                    $group['source'],
                    $group['source_id'],
                    $secondaryContactId
                )
            );
            return;
        }
    }

    // Перед merge запоминаем исходное ФИО мастера, потому что merger Bitrix
    // может частично изменить его значениями из объединяемых контактов.
    $primaryFio = getContactBaseFields($primaryContactId, ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME']);

    Logger::info(sprintf(
        '%s:%s — batch merge контактов [%s] в основной контакт #%d с сохранением ФИО основного контакта',
        $group['source'],
        $group['source_id'],
        implode(', ', $secondaryIds),
        $primaryContactId
    ));

    if ($config['dry_run']) {
        Logger::info(sprintf(
            '[DRY-RUN] CONTACT batch merge seeds=[%s] target=%d',
            implode(', ', $secondaryIds),
            $primaryContactId
        ));
    } else {
        try {
            $mergeUserId = getMergeUserId($config);
            // Выполняем одно batch-объединение: все secondary-контакты будут
            // слиты в основной контакт и затем удалены самим merger'ом Bitrix.
            $merger = new ContactMerger($mergeUserId);
            $merger->mergeBatch($secondaryIds, $primaryContactId, null);
        } catch (Throwable $e) {
            importError(
                $stats,
                sprintf(
                    '%s:%s — ошибка batch merge контактов [%s] в #%d: %s',
                    $group['source'],
                    $group['source_id'],
                    implode(', ', $secondaryIds),
                    $primaryContactId,
                    $e->getMessage()
                )
            );
            return;
        }

        // После merge возвращаем мастеру его исходное ФИО по требованию ТЗ.
        restorePrimaryContactFio($primaryContactId, $primaryFio, $config, $stats);
    }

    mergeSecondaryContactIndexesIntoPrimary($primaryContactId, $secondaryIds, $index);

    $stats[$mergeGroupsStatKey] = (int)($stats[$mergeGroupsStatKey] ?? 0) + 1;
    $stats[$mergedContactsStatKey] = (int)($stats[$mergedContactsStatKey] ?? 0) + count($secondaryIds);
}

/**
 * Возвращает ID пользователя, от имени которого будет выполняться merge.
 *
 * Сначала берём значение из конфига, а если оно не задано — пробуем взять
 * текущего авторизованного пользователя Bitrix.
 */
function getMergeUserId(array $config): int
{
    $userId = (int)($config['merge']['user_id'] ?? 0);

    if ($userId > 0) {
        return $userId;
    }

    global $USER;
    if (is_object($USER) && method_exists($USER, 'GetID')) {
        $currentUserId = (int)$USER->GetID();
        if ($currentUserId > 0) {
            return $currentUserId;
        }
    }

    throw new RuntimeException('Не задан user_id для ContactMerger');
}

/**
 * Строит локальный индекс уже существующих открытых контактов Bitrix.
 *
 * Индекс включает:
 * - phone[value][contactId]
 * - email[value][contactId]
 * - social[value][contactId]
 * - contact_contacts[contactId][...]
 *
 * В индекс попадают только контакты с OPENED=Y.
 */
function buildExistingContactIndex(): array
{
    $index = [
        'phone' => [],
        'email' => [],
        'social' => [],
        'contact_contacts' => [],
        'opened_contact_ids' => getOpenedContactIdsMap(),
    ];

    if (empty($index['opened_contact_ids'])) {
        Logger::warning('Не найдено ни одного контакта с OPENED=Y для построения индекса');
        return $index;
    }

    $res = CCrmFieldMulti::GetListEx(
        ['ID' => 'ASC'],
        ['ENTITY_ID' => ENTITY_ID_CONTACT],
        false,
        false,
        ['ID', 'ELEMENT_ID', 'TYPE_ID', 'VALUE_TYPE', 'VALUE']
    );

    while ($row = $res->Fetch()) {
        $contactId = (int)$row['ELEMENT_ID'];
        if (!isset($index['opened_contact_ids'][$contactId])) {
            continue;
        }

        $typeId = (string)$row['TYPE_ID'];
        $valueType = (string)$row['VALUE_TYPE'];
        $value = importNormalizeCell((string)$row['VALUE']);

        if ($typeId === PHONE_TYPE) {
            $phone = importNormalizePhone($value);
            if ($phone !== null) {
                $index['phone'][$phone][$contactId] = true;
                $index['contact_contacts'][$contactId]['phones'][$phone][$valueType] = true;
            }
            continue;
        }

        if ($typeId === EMAIL_TYPE) {
            $email = importNormalizeEmail($value);
            if ($email !== null) {
                $index['email'][$email][$contactId] = true;
                $index['contact_contacts'][$contactId]['emails'][$email] = true;
            }
            continue;
        }

        if ($typeId === IM_TYPE) {
            $socialKey = importNormalizeStoredSocialValue($valueType, $value);
            if ($socialKey !== null) {
                $index['social'][$socialKey][$contactId] = true;
                $index['contact_contacts'][$contactId]['socials'][$socialKey] = true;
            }
        }
    }

    Logger::info(sprintf(
        'Построен индекс контактов OPENED=Y: contacts=%d, phones=%d, emails=%d, socials=%d',
        count($index['opened_contact_ids']),
        count($index['phone']),
        count($index['email']),
        count($index['social'])
    ));

    return $index;
}

/**
 * Возвращает карту всех контактов Bitrix с OPENED=Y.
 *
 * Формат результата:
 *   [contactId => true]
 * Такая карта удобна для быстрых isset-проверок.
 */
function getOpenedContactIdsMap(): array
{
    $openedContactIds = [];

    $res = CCrmContact::GetListEx(
        ['ID' => 'ASC'],
        [
            '=OPENED' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ],
        false,
        false,
        ['ID']
    );

    while ($row = $res->Fetch()) {
        $contactId = (int)($row['ID'] ?? 0);
        if ($contactId > 0) {
            $openedContactIds[$contactId] = true;
        }
    }

    return $openedContactIds;
}

/**
 * Быстро проверяет, открыт ли контакт для участия в импорте.
 *
 * По текущему ТЗ любые операции разрешены только для контактов с OPENED=Y.
 */
function isOpenedContact(int $contactId): bool
{
    if ($contactId <= 0) {
        return false;
    }

    $res = CCrmContact::GetListEx(
        ['ID' => 'ASC'],
        [
            '=ID' => $contactId,
            '=OPENED' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ],
        false,
        ['nTopCount' => 1],
        ['ID']
    );

    return (bool)($res && $res->Fetch());
}

/**
 * Привязывает контакт к компаниям, найденным по ЕЛС.
 *
 * ЕЛС ищется в поле компании, указанном в config['company_binding']['company_els_field'].
 * При необходимости после привязки может быть установлен и COMPANY_ID как основная компания.
 */
function syncCompaniesByEls(int $contactId, array $elsList, array $config, array &$stats): void
{
    if (!isOpenedContact($contactId)) {
        importWarn($stats, sprintf('Контакт #%d: привязка к компаниям пропущена, потому что OPENED != Y', $contactId));
        return;
    }

    $bindingConfig = $config['company_binding'] ?? [];
    if (empty($bindingConfig['enabled']) || empty($elsList)) {
        return;
    }

    $companyElsField = trim((string)($bindingConfig['company_els_field'] ?? ''));
    if ($companyElsField === '') {
        importError($stats, 'Не настроен company_binding.company_els_field');
        return;
    }

    // Текущие привязки читаем заранее, чтобы не пытаться повторно привязать
    // контакт к тем же самым компаниям.
    $currentCompanyIds = array_map('intval', ContactCompanyTable::getContactCompanyIDs($contactId));
    $currentCompanyIds = array_values(array_unique(array_filter($currentCompanyIds)));

    $companyIdsToBind = [];

    foreach ($elsList as $els) {
        $els = (string)$els;
        $companyIds = findCompanyIdsByEls($els, $companyElsField, (int)($bindingConfig['company_search_limit'] ?? 50));

        if (empty($companyIds)) {
            Logger::info(sprintf('ЕЛС %s: компании не найдены', $els));
            continue;
        }

        foreach ($companyIds as $companyId) {
            if (!in_array($companyId, $currentCompanyIds, true) && !in_array($companyId, $companyIdsToBind, true)) {
                $companyIdsToBind[] = $companyId;
            }
        }
    }

    if (empty($companyIdsToBind)) {
        maybeSetPrimaryCompany($contactId, $currentCompanyIds, $config, $stats);
        return;
    }

    if ($config['dry_run']) {
        foreach ($companyIdsToBind as $companyId) {
            Logger::info(sprintf('[DRY-RUN] CONTACT #%d bind to COMPANY #%d', $contactId, $companyId));
            $stats['company_links_added']++;
        }

        $futureCompanyIds = array_values(array_unique(array_merge($currentCompanyIds, $companyIdsToBind)));
        maybeSetPrimaryCompany($contactId, $futureCompanyIds, $config, $stats);
        return;
    }

    try {
        ContactCompanyTable::bindCompanyIDs($contactId, $companyIdsToBind);
    } catch (Throwable $e) {
        importError($stats, sprintf('Контакт #%d: ошибка привязки к компаниям: %s', $contactId, $e->getMessage()));
        return;
    }

    foreach ($companyIdsToBind as $companyId) {
        Logger::info(sprintf('Контакт #%d привязан к компании #%d', $contactId, $companyId));
        $stats['company_links_added']++;
    }

    $currentCompanyIds = array_values(array_unique(array_merge($currentCompanyIds, $companyIdsToBind)));
    maybeSetPrimaryCompany($contactId, $currentCompanyIds, $config, $stats);
}

/**
 * Ищет компании по номеру ЕЛС в указанном пользовательском поле.
 *
 * Для ускорения используется простой статический кэш по комбинации
 * "поле + ЕЛС + limit".
 */
function findCompanyIdsByEls(string $els, string $companyElsField, int $limit = 50): array
{
    $els = (string)$els;

    // В рамках одного запуска один и тот же ЕЛС может встретиться много раз,
    // поэтому добавлен простой in-memory кэш.
    static $cache = [];

    $cacheKey = $companyElsField . '|' . $els . '|' . $limit;
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $companyIds = [];

    $res = CCrmCompany::GetListEx(
        ['ID' => 'ASC'],
        [
            '=' . $companyElsField => $els,
            'CHECK_PERMISSIONS' => 'N',
        ],
        false,
        ['nTopCount' => $limit],
        ['ID', 'TITLE', $companyElsField]
    );

    while ($row = $res->Fetch()) {
        $companyId = (int)($row['ID'] ?? 0);
        if ($companyId > 0) {
            $companyIds[] = $companyId;
        }
    }

    $companyIds = array_values(array_unique($companyIds));
    $cache[$cacheKey] = $companyIds;

    return $companyIds;
}


/**
 * Переносит данные вторичных контактов из локального индекса в основной контакт.
 *
 * Это нужно только для локального состояния скрипта. Физический merge уже сделал Bitrix,
 * а здесь мы лишь синхронизируем собственный индекс, чтобы не работать с удалёнными seed-записями.
 */
function mergeSecondaryContactIndexesIntoPrimary(int $primaryContactId, array $secondaryIds, array &$index): void
{
    $primaryContactId = (int)$primaryContactId;
    if ($primaryContactId <= 0 || empty($secondaryIds)) {
        return;
    }

    foreach ($secondaryIds as $secondaryContactId) {
        $secondaryContactId = (int)$secondaryContactId;
        if ($secondaryContactId <= 0 || $secondaryContactId === $primaryContactId) {
            continue;
        }

        $secondaryContacts = $index['contact_contacts'][$secondaryContactId] ?? ['emails' => [], 'phones' => [], 'socials' => []];

        foreach (array_keys($secondaryContacts['emails'] ?? []) as $email) {
            $index['contact_contacts'][$primaryContactId]['emails'][$email] = true;
            $index['email'][$email][$primaryContactId] = true;
        }

        foreach (($secondaryContacts['phones'] ?? []) as $phone => $valueTypes) {
            $phone = (string)$phone;
            foreach (array_keys($valueTypes) as $valueType) {
                $index['contact_contacts'][$primaryContactId]['phones'][$phone][$valueType] = true;
            }
            $index['phone'][$phone][$primaryContactId] = true;
        }

        foreach (array_keys($secondaryContacts['socials'] ?? []) as $socialKey) {
            $index['contact_contacts'][$primaryContactId]['socials'][$socialKey] = true;
            $index['social'][$socialKey][$primaryContactId] = true;
        }

        removeContactFromIndex($secondaryContactId, $index);
    }

    $index['opened_contact_ids'][$primaryContactId] = true;
}

/**
 * Возвращает основному контакту исходные NAME / LAST_NAME / SECOND_NAME после merge.
 *
 * Это важно, потому что merger может перетащить ФИО из одной из seed-карточек,
 * а по ТЗ ФИО основного контакта должно сохраниться прежним.
 */
function restorePrimaryContactFio(int $contactId, array $primaryFio, array $config, array &$stats): void
{
    if ($contactId <= 0 || empty($primaryFio)) {
        return;
    }

    $fields = [
        'NAME' => (string)($primaryFio['NAME'] ?? ''),
        'LAST_NAME' => (string)($primaryFio['LAST_NAME'] ?? ''),
        'SECOND_NAME' => (string)($primaryFio['SECOND_NAME'] ?? ''),
    ];

    $contact = new CCrmContact(false);
    $result = $contact->Update($contactId, $fields, true, true, ['CURRENT_USER' => (int)($config['assigned_by_id'] ?: 1)]);
    if (!$result) {
        importError($stats, sprintf('Контакт #%d: не удалось восстановить исходное ФИО после слияния: %s', $contactId, $contact->LAST_ERROR));
    }
}

/**
 * Полностью удаляет контакт из локального индекса.
 *
 * Используется после merge для seed-контактов, которые больше не должны
 * участвовать в дальнейшей логике текущего запуска.
 */
function removeContactFromIndex(int $contactId, array &$index): void
{
    $contactId = (int)$contactId;
    if ($contactId <= 0) {
        return;
    }

    foreach (['email', 'phone', 'social'] as $type) {
        foreach ($index[$type] as $value => $contactIdsMap) {
            if (isset($contactIdsMap[$contactId])) {
                unset($index[$type][$value][$contactId]);
                if (empty($index[$type][$value])) {
                    unset($index[$type][$value]);
                }
            }
        }
    }

    unset($index['contact_contacts'][$contactId], $index['opened_contact_ids'][$contactId]);
}

/**
 * При необходимости записывает COMPANY_ID как основную компанию контакта.
 *
 * Делает это только если такая логика разрешена в конфиге.
 * По умолчанию можно ограничить изменение случаем, когда COMPANY_ID у контакта пустой.
 */
function maybeSetPrimaryCompany(int $contactId, array $companyIds, array $config, array &$stats): void
{
    if (!isOpenedContact($contactId)) {
        importWarn($stats, sprintf('Контакт #%d: установка основной компании пропущена, потому что OPENED != Y', $contactId));
        return;
    }

    $bindingConfig = $config['company_binding'] ?? [];
    if (empty($bindingConfig['set_primary_company']) || empty($companyIds)) {
        return;
    }

    $contactFields = getContactBaseFields($contactId, ['COMPANY_ID']);
    $currentPrimaryCompanyId = (int)($contactFields['COMPANY_ID'] ?? 0);

    if (!empty($bindingConfig['update_primary_company_if_empty_only']) && $currentPrimaryCompanyId > 0) {
        return;
    }

    $primaryCompanyId = (int)reset($companyIds);
    if ($primaryCompanyId <= 0 || $primaryCompanyId === $currentPrimaryCompanyId) {
        return;
    }

    if ($config['dry_run']) {
        Logger::info(sprintf('[DRY-RUN] CONTACT #%d set COMPANY_ID=%d', $contactId, $primaryCompanyId));
        return;
    }

    $contact = new CCrmContact(false);
    $updateFields = [
        'COMPANY_ID' => $primaryCompanyId,
    ];
    $result = $contact->Update(
        $contactId,
        $updateFields,
        true,
        true,
        ['CURRENT_USER' => (int)($config['assigned_by_id'] ?: 1)]
    );
    if (!$result) {
        importError($stats, sprintf('Контакт #%d: ошибка установки COMPANY_ID=%d: %s', $contactId, $primaryCompanyId, $contact->LAST_ERROR));
        return;
    }

    Logger::info(sprintf('Контакт #%d: установлен основной COMPANY_ID=%d', $contactId, $primaryCompanyId));
}

/**
 * Читает базовые поля контакта по ID, но только для OPENED=Y.
 *
 * Используется в местах, где нужно аккуратно посмотреть текущее состояние контакта
 * перед merge или update.
 */
function getContactBaseFields(int $contactId, array $select = ['ID']): array
{
    $res = CCrmContact::GetListEx(
        ['ID' => 'ASC'],
        [
            '=ID' => $contactId,
            '=OPENED' => 'Y',
            'CHECK_PERMISSIONS' => 'N',
        ],
        false,
        ['nTopCount' => 1],
        $select
    );

    $row = $res->Fetch();
    return is_array($row) ? $row : [];
}

/**
 * Нормализует произвольное значение в массив целочисленных ID.
 *
 * Хелпер оставлен универсальным на случай, когда Bitrix-методы могут вернуть
 * либо один ID, либо массив ID.
 */
function normalizeIdArray($value): array
{
    if (is_array($value)) {
        return array_values(array_unique(array_filter(array_map('intval', $value))));
    }

    $value = (int)$value;
    return $value > 0 ? [$value] : [];
}

/**
 * Ищет дубли в локальном индексе после завершения импорта.
 *
 * Дублем считается значение контакта, которое привязано более чем к одному контакту.
 */
function detectDuplicates(array $index): array
{
    $duplicates = [
        'phone' => [],
        'email' => [],
        'social' => [],
    ];

    // Проверяем дубли по всем контактным сущностям, которые участвуют в поиске.
    foreach (['phone', 'email', 'social'] as $type) {
        foreach ($index[$type] as $value => $contactIdsMap) {
            $contactIds = array_map('intval', array_keys($contactIdsMap));
            if (count($contactIds) > 1) {
                sort($contactIds, SORT_NUMERIC);
                $duplicates[$type][$value] = $contactIds;
            }
        }
    }

    return $duplicates;
}

/**
 * Пишет в лог сводку по найденным дублям и первые 20 значений каждого типа.
 *
 * Ограничение по 20 нужно, чтобы лог не разрастался бесконтрольно.
 */
function logDuplicateReport(array $duplicates): void
{
    $summary = [
        'phone' => count($duplicates['phone']),
        'email' => count($duplicates['email']),
        'social' => count($duplicates['social']),
    ];

    Logger::info('Проверка дублей завершена: ' . json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

    foreach (['phone', 'email', 'social'] as $type) {
        $i = 0;
        foreach ($duplicates[$type] as $value => $contactIds) {
            Logger::warning(sprintf('DUPLICATE %s: %s => [%s]', strtoupper($type), $value, implode(', ', $contactIds)));
            $i++;
            if ($i >= 20) {
                Logger::warning(sprintf('Для %s показаны только первые 20 дублей', $type));
                break;
            }
        }
    }
}

/**
 * Разбирает одну строку Avelana по типу канала и добавляет контакт в группу.
 *
 * Правила соответствуют ТЗ:
 * - Exchange -> email
 * - Sms / Voice -> телефон MOBILE
 * - WhatsApp.MfHub -> телефон MOBILE + IM / OTHER
 * - Telegram / VK -> социальный идентификатор
 * - BACKCALL / VKPublic -> пропуск
 */
function appendAvelanaContactByChannel(array &$group, string $channel, string $address): void
{
    // CHANNEL.NAME из Avelana определяет не только тип контакта,
    // но и правила его валидации и формат хранения в Bitrix.
    switch ($channel) {
        case 'Exchange':
            $email = importNormalizeEmail($address);
            if ($email !== null) {
                $group['contacts']['emails'][$email] = true;
            }
            return;

        case 'Sms':
        case 'Voice':
            $phone = importNormalizePhone($address);
            if ($phone !== null) {
                $group['contacts']['phones'][$phone][PHONE_VALUE_TYPE_MOBILE] = true;
            }
            return;

        case 'WhatsApp.MfHub':
            $phone = importNormalizePhone($address);
            if ($phone !== null) {
                // По ТЗ номер WhatsApp нужно записывать в два места:
                // 1) как обычный мобильный телефон;
                // 2) как IM / OTHER, чтобы он отдельно участвовал и в поиске, и в хранении.
                $group['contacts']['phones'][$phone][PHONE_VALUE_TYPE_MOBILE] = true;
                $group['contacts']['socials'][SOCIAL_OTHER . ':' . $phone] = true;
            }
            return;

        case 'Telegram':
            $telegramId = extractNumericSocialId($address);
            if ($telegramId !== null) {
                $group['contacts']['socials'][SOCIAL_TELEGRAM . ':' . $telegramId] = true;
            }
            return;

        case 'VK':
            $vkId = extractNumericSocialId($address);
            if ($vkId !== null) {
                $group['contacts']['socials'][SOCIAL_VK . ':' . $vkId] = true;
            }
            return;

        case 'BACKCALL':
        case 'VKPublic':
        default:
            return;
    }
}

/**
 * Добавляет ещё один вариант ФИО в статистику группы.
 *
 * Для каждого варианта хранится:
 * - сама тройка ФИО;
 * - полнота (rank);
 * - частота встречаемости;
 * - порядок первого появления.
 */
function addFioVariant(array &$group, string $lastName, string $firstName, string $middleName): void
{
    $rank = getFioRank($lastName, $firstName, $middleName);
    if ($rank <= 0) {
        return;
    }

    $key = mb_strtolower($lastName . '|' . $firstName . '|' . $middleName);
    if (!isset($group['fio_variants'][$key])) {
        $group['fio_variants'][$key] = [
            'last' => $lastName,
            'name' => $firstName,
            'second' => $middleName,
            'rank' => $rank,
            'count' => 0,
            'first_seen' => count($group['fio_variants']) + 1,
        ];
    }

    $group['fio_variants'][$key]['count']++;
}

/**
 * Выбирает лучший вариант ФИО из всех собранных по группе.
 *
 * Приоритет:
 * 1) более полный вариант;
 * 2) более частый вариант;
 * 3) более раннее появление в источнике.
 */
function chooseBestFioVariant(array $variants): ?array
{
    if (empty($variants)) {
        return null;
    }

    // Чем выше полнота и частота варианта ФИО, тем выше он в сортировке.
    uasort($variants, static function (array $a, array $b): int {
        if ($a['rank'] !== $b['rank']) {
            return $b['rank'] <=> $a['rank'];
        }
        if ($a['count'] !== $b['count']) {
            return $b['count'] <=> $a['count'];
        }
        return $a['first_seen'] <=> $b['first_seen'];
    });

    return reset($variants) ?: null;
}

/**
 * Возвращает ранг полноты ФИО:
 * 3 = фамилия + имя + отчество
 * 2 = фамилия + имя
 * 1 = только имя
 * 0 = валидного ФИО нет
 */
function getFioRank(string $lastName, string $firstName, string $middleName): int
{
    if ($firstName !== '' && $lastName !== '' && $middleName !== '') {
        return 3;
    }
    if ($firstName !== '' && $lastName !== '') {
        return 2;
    }
    if ($firstName !== '') {
        return 1;
    }
    return 0;
}

/**
 * Пытается разобрать "отображаемое имя" из ЛК на части ФИО.
 *
 * По ТЗ:
 * - 1 слово -> имя
 * - 2 слово -> фамилия
 * - 3 слово -> отчество
 *
 * Возвращает массив в порядке: [фамилия, имя, отчество].
 */
function splitDisplayName(string $displayName): array
{
    $displayName = preg_replace('/\s+/u', ' ', trim($displayName));
    if ($displayName === '') {
        return ['', '', ''];
    }

    $parts = preg_split('/\s+/u', $displayName) ?: [];
    $parts = array_values(array_filter(array_map('sanitizeAvelanaFirstName', $parts), static fn($v) => $v !== ''));

    if (empty($parts)) {
        return ['', '', ''];
    }

    // По ТЗ: 1 слово = Имя, 2 слово = Фамилия, 3 слово = Отчество.
    $firstName = $parts[0] ?? '';
    $lastName = sanitizeOptionalPersonName($parts[1] ?? '');
    $middleName = sanitizeOptionalPersonName($parts[2] ?? '');

    return [$lastName, $firstName, $middleName];
}

/**
 * Чистит имя из Avelana и проверяет, что в нём остались только буквенные значения.
 *
 * Имя отбрасывается, если после чистки оно пустое или содержит недопустимые символы.
 */
function sanitizeAvelanaFirstName(string $value): string
{
    if ($value === '') {
        return '';
    }

    $value = preg_replace('/[^\p{L}\s-]+/u', '', $value);
    $value = preg_replace('/\s+/u', ' ', trim((string)$value));

    if ($value === '' || !preg_match('/\p{L}/u', $value)) {
        return '';
    }

    if (!preg_match('/^[\p{L}\s-]+$/u', $value)) {
        return '';
    }

    return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
}

/**
 * Валидирует необязательные части ФИО: фамилию и отчество.
 *
 * Если в поле есть цифры, скобки или другие недопустимые символы, оно считается пустым.
 */
function sanitizeOptionalPersonName(string $value): string
{
    if ($value === '') {
        return '';
    }

    if (!preg_match('/^[\p{L}\s-]+$/u', $value)) {
        return '';
    }

    return mb_convert_case(trim($value), MB_CASE_TITLE, 'UTF-8');
}

/**
 * Приводит телефон к виду 7XXXXXXXXXX.
 *
 * Нормализация:
 * - убираются все нецифровые символы;
 * - допускаются только 11 цифр;
 * - номер, начинающийся на 8, переводится в 7.
 */
function importNormalizePhone(string $value): ?string
{
    if ($value === '') {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $value);
    if ($digits === null || strlen($digits) !== 11) {
        return null;
    }

    if ($digits[0] === '8') {
        $digits = '7' . substr($digits, 1);
    }

    if ($digits[0] !== '7') {
        return null;
    }

    return $digits;
}

/**
 * Приводит email к lowercase и валидирует его через FILTER_VALIDATE_EMAIL.
 */
function importNormalizeEmail(string $value): ?string
{
    if ($value === '') {
        return null;
    }

    $value = mb_strtolower(trim($value), 'UTF-8');
    return filter_var($value, FILTER_VALIDATE_EMAIL) ? $value : null;
}

/**
 * Извлекает числовой ID соцсети из строки.
 *
 * Если в строке есть буквы, значение отбрасывается — это соответствует ТЗ
 * для Telegram и VK.
 */
function extractNumericSocialId(string $value): ?string
{
    if ($value === '') {
        return null;
    }

    if (preg_match('/[\p{L}]/u', $value)) {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $value);
    return $digits !== '' ? $digits : null;
}

/**
 * Приводит IM-мультиполе Bitrix к единому внутреннему ключу.
 *
 * Поддерживаются форматы:
 * - штатный Bitrix: VALUE_TYPE = TELEGRAM/VK, VALUE = чистый ID;
 * - текущая схема для WhatsApp.MfHub: VALUE_TYPE = OTHER, VALUE = номер телефона;
 * - legacy-схема старых версий скрипта: VALUE_TYPE = OTHER, VALUE = telegram:123 / vk:456.
 *
 * Внутренние ключи всегда унифицированы к виду telegram:123, vk:456 или other:79001234567.
 */
function importNormalizeStoredSocialValue(string $valueType, string $value): ?string
{
    $valueType = mb_strtoupper(trim($valueType), 'UTF-8');
    $value = trim($value);

    if ($value === '') {
        return null;
    }

    if ($valueType === IM_VALUE_TYPE_TELEGRAM || $valueType === IM_VALUE_TYPE_VK) {
        $digits = preg_replace('/\D+/', '', $value);
        if ($digits === null || $digits === '') {
            return null;
        }

        $socialType = $valueType === IM_VALUE_TYPE_TELEGRAM ? SOCIAL_TELEGRAM : SOCIAL_VK;
        return $socialType . ':' . $digits;
    }

    $valueLower = mb_strtolower($value, 'UTF-8');
    if (preg_match('/^(telegram|vk):(\d+)$/', $valueLower, $m)) {
        return $m[1] . ':' . $m[2];
    }

    if ($valueType === IM_VALUE_TYPE_OTHER) {
        $phone = importNormalizePhone($value);
        if ($phone !== null) {
            return SOCIAL_OTHER . ':' . $phone;
        }
    }

    return null;
}

/**
 * Преобразует внутренний socialKey в структуру мультиполя Bitrix IM.
 *
 * Поддерживаемые варианты:
 * - telegram:123 -> IM / TELEGRAM, VALUE=123
 * - vk:456 -> IM / VK, VALUE=456
 * - other:79001234567 -> IM / OTHER, VALUE=79001234567
 */
function importResolveSocialFieldData(string $socialKey): ?array
{
    $socialKey = mb_strtolower(trim($socialKey), 'UTF-8');
    if ($socialKey === '') {
        return null;
    }

    if (!preg_match('/^(telegram|vk|other):(\d+)$/', $socialKey, $m)) {
        return null;
    }

    $socialType = $m[1];
    $socialId = $m[2];

    if ($socialType === SOCIAL_TELEGRAM) {
        return [
            'value_type' => IM_VALUE_TYPE_TELEGRAM,
            'value' => $socialId,
        ];
    }

    if ($socialType === SOCIAL_VK) {
        return [
            'value_type' => IM_VALUE_TYPE_VK,
            'value' => $socialId,
        ];
    }

    return [
        'value_type' => IM_VALUE_TYPE_OTHER,
        'value' => $socialId,
    ];
}

/**
 * Валидирует и нормализует ЕЛС.
 *
 * Ожидается ровно 10 цифр и обязательный префикс 74.
 */
function importNormalizeEls(string $value): ?string
{
    if ($value === '') {
        return null;
    }

    $digits = preg_replace('/\D+/', '', $value);
    if ($digits === null || strlen($digits) !== 10) {
        return null;
    }

    return str_starts_with($digits, '74') ? $digits : null;
}

/**
 * Универсальная нормализация ячейки CSV.
 *
 * Делает trim, убирает BOM и переводит строковые литералы NULL/(null) в пустое значение.
 */
function importNormalizeCell(string $value): string
{
    $value = trim($value);
    if (in_array($value, NULL_LITERALS, true)) {
        return '';
    }
    return preg_replace('/^\xEF\xBB\xBF/u', '', $value) ?? $value;
}

/**
 * Итерирует CSV как ассоциативный набор строк.
 *
 * Сначала читается и валидируется заголовок, затем каждая строка приводится
 * к массиву вида [columnName => value].
 */
function iterateCsvAssoc(string $filePath, array $expectedHeader): iterable
{
    $delimiter = detectCsvDelimiter($filePath);

    $file = new SplFileObject($filePath, 'r');
    $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
    $file->setCsvControl($delimiter);

    $header = null;
    foreach ($file as $row) {
        if ($row === [null] || $row === false) {
            continue;
        }

        if ($header === null) {
            $header = array_map(static fn($v) => importNormalizeCell((string)$v), $row);
            validateHeader($header, $expectedHeader, $filePath);
            continue;
        }

        $row = array_pad($row, count($header), '');
        $assoc = [];
        foreach ($header as $idx => $column) {
            $assoc[$column] = importNormalizeCell((string)($row[$idx] ?? ''));
        }

        yield $assoc;
    }
}

/**
 * Определяет разделитель CSV по первой строке файла.
 *
 * Сейчас этого достаточно для наших файлов:
 * - Avelana приходит с разделителем `;`
 * - ЛК 2.0 приходит с разделителем `,`
 */
function detectCsvDelimiter(string $filePath): string
{
    $firstLine = '';
    $handle = fopen($filePath, 'rb');
    if ($handle !== false) {
        $firstLine = (string)fgets($handle);
        fclose($handle);
    }

    $semicolonCount = substr_count($firstLine, ';');
    $commaCount = substr_count($firstLine, ',');

    return $semicolonCount > $commaCount ? ';' : ',';
}

/**
 * Проверяет, что в CSV присутствуют все обязательные столбцы.
 *
 * Порядок столбцов не важен. Дополнительные столбцы допустимы и просто игнорируются.
 */
function validateHeader(array $header, array $expectedHeader, string $filePath): void
{
    $missingColumns = array_values(array_diff($expectedHeader, $header));
    if (!empty($missingColumns)) {
        throw new RuntimeException(
            'Неожиданный заголовок CSV в файле ' . $filePath . PHP_EOL
            . 'Не найдены обязательные столбцы: ' . implode(', ', $missingColumns) . PHP_EOL
            . 'Получено: ' . implode(', ', $header)
        );
    }
}

/**
 * Регистрирует warning: увеличивает счётчик и пишет сообщение в лог.
 */
function importWarn(array &$stats, string $message): void
{
    $stats['warnings']++;
    Logger::warning($message);
}

/**
 * Регистрирует ошибку: увеличивает счётчик и пишет сообщение в лог.
 */
function importError(array &$stats, string $message): void
{
    $stats['errors']++;
    Logger::error($message);
}

/**
 * Генерирует технический ID для dry-run режима.
 *
 * Нужен, чтобы в сухом прогоне можно было вести локальный индекс почти так же,
 * как если бы контакты реально создавались в CRM.
 */
function generateDryRunId(): int
{
    static $id = 900000000;
    $id++;
    return $id;
}

/**
 * Примитивный файловый логгер без внешних зависимостей.
 *
 * Для импортного CLI-скрипта этого достаточно: все сообщения одновременно
 * пишутся и в log-файл, и в stdout.
 */
final class Logger
{
    private static string $file = '';

    /**
     * Инициализирует лог-файл и при необходимости создаёт директорию.
     */
    public static function init(string $filePath): void
    {
        self::$file = $filePath;
        $dir = dirname($filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(self::$file, '');
    }

    /**
     * Пишет информационное сообщение.
     */
    public static function info(string $message): void
    {
        self::write('INFO', $message);
    }

    /**
     * Пишет предупреждение.
     */
    public static function warning(string $message): void
    {
        self::write('WARNING', $message);
    }

    /**
     * Пишет сообщение об ошибке.
     */
    public static function error(string $message): void
    {
        self::write('ERROR', $message);
    }

    /**
     * Формирует итоговую строку лога и пишет её в файл и в консоль.
     */
    private static function write(string $level, string $message): void
    {
        $line = sprintf("[%s] [%s] %s%s", date('Y-m-d H:i:s'), $level, $message, PHP_EOL);
        file_put_contents(self::$file, $line, FILE_APPEND);
        echo $line;
    }
}