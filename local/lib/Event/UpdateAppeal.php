<?php

namespace Lib\Event;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Pull\Event as PullEvent;

class UpdateAppeal
{
    protected static string $textOne = 'Внимание! Необходимо заполнить одно из полей:<br>
Если нужно при сохранении обращения сразу закрыть на Фронте, то заполните поле «Ответ оператора».<br>
Если нужно направить задачу в Бэкофис, то заполните поле «Описание задачи для БэкОфиса».';
    protected static string $textTwo = 'Внимание! Необходимо заполнить одно из полей:<br>
Если нужно при сохранении обращения сразу закрыть на Фронте, то оставьте заполненное поле «Ответ оператора».<br>
Если нужно направить задачу в Бэкофис, то оставьте заполненное поле «Описание задачи для БэкОфиса».';
    protected static string $textThree = "Если выбрали 'Замена/Поверка/Установка' в поле «Тема обращения**», заполните поле «Место расположение ПУ».";
    protected static string $textFour = "Внимание! Необходимо заполнить поле «Место расположение ПУ» (выбрано 'Замена/Поверка/Установка' в поле «Тема обращения**»).";
    private static string $textMeterVerificationCount = 'Для данной темы необходимо заполнить «Количество ПУ для поверки».';
    protected static string $taskAdd = 'Внимание! Выбрана тема устной консультации (без создания задачи). Необходимо заполнить только поле «Ответ оператора»';
    protected static string $nameTheme = 'Временная тема. НЕ ИСПОЛЬЗОВАТЬ';
    protected static string $noTaskText = 'Задача не ставится';

    /** @var int ID темы обращения "Поверка ХВС / ГВС" */
    private const VERIFICATION_CWS_HWS_THEME_ID = 3520776;

