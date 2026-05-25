<?php

namespace Local\Features\WorkDaysCalc;

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use CCalendar;

class WorkDaysCalc
{
    private static ?array $yearWorkdays = null;
    private static ?array $yearHolidays = null;
    private static ?array $weekHolidays = null;

    /**
     * @throws LoaderException
     */
    public static function addWorkDay($date, $days)
    {
        if (!Loader::includeModule('calendar')) return $date;

        $delta = 86400;
        if ($days < 0)
            $delta *= -1;

        $days = abs($days);
        $iterations = 0;

        while ($days > 0 && $iterations < 1000)
        {
            ++$iterations;
            $date += $delta;

            if (self::isHoliday($date))
                continue;
            --$days;
        }

        return $date;
    }

    private static function isHoliday($date): bool
    {
        [$yearWorkdays] = self::getCalendarWorkdays();
        [$weekHolidays, $yearHolidays] = self::getCalendarHolidays();

        $dayOfYear = date('j.n', $date);
        if (in_array($dayOfYear, $yearWorkdays, true))
        {
            return false;
        }

        $dayOfWeek = date('w', $date);
        if (in_array($dayOfWeek, $weekHolidays))
        {
            return true;
        }

        $dayOfYear = date('j.n', $date);
        if (in_array($dayOfYear, $yearHolidays, true))
        {
            return true;
        }

        return false;
    }

    private static function getCalendarWorkdays(): array
    {
        if (static::$yearWorkdays === null)
        {
            $yearWorkdays = [];

            $calendarSettings = CCalendar::GetSettings();
            $calendarYearWorkdays = $calendarSettings['year_workdays'] ?? '';

            foreach (explode(',', $calendarYearWorkdays) as $yearWorkday)
            {
                $date = explode('.', trim($yearWorkday));
                if (count($date) === 2 && $date[0] && $date[1])
                {
                    $yearWorkdays[] = (int)$date[0] . '.' . (int)$date[1];
                }
            }

            static::$yearWorkdays = $yearWorkdays;
        }

        return [static::$yearWorkdays];
    }

    private static function getCalendarHolidays(): array
    {
        if (static::$yearHolidays === null)
        {
            $calendarSettings = CCalendar::GetSettings();
            $weekHolidays = [0, 6];
            $yearHolidays = [];

            if (isset($calendarSettings['week_holidays']))
            {
                $weekDays = ['SU' => 0, 'MO' => 1, 'TU' => 2, 'WE' => 3, 'TH' => 4, 'FR' => 5, 'SA' => 6];
                $weekHolidays = [];
                foreach ($calendarSettings['week_holidays'] as $day)
                    $weekHolidays[] = $weekDays[$day];
            }

            if (isset($calendarSettings['year_holidays']))
            {
                foreach (explode(',', $calendarSettings['year_holidays']) as $yearHoliday)
                {
                    $date = explode('.', trim($yearHoliday));
                    if (count($date) == 2 && $date[0] && $date[1])
                        $yearHolidays[] = (int)$date[0] . '.' . (int)$date[1];
                }
            }
            static::$weekHolidays = $weekHolidays;
            static::$yearHolidays = $yearHolidays;
        }

        return [static::$weekHolidays, static::$yearHolidays];
    }
}