<?php

namespace App\Planner;

/**
 * Feiertage des Kantons Zürich, berechnet (PLN-NF-02). Weitere freie Tage einer Gemeinde (z. B. Knabenschiessen,
 * Sechseläuten) erfasst die Schule beim Schuljahr. Reine Funktion.
 */
final class PublicHolidays
{
    /** @var array<int, array<string, string>> */
    private static array $years = [];

    /** @return array<string, string> Datum → Name, aufsteigend */
    public static function inYear(int $year): array
    {
        if (isset(self::$years[$year])) {
            return self::$years[$year];
        }
        $easter = self::easter($year);
        $days = [
            "{$year}-01-01" => 'Neujahr',
            "{$year}-01-02" => 'Berchtoldstag',
            Dates::addDays($easter, -2) => 'Karfreitag',
            Dates::addDays($easter, 1) => 'Ostermontag',
            Dates::addDays($easter, 39) => 'Auffahrt',
            Dates::addDays($easter, 50) => 'Pfingstmontag',
            "{$year}-08-01" => 'Bundesfeier',
            "{$year}-12-25" => 'Weihnachten',
            "{$year}-12-26" => 'Stephanstag',
        ];
        // Auffahrt kann auf den 1. Mai fallen (z. B. 2008): beide Namen nennen
        $labour = "{$year}-05-01";
        $days[$labour] = isset($days[$labour]) ? $days[$labour].' / Tag der Arbeit' : 'Tag der Arbeit';
        ksort($days);

        return self::$years[$year] = $days;
    }

    public static function name(string $date): ?string
    {
        return self::inYear(Dates::year($date))[$date] ?? null;
    }

    /** Ostersonntag nach dem gregorianischen Kalender (Meeus/Jones/Butcher). */
    public static function easter(int $year): string
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $n = $h + $l - 7 * $m + 114;

        return sprintf('%04d-%02d-%02d', $year, intdiv($n, 31), $n % 31 + 1);
    }
}
