<?php

namespace App\Planner;

use InvalidArgumentException;

/**
 * Rechnen mit Kalendertagen als «JJJJ-MM-TT» ohne Uhrzeit und Zeitzone: ein Tag bleibt ein Tag, auch bei der
 * Umstellung auf die Sommerzeit (PLN-NF-02). Reine Funktionen.
 */
final class Dates
{
    /** Tage seit 1970-01-01. */
    public static function number(string $date): int
    {
        return intdiv((int) gmmktime(0, 0, 0, (int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)), 86400);
    }

    public static function fromNumber(int $day): string
    {
        return gmdate('Y-m-d', $day * 86400);
    }

    public static function make(int $year, int $month, int $day): string
    {
        return sprintf('%04d-%02d-%02d', $year, $month, min($day, self::daysInMonth($year, $month)));
    }

    public static function isValid(string $date): bool
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m) === 1 && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    public static function year(string $date): int
    {
        return (int) substr($date, 0, 4);
    }

    public static function month(string $date): int
    {
        return (int) substr($date, 5, 2);
    }

    public static function daysInMonth(int $year, int $month): int
    {
        return (int) gmdate('t', (int) gmmktime(0, 0, 0, $month, 1, $year));
    }

    public static function addDays(string $date, int $days): string
    {
        return $days === 0 ? $date : self::fromNumber(self::number($date) + $days);
    }

    /** Monate addieren; gibt es den Tag im Zielmonat nicht, gilt dessen letzter Tag (31.01. + 1 Monat = 28.02.). */
    public static function addMonths(string $date, int $months): string
    {
        $index = self::year($date) * 12 + self::month($date) - 1 + $months;

        return self::make(intdiv($index, 12), $index % 12 + 1, (int) substr($date, 8, 2));
    }

    public static function shift(string $date, int $offset, string $unit): string
    {
        return match ($unit) {
            'days' => self::addDays($date, $offset),
            'weeks' => self::addDays($date, $offset * 7),
            'months' => self::addMonths($date, $offset),
            default => throw new InvalidArgumentException("Unbekannte Einheit «{$unit}»."),
        };
    }

    /** 1 = Montag … 7 = Sonntag */
    public static function weekday(string $date): int
    {
        return self::weekdayOf(self::number($date));
    }

    public static function weekdayOf(int $day): int
    {
        return (($day + 3) % 7 + 7) % 7 + 1;
    }

    /** Montag der Kalenderwoche nach ISO 8601. */
    public static function mondayOfWeek(int $year, int $week): string
    {
        $fourth = self::number("{$year}-01-04");

        return self::fromNumber($fourth - self::weekdayOf($fourth) + 1 + ($week - 1) * 7);
    }

    public static function week(string $date): int
    {
        return (int) gmdate('W', self::number($date) * 86400);
    }

    /** 52 oder 53 Kalenderwochen */
    public static function weeksInYear(int $year): int
    {
        return self::week("{$year}-12-28");
    }

    /** «15.02.2027» */
    public static function format(string $date): string
    {
        return substr($date, 8, 2).'.'.substr($date, 5, 2).'.'.substr($date, 0, 4);
    }
}
