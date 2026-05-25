<?php

namespace Local\Services\Unisender;

use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Main\Loader;
use CCrmOwnerType;
use Exception;

class TimelineRecord
{
    const FIELD_ELS = 'UF_CRM_1624979509';
    const FIELD_PODPISKA = 'UF_IS_RECIEVING_MAILING';
    const SUCCESS_FEEDBACK = [
        "accepted" => "сообщение принято, но пока не отправлено",
        "sent" => "сообщение отправлено, но пока не доставлено",
        "delivered" => "сообщение доставлено",
        "opened" => "сообщение доставлено и зарегистрировано его прочтение",
        "clicked" => "сообщение доставлено, прочитано, был зарегистрирован переход по одной из ссылок в письме",
        "unsubscribed" => "сообщение было доставлено получателю и прочитано им, но пользователь отписался по ссылке в письме",
        "subscribed" => "сообщение было доставлено получателю и прочитано им, но пользователь отписался, а потом снова подписался по ссылке в письме",
        "soft_bounced" => "временная недоставка сообщения. Unisender Go продолжает попытки доставки в течение 2 суток",
        "hard_bounced" => "доставка не удалась, попыток доставки больше не будет. Статус окончательный",
        "spam" => "сообщение доставлено, но отмечено как “спам” получателем. Статус окончательный",
    ];
    const FAIL_FEEDBACK = [
        "err_user_unknown" => "адрес не существует (и неизвестно, существовал ли когда-либо)",
        "err_user_inactive" => "адрес не используется",
        "err_will_retry" => "письмо было временно отклонено и позднее будет осуществлена повторная попытка доставки",
        "err_mailbox_discarded" => "адрес удален (т.е. когда-то существовал, но теперь его нет)",
        "err_mailbox_full" => "почтовый ящик переполнен",
        "err_spam_rejected" => "письмо отвергнуто как спам",
        "err_blacklisted" => "письмо было отклонено по причине наличия IP-адреса или домена отправителя в каком-то из чёрных списков",
        "err_too_large" => "по мнению сервера получателя, письмо превышает допустимый размер",
        "err_unsubscribed" => "адресат ранее отписался от ваших рассылок",
        "err_unreachable" => "адрес помечен как постоянно недоступный по причине многократных ошибок доставки на этот адрес",
        "err_skip_letter" => "отправка отменена, так как email адрес временно недоступен",
        "err_domain_inactive" => "домен не принимает почту или не существует",
        "err_destination_misconfigured" => "домен не принимает почту из-за неверной настройки на стороне получателя, причем ответ сервера содержит информацию об устранимой причине (например, используется неработающий блеклист и т. п.)",
        "err_delivery_failed" => "доставка не удалась по иным причинам",
        "err_spam_skipped" => "отправка отменена из-за блокировки рассылки как спама",
        "err_lost" => "письмо не было отправлено из-за несогласованности его частей, или было утеряно из-за сбоя на нашей стороне. Отправитель должен переотправить письмо самостоятельно, т.к. оригинал не сохранился",
    ];

    public function processCompany(array $data): void
    {
        Loader::includeModule('crm');

        $els = $data['ELS_NKR'];
        $email = $data['EMAIL'];
        $feedback = $data['FEEDBACK_ROW'];
        $date = $data['SENT_DATE'];

        try {
            $dbResult = CompanyTable::getList([
                'select' => ['ID', 'TITLE', self::FIELD_ELS, self::FIELD_PODPISKA],
                'filter' => [
                    self::FIELD_ELS => $els,
                    self::FIELD_PODPISKA => 1
                ],
            ]);

            if (isset(self::SUCCESS_FEEDBACK[$feedback])) {
                $statusText = "Отправлена — " . self::SUCCESS_FEEDBACK[$feedback];
            } elseif (isset(self::FAIL_FEEDBACK[$feedback])) {
                $statusText = "Не отправлена — " . self::FAIL_FEEDBACK[$feedback];
            } else {
                $statusText = "Статус неизвестен";
            }

            $fullText = "Статус рассылки: $statusText. Почта получателя: $email. Дата отправки: $date";

            while ($company = $dbResult->fetch()) {
                CommentEntry::create([
                    'TEXT' => $fullText,
                    'SETTINGS' => [],
                    'AUTHOR_ID' => 1,
                    'BINDINGS' => [['ENTITY_TYPE_ID' => CCrmOwnerType::Company, 'ENTITY_ID' => $company['ID']]],
                ]);
            }

        } catch (Exception $e) {
            // можно добавить логирование $e->getMessage()
        }
    }
}