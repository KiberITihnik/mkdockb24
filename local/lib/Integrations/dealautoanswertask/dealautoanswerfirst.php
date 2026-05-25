<?php

namespace Local\Integrations\DealAutoAnswerTask;

use Bitrix\Crm\DealTable;
use Bitrix\Main;
use Bitrix\Crm\Service;
use Local\Integrations\Tools;

class DealAutoAnswerFirst extends DealAutoAnswerBase
{
    const BITRIX_TEMPLATE_AUTO_ANSWER = 'TASK_ADD_AUTO_ANSWER_1';

    /*const MS_AUTO_ANSWER = 'Спасибо за обращение!
Ваше обращение зарегистрировано под №#NUMBER#
Срок рассмотрения #DEADLINE#';*/
    /// Исправлено в связи с необходимостью сократить количество символов при отправке смс
    /// ЭСIT-160984 от 25.09.2025 15:21:33 ЗНИ - 3260498
    const MS_AUTO_ANSWER = 'Благодарим за обращение №#NUMBER# Срок #DEADLINE# uralsbyt.ru/status';
    const MS_COMMENT_OK = 'Клиенту [B]отправлено[/B] сообщение с информацией о задаче следующего содержания: «'. self::MS_AUTO_ANSWER.'»';

    const NUMBER_MAILING = 1;

    protected static function getDealsByAutoAnswerConditions()
    {
        $dealsWithDeadline = self::getDealsWithTaskDeadline();

        if (empty($dealsWithDeadline)) {
            return [];
        }

        $filter = self::getFilterFromLists(self::NUMBER_MAILING);

        foreach (self::getDefaultFilter() as $key => $value) {
            if (is_int($key)) {
                $filter[] = $value;
            } else {
                $filter[$key] = $value;
            }
        }

        $filter['ID'] = array_keys($dealsWithDeadline);

        $result = DealTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
        ])->fetchAll();

        foreach ($result as &$item) {
            $item['DEADLINE'] = !empty($dealsWithDeadline[$item['ID']]['DEADLINE']) ? $dealsWithDeadline[$item['ID']]['DEADLINE']->format('d.m.Y') : null;
        }

        return $result ?? [];
    }
}