    public static function ChelBitOnBeforeCrmDealAddHandler(&$arFields)
    {
        if ($arFields['SOURCE_ID'] == 'CALL' && !empty($arFields['LEAD_ID'])) { //условие для корректной конвертации лида в обращение при входящем звонке
            return true;
        }

        // Новая проверка для темы "Бытовое начисление, в т.ч. Перерасчеты"
        if ($arFields['CATEGORY_ID'] == 0 && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == 3128947) {
            if (!empty($arFields['UF_CRM_1613758972533'])) {
                $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
                $arFields['RESULT_MESSAGE'] = '!Тема только для направления Обращения в БэкОфис! Для консультации по начислению использовать тему: Консультация по начислениям (сверка, расчеты)';

                try {
                    Loader::includeModule('pull');
                } catch (LoaderException) {
                    return false;
                }

                PullEvent::add($userID, [
                    'module_id' => 'crm',
                    'command' => 'closeDealStageWonNo',
                    'params' => [
                        'text' => $arFields['RESULT_MESSAGE'],
                        'one' => false,
                        'two' => false,
                        'meter_verification_count' => false,
                        'task' => true
                    ],
                ]);

                global $APPLICATION;
                $APPLICATION->ThrowException($arFields['RESULT_MESSAGE']);
                return false;
            }
        }
        if ($arFields['CATEGORY_ID'] == 0 && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == 4329935) {
            if (!empty($arFields['UF_CRM_1615535331993'])) {
                $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
                $arFields['RESULT_MESSAGE'] = 'Внимание! Выбрана тема устной консультации (без создания задачи). Необходимо заполнить только поле «Ответ оператора»';

                try {
                    Loader::includeModule('pull');
                } catch (LoaderException) {
                    return false;
                }

                PullEvent::add($userID, [
                    'module_id' => 'crm',
                    'command' => 'closeDealStageWonNo',
                    'params' => [
                        'text' => $arFields['RESULT_MESSAGE'],
                        'one' => false,
                        'two' => false,
                        'meter_verification_count' => false,
                        'task' => true
                    ],
                ]);

                global $APPLICATION;
                $APPLICATION->ThrowException($arFields['RESULT_MESSAGE']);
                return false;
            }
        }

        if ($arFields['CATEGORY_ID'] == 0 &&
            ((!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993']) ||
                ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                (
                    (!$arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                    ($arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'])
                ) ||
                (!$arFields['UF_CRM_1613758972533']))
        ) {
            $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
            if (!in_array(55, \CUser::GetUserGroup($userID)) && $userID !== 3259) {
                Loader::includeModule('iblock');
                $name = \Bitrix\Iblock\ElementTable::getList([
                    'select' => ['NAME'],
                    'filter' => ['ID' => $arFields['UF_CRM_THEME_OBRASHCHENIYA']],
                    'limit' => 1,
                ])->fetch();

                $themeObrashcheniyaArray = [
                    '3471162', // Замена
                    '3471168', // Поверка
                    '3471163' // Установка
                ];

                if ($name['NAME'] !== self::$nameTheme) {
                    Loader::includeModule('crm');
                    $checkAddTask = self::checkCreateTask($arFields);

                    if (
                        (!$checkAddTask && !$arFields['UF_CRM_1613758972533']) ||
                        (
                            $checkAddTask &&
                            (
                                (!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993']) ||
                                (
                                    (
                                        (!$arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                                        ($arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'])
                                    ) &&
                                    (in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && !$arFields['UF_CRM_1742195394'])
                                ) ||
                                (
                                    ((!empty($arFields['UF_CRM_1613758972533']) && empty($arFields['UF_CRM_1615535331993'])) || (empty($arFields['UF_CRM_1613758972533']) && !empty($arFields['UF_CRM_1615535331993']))) // Если одно из полей заполнено: "Ответ оператора" или "Описание задачи для БэкОфиса"
                                    && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == self::VERIFICATION_CWS_HWS_THEME_ID // И тема обращения "Поверка ХВС / ГВС"
                                    && empty($arFields['UF_NUMBER_OF_METERING_DEVICES']) // И пустое поле "Количество ПУ для поверки"
                                ) ||
                                ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993'])
                            )
                        )
                    ) {
                        \Bitrix\Main\UI\Extension::load("ui.alerts");

                        if (!$checkAddTask) {
                            $arFields['RESULT_MESSAGE'] = self::$taskAdd;
                        } else {
                            if (
                                !empty($arFields['UF_CRM_1613758972533']) && !empty($arFields['UF_CRM_1615535331993']) // Если оба поля заполнены: "Ответ оператора" и "Описание задачи для БэкОфиса"
                                && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == self::VERIFICATION_CWS_HWS_THEME_ID // И тема обращения "Поверка ХВС / ГВС"
                                && empty($arFields['UF_NUMBER_OF_METERING_DEVICES']) // И пустое поле "Количество ПУ для поверки"
                            ) {
                                $arFields['RESULT_MESSAGE'] = self::$textTwo . ' <br> ' . self::$textMeterVerificationCount;
                            } elseif (
                                empty($arFields['UF_CRM_1613758972533']) && empty($arFields['UF_CRM_1615535331993']) // Если пустые оба поля: "Ответ оператора" и "Описание задачи для БэкОфиса"
                                && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == self::VERIFICATION_CWS_HWS_THEME_ID // И тема обращения "Поверка ХВС / ГВС"
                                && empty($arFields['UF_NUMBER_OF_METERING_DEVICES']) // И пустое поле "Количество ПУ для поверки"
                            ) {
                                $arFields['RESULT_MESSAGE'] = self::$textOne . ' <br> ' . self::$textMeterVerificationCount;
                            } elseif (
                                ((!empty($arFields['UF_CRM_1613758972533']) && empty($arFields['UF_CRM_1615535331993'])) || (empty($arFields['UF_CRM_1613758972533']) && !empty($arFields['UF_CRM_1615535331993']))) // Если одно из полей заполнено: "Ответ оператора" или "Описание задачи для БэкОфиса"
                                && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == self::VERIFICATION_CWS_HWS_THEME_ID // И тема обращения "Поверка ХВС / ГВС"
                                && empty($arFields['UF_NUMBER_OF_METERING_DEVICES']) // И пустое поле "Количество ПУ для поверки"
                            ) {
                                $arFields['RESULT_MESSAGE'] = self::$textMeterVerificationCount;
                            } elseif ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993'] && (!in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) || in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && $arFields['UF_CRM_1742195394'])) {
                                $arFields['RESULT_MESSAGE'] = self::$textTwo;
                            } else if ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993'] && in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && !$arFields['UF_CRM_1742195394']) {
                                $arFields['RESULT_MESSAGE'] = self::$textTwo . ' <br> ' . self::$textThree;
                            } else if (!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'] && (!in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) || in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && $arFields['UF_CRM_1742195394'])) {
                                $arFields['RESULT_MESSAGE'] = self::$textOne;
                            } else if (!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'] && in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && !$arFields['UF_CRM_1742195394']) {
                                $arFields['RESULT_MESSAGE'] = self::$textOne . ' <br> ' . self::$textThree;
                            } else if (((!$arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) || ($arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'])) && (in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && !$arFields['UF_CRM_1742195394'])) {
                                $arFields['RESULT_MESSAGE'] = self::$textFour;
                            }
                        }

                        try {
                            Loader::includeModule('pull');
                        } catch (LoaderException) {
                            return false;
                        }

                        PullEvent::add($userID, [
                            'module_id' => 'crm',
                            'command' => 'closeDealStageWonNo',
                            'params' => [
                                'text' => $arFields['RESULT_MESSAGE'],
                                'one' => (!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993']),
                                'two' => ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']),
                                'meter_verification_count' => !empty($arFields['UF_NUMBER_OF_METERING_DEVICES']),
                                'task' => !$checkAddTask
                            ],
                        ]);
                        global $APPLICATION;
                        $APPLICATION->ThrowException($arFields['RESULT_MESSAGE']);
                        return false;
                    }
                }
            }
        }
        return true;
    }

    private static function checkCreateTask(array $fields): bool
    {
        if ($fields['COMPANY_ID'] > 0) {
            $codeUslugiId = \CCrmCompany::GetListEx([], ['ID' => $fields['COMPANY_ID']], false, false, ['UF_CRM_1614705167584'])->Fetch();
            $codeUslugiValue = \CUserFieldEnum::GetList([], ['ID' => $codeUslugiId['UF_CRM_1614705167584']])->fetch();

            $themes = \Bitrix\Iblock\Elements\ElementRoutesThemesTable::getList([
                'select' => [
                    'KOD_USLUGI_' => 'KOD_USLUGI.ITEM',
                    'GRUPPA_TEM_' => 'GRUPPA_TEM',
                    'TEMA_OBRASHCHENIYA_' => 'TEMA_OBRASHCHENIYA',
                    'METOD_RASPREDELENIYA_ZADACH_' => 'METOD_RASPREDELENIYA_ZADACH.ITEM'
                ],
                'filter' => [
                    'GRUPPA_TEM_VALUE' => $fields['UF_CRM_GROUP_THEME'],
                    'TEMA_OBRASHCHENIYA_VALUE' => $fields['UF_CRM_THEME_OBRASHCHENIYA']
                ]
            ])->fetchAll();

            foreach ($themes as $item) {
                if ($item['KOD_USLUGI_VALUE'] == $codeUslugiValue['VALUE'] && $item['METOD_RASPREDELENIYA_ZADACH_VALUE'] == self::$noTaskText)
                    return false;
            }
        }

        return true;
    }

    public static function ChelBitOnAfterCrmDealAddHandler(&$arFields): void
    {
        if ($arFields['SOURCE_ID'] == 'CALL' && !empty($arFields['LEAD_ID'])) {

            if ($arFields['CATEGORY_ID'] == 0 &&
                ((!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993']) ||
                    ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                    (
                        (!$arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                        ($arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'])
                    ) ||
                    (!$arFields['UF_CRM_1613758972533']))
            ) {
                $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
                if (!in_array(55, \CUser::GetUserGroup($userID)) && $userID !== 3259) {
                    Loader::includeModule('iblock');
                    $name = \Bitrix\Iblock\ElementTable::getList([
                        'select' => ['NAME'],
                        'filter' => ['ID' => $arFields['UF_CRM_THEME_OBRASHCHENIYA']],
                        'limit' => 1,
                    ])->fetch();

                    $themeObrashcheniyaArray = [
                        '3471162', // Замена
                        '3471168', // Поверка
                        '3471163' // Установка
                    ];

                    if ($name['NAME'] !== self::$nameTheme) {
                        Loader::includeModule('crm');
                        $checkAddTask = self::checkCreateTask($arFields);

                        if (
                            (!$checkAddTask && !$arFields['UF_CRM_1613758972533']) ||
                            (
                                $checkAddTask &&
                                (
                                    (
                                        (!$arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993']) ||
                                        (
                                            (
                                                (!$arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993']) ||
                                                ($arFields['UF_CRM_1613758972533'] && !$arFields['UF_CRM_1615535331993'])
                                            ) &&
                                            (in_array($arFields['UF_CRM_THEME_OBRASHCHENIYA'], $themeObrashcheniyaArray) && !$arFields['UF_CRM_1742195394'])
                                        ) ||
                                        (
                                            ((!empty($arFields['UF_CRM_1613758972533']) && empty($arFields['UF_CRM_1615535331993'])) || (empty($arFields['UF_CRM_1613758972533']) && !empty($arFields['UF_CRM_1615535331993']))) // Если одно из полей заполнено: "Ответ оператора" или "Описание задачи для БэкОфиса"
                                            && $arFields['UF_CRM_THEME_OBRASHCHENIYA'] == self::VERIFICATION_CWS_HWS_THEME_ID // И тема обращения "Поверка ХВС / ГВС"
                                            && empty($arFields['UF_NUMBER_OF_METERING_DEVICES']) // И пустое поле "Количество ПУ для поверки"
                                        ) ||
                                        ($arFields['UF_CRM_1613758972533'] && $arFields['UF_CRM_1615535331993'])
                                    )
                                )
                            )
                        ) {
                            if (!empty($arFields['ID'])) {
                                $deal = new \CCrmDeal(false);
                                $deal->Delete($arFields['ID']);
                            }
                            if ($arFields['LEAD_ID'] > 0) {
                                $lead = new \CCrmLead(false);
                                $lead->Delete($arFields['LEAD_ID']);
                            }
                        }
                    }
                }
            }
        }
    }
}
