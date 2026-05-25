<?php

namespace Local\Integrations\DealAutoAnswerTask;

use Bitrix\Crm\DealTable;
use Bitrix\Main\Type\Date;
use Local\Integrations\Tools;

class DealAutoAnswerSecond extends DealAutoAnswerBase
{
    const BITRIX_TEMPLATE_AUTO_ANSWER = 'TASK_ADD_AUTO_ANSWER_2';

    /// Исправлено в связи с необходимостью сократить количество символов при отправке смс
    /// ЭСIT-160984 от 25.09.2025 15:21:33 ЗНИ - 3260498
    const MS_AUTO_ANSWER = 'Благодарим за обращение №#NUMBER# uralsbyt.ru/status';

    const MS_COMMENT_OK = 'Клиенту [B]отправлено[/B] сообщение с информацией о задаче следующего содержания: «'. self::MS_AUTO_ANSWER.'»';

    const NUMBER_MAILING = 2;

    protected static function getDealsByAutoAnswerConditions()
    {
        $filter = self::getFilterFromLists(self::NUMBER_MAILING);

        foreach (self::getDefaultFilter() as $key => $value) {
            if (is_int($key)) {
                $filter[] = $value;
            } else {
                $filter[$key] = $value;
            }
        }

        $result = DealTable::getList([
            'filter' => $filter,
            'select' => ['ID'],
        ])->fetchAll();

        return $result ?? [];
    }
}