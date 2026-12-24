<?php

namespace Tests\Unit;

use App\Planner\Dates;
use App\Planner\HolidayPeriod;
use App\Planner\HolidayRule;
use App\Planner\HolidayType;
use App\Planner\Occurrence;
use App\Planner\OccurrenceCalculator;
use App\Planner\PublicHolidays;
use App\Planner\Schedule;
use App\Planner\SchoolCalendar;
use App\Planner\SchoolYearDates;
use App\Planner\TimeRule;
use PHPUnit\Framework\TestCase;

/**
 * Prüfpunkt PLN-P-01: gleiche Vorkommen wie der Kalender des Prototyps (`kalender.js`), alle Arten mit allen
 * Ferienregeln, Jahreswechsel, Schaltjahr und Ostern. Die erwarteten Daten stammen aus einem Lauf des Prototyps mit
 * einem erfundenen Ferienplan (tests/Fixtures/prototype-calendar.json).
 */
final class PrototypeReferenceTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function fixture(): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/../Fixtures/prototype-calendar.json'), true, 16, JSON_THROW_ON_ERROR);
    }

    public static function calendar(): SchoolCalendar
    {
        return new SchoolCalendar(array_map(fn (array $y): SchoolYearDates => new SchoolYearDates(
            $y['name'], $y['starts_on'], $y['ends_on'], $y['changeover_on'], $y['first_semester_ends_on'], $y['second_semester_starts_on'],
            $y['second_trimester_starts_on'], $y['third_trimester_starts_on'],
            array_map(fn (array $h): HolidayPeriod => new HolidayPeriod($h['name'], HolidayType::from($h['type']), $h['from'], $h['until'], $h['anchor']), $y['holidays']),
        ), self::fixture()['school_years']));
    }

    public function test_ostern_1990_bis_2060(): void
    {
        foreach (self::fixture()['easter'] as $year => $date) {
            $this->assertSame($date, PublicHolidays::easter((int) $year));
        }
    }

    public function test_feiertage_kanton_zuerich(): void
    {
        foreach (self::fixture()['public_holidays'] as $year => $dates) {
            $this->assertSame($dates, array_keys(PublicHolidays::inYear((int) $year)));
        }
    }

    public function test_vorkommen_wie_im_prototyp(): void
    {
        $calculator = new OccurrenceCalculator(self::calendar());
        $cases = self::fixture()['cases'];
        $this->assertGreaterThan(1400, count($cases));

        foreach ($cases as $case) {
            $schedule = new Schedule(TimeRule::from($case['rule']), $case['only_year'] ?? null, $case['every_years'] ?? null,
                $case['cycle_start'] ?? null, HolidayRule::tryFrom((string) $case['holiday_rule']));
            $actual = array_values(array_unique(array_map(
                fn (Occurrence $o): string => $o->startsOn === $o->endsOn ? $o->startsOn : "{$o->startsOn}/{$o->endsOn}",
                $calculator->between($schedule, $case['from'], $case['until']),
            )));
            $expected = $case['expected'];
            if ($case['holiday_rule'] !== null) {
                // Am Rand des Zeitraums und ausserhalb der erfassten Schuljahre rechnet der Planner bewusst anders
                // (siehe OccurrenceCalculator): dort nur das Innere vergleichen
                $inner = fn (string $o): bool => $o >= max('2026-08-24', Dates::addDays($case['from'], 45)) && $o <= min('2028-07-01', Dates::addDays($case['until'], -45));
                $actual = array_values(array_filter($actual, $inner));
                $expected = array_values(array_filter($expected, $inner));
            }
            $this->assertSame($expected, $actual, (string) json_encode(array_diff_key($case, ['expected' => 1])));
        }
    }
}
