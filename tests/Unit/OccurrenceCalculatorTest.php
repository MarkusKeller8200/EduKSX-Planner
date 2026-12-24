<?php

namespace Tests\Unit;

use App\Planner\HolidayPeriod;
use App\Planner\HolidayRule;
use App\Planner\HolidayType;
use App\Planner\Occurrence;
use App\Planner\OccurrenceCalculator;
use App\Planner\Schedule;
use App\Planner\SchoolCalendar;
use App\Planner\SchoolYearDates;
use App\Planner\TimeRule;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Wo die Berechnung bewusst vom Prototyp abweicht, und Grenzfälle; alles Übrige prüft PrototypeReferenceTest. */
final class OccurrenceCalculatorTest extends TestCase
{
    private OccurrenceCalculator $calculator;

    protected function setUp(): void
    {
        $this->calculator = new OccurrenceCalculator(new SchoolCalendar([new SchoolYearDates('2026/27', '2026-08-17', '2027-07-16', '2026-08-01', '2027-02-05', '2027-02-08', holidays: [
            new HolidayPeriod('Weihnachtsferien', HolidayType::Holidays, '2026-12-21', '2027-01-01', 'christmas_holidays'),
            new HolidayPeriod('Sportferien', HolidayType::Holidays, '2027-02-22', '2027-03-05', 'sports_holidays'),
        ])]));
    }

    public function test_29_february_becomes_28_in_other_years(): void
    {
        $this->assertSame(['2027-02-28', '2028-02-29'], $this->starts(new Schedule(TimeRule::from(['type' => 'date', 'date' => '02-29'])), '2027-01-01', '2028-12-31'));
    }

    public function test_week_53_becomes_the_last_week_of_short_years(): void
    {
        $rule = new Schedule(TimeRule::from(['type' => 'week', 'week' => 53]));
        $this->assertSame(['2026-12-28', '2027-12-27'], $this->starts($rule, '2026-12-01', '2027-12-31'));
    }

    public function test_range_over_new_year(): void
    {
        $list = $this->calculator->between(new Schedule(TimeRule::from(['type' => 'range', 'from' => '11-01', 'until' => '03-31'])), '2027-01-10', '2027-01-20');
        $this->assertCount(1, $list);
        $this->assertSame(['2026-11-01', '2027-03-31'], [$list[0]->startsOn, $list[0]->endsOn]);
    }

    public function test_every_n_years_starts_with_the_first_year(): void
    {
        $schedule = new Schedule(TimeRule::from(['type' => 'date', 'date' => '05-01']), everyYears: 3, cycleStart: 2027);
        $this->assertSame(['2027-05-01', '2030-05-01'], $this->starts($schedule, '2020-01-01', '2032-12-31'));
        $this->assertSame('alle 3 Jahre ab 2027, am 01.05.', $schedule->describe());
    }

    /** @return array<string, array{HolidayRule|null, list<string>}> */
    public static function holidayRules(): array
    {
        return [
            'beibehalten' => [null, ['2027-02-24']],
            'davor' => [HolidayRule::Before, ['2027-02-19']],
            'danach' => [HolidayRule::After, ['2027-03-08']],
            'auslassen' => [HolidayRule::Skip, []],
        ];
    }

    /** @param  list<string>  $expected */
    #[DataProvider('holidayRules')]
    public function test_holiday_rule(?HolidayRule $rule, array $expected): void
    {
        $schedule = new Schedule(TimeRule::from(['type' => 'date', 'date' => '02-24']), holidayRule: $rule);
        $this->assertSame($expected, $this->starts($schedule, '2027-01-01', '2027-12-31'));
        foreach ($this->calculator->between($schedule, '2027-01-01', '2027-12-31') as $occurrence) {
            $this->assertSame('2027-02-24', $occurrence->plannedOn, 'Der Schlüssel bleibt der geplante Tag.');
            $this->assertEquals($occurrence, $this->calculator->find($schedule, '2027-02-24'));
        }
    }

    public function test_weekly_series_skips_holidays(): void
    {
        $schedule = new Schedule(TimeRule::from(['type' => 'weekly', 'weekday' => 2]), holidayRule: HolidayRule::Skip);
        $this->assertSame(['2026-12-15', '2027-01-05'], $this->starts($schedule, '2026-12-14', '2027-01-08'));
    }

    public function test_holiday_rule_does_not_apply_without_a_recorded_school_year(): void
    {
        $schedule = new Schedule(TimeRule::from(['type' => 'date', 'date' => '10-06']), holidayRule: HolidayRule::Skip);
        $this->assertSame(['2030-10-06'], $this->starts($schedule, '2030-01-01', '2030-12-31'));
    }

    public function test_overview_shows_the_main_occurrence_of_a_week_at_new_year(): void
    {
        $schedule = new Schedule(TimeRule::from(['type' => 'week', 'week' => 1]));
        // Woche 1 von 2030 beginnt am 31.12.2029
        $this->assertSame(['2029-01-01'], array_map(fn (Occurrence $o): string => $o->startsOn, $this->calculator->inPeriod($schedule, '2029-01-01', '2029-12-31')));
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function invalidRules(): array
    {
        return [
            'leer' => [[]], 'unbekannt' => [['type' => 'yearly']], 'kein Tag' => [['type' => 'date', 'date' => '02-30']], 'Woche 54' => [['type' => 'week', 'week' => 54]],
            'Anker unbekannt' => [['type' => 'anchor', 'anchor' => 'easter']], 'Versatz zu gross' => [['type' => 'anchor', 'anchor' => 'school_year_end', 'offset' => 25, 'unit' => 'months']],
            'Text statt Zahl' => [['type' => 'weekly', 'weekday' => 'Montag']], 'Liste' => [['type' => ['date']]],
        ];
    }

    /** @param  array<string, mixed>  $rule */
    #[DataProvider('invalidRules')]
    public function test_invalid_rules_are_refused(array $rule): void
    {
        $this->expectException(InvalidArgumentException::class);
        TimeRule::from($rule);
    }

    /** @return list<string> */
    private function starts(Schedule $schedule, string $from, string $until): array
    {
        return array_map(fn (Occurrence $o): string => $o->startsOn, $this->calculator->between($schedule, $from, $until));
    }
}
