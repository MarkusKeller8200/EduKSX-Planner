<?php

namespace App\Planner;

/**
 * Berechnet die Vorkommen eines Termins (PLN-F-02, F-03, F-12) als reine Funktion von Zeitregel und Schuljahren.
 * Referenz: `kalender.js` im EduKSX-Prototyp; dieselben Fälle prüft tests/Unit/PrototypeReferenceTest.php.
 *
 * Bewusst anders als der Prototyp:
 * - Schlüssel ist der geplante Tag, nicht der verschobene; «nur Jahr» und «alle n Jahre» richten sich nach ihm.
 * - Vor dem ersten Jahr einer mehrjährigen Regel gibt es keine Vorkommen.
 * - 29. Februar gilt in anderen Jahren als 28., Kalenderwoche 53 in kurzen Jahren als Woche 52.
 * - Die Ferienregel gilt auch für wöchentliche Termine und nur in der Zeit mit erfassten Schuljahren.
 */
final readonly class OccurrenceCalculator
{
    /** So weit verschiebt die Ferienregel höchstens (Tage); länger als die Sommerferien. */
    private const MAX_SHIFT = 60;

    public function __construct(private SchoolCalendar $calendar) {}

    /**
     * Alle Vorkommen, die den Zeitraum berühren, aufsteigend.
     *
     * @return list<Occurrence>
     */
    public function between(Schedule $schedule, string $from, string $until): array
    {
        $rule = $schedule->rule;
        // Verschobene Termine können von ausserhalb in den Zeitraum fallen
        $margin = $schedule->holidayRule === null || in_array($rule->type, TimeRule::DAILY, true) ? 0 : self::MAX_SHIFT;
        $candidates = $this->candidates($rule, Dates::addDays($from, -$margin), Dates::addDays($until, $margin));

        $result = [];
        foreach ($candidates as [$start, $end, $note]) {
            if (! $schedule->includesYear(Dates::year($start))) {
                continue;
            }
            $occurrence = $this->applyHolidayRule($schedule, $start, $end, $note);
            if ($occurrence !== null && $occurrence->endsOn >= $from && $occurrence->startsOn <= $until) {
                $result[$occurrence->plannedOn] ??= $occurrence;
            }
        }
        $result = array_values($result);
        usort($result, fn (Occurrence $a, Occurrence $b): int => [$a->startsOn, $a->plannedOn] <=> [$b->startsOn, $b->plannedOn]);

        return $result;
    }

    /**
     * Wie between(), aber Termine «einmal im Jahr» nur mit dem Vorkommen, das am längsten im Zeitraum liegt (z. B.
     * Kalenderwoche 1 am Jahreswechsel). Für Jahresübersichten.
     *
     * @return list<Occurrence>
     */
    public function inPeriod(Schedule $schedule, string $from, string $until): array
    {
        $list = $this->between($schedule, $from, $until);
        if (! $schedule->rule->isYearly() || count($list) < 2) {
            return $list;
        }
        $overlap = fn (Occurrence $o): int => Dates::number(min($o->endsOn, $until)) - Dates::number(max($o->startsOn, $from));
        $best = $list[0];
        foreach ($list as $occurrence) {
            if ($overlap($occurrence) > $overlap($best)) {
                $best = $occurrence;
            }
        }

        return [$best];
    }

    /** Entspricht der Tag einem geplanten Vorkommen? Gibt es zurück, sonst null. */
    public function find(Schedule $schedule, string $plannedOn): ?Occurrence
    {
        // das Vorkommen kann um die Ferienregel verschoben sein
        foreach ($this->between($schedule, Dates::addDays($plannedOn, -self::MAX_SHIFT), Dates::addDays($plannedOn, self::MAX_SHIFT)) as $occurrence) {
            if ($occurrence->plannedOn === $plannedOn) {
                return $occurrence;
            }
        }

        return null;
    }

    /** @return iterable<array{string, string, string|null}> Beginn, Ende, Hinweis */
    private function candidates(TimeRule $rule, string $from, string $until): iterable
    {
        return match (true) {
            $rule->isYearly() => $this->yearly($rule, $from, $until),
            $rule->isSeries() => $this->series($rule, $from, $until),
            $rule->type === 'monthly' => $this->monthly($rule, $from, $until),
            $rule->type === 'section' => $this->sections($rule, $from, $until),
            default => $this->anchors($rule),
        };
    }

    /** @return iterable<array{string, string, null}> */
    private function yearly(TimeRule $rule, string $from, string $until): iterable
    {
        for ($year = Dates::year($from) - 1; $year <= Dates::year($until) + 1; $year++) {
            switch ($rule->type) {
                case 'quarter':
                    $month = 3 * $rule->int('quarter');
                    yield [Dates::make($year, $month - 2, 1), Dates::make($year, $month, 31), null];
                    break;
                case 'week':
                    $monday = Dates::mondayOfWeek($year, min($rule->int('week'), Dates::weeksInYear($year)));
                    yield [$monday, Dates::addDays($monday, 4), null];
                    break;
                case 'date':
                    $day = self::inYear($year, $rule->string('date'));
                    yield [$day, $day, null];
                    break;
                default:
                    $overNewYear = $rule->string('until') < $rule->string('from');
                    yield [self::inYear($year, $rule->string('from')), self::inYear($year + ($overNewYear ? 1 : 0), $rule->string('until')), null];
            }
        }
    }

    /** @return iterable<array{string, string, null}> */
    private function series(TimeRule $rule, string $from, string $until): iterable
    {
        $last = Dates::number($until);
        for ($day = Dates::number($from); $day <= $last; $day++) {
            $weekday = Dates::weekdayOf($day);
            $matches = match ($rule->type) {
                'weekly' => $weekday === $rule->int('weekday'),
                'weekdays' => $weekday <= 5,
                'weekend' => $weekday >= 6,
                'workdays' => $this->calendar->isWorkday($day),
                'school_days' => $this->calendar->isSchoolDay($day),
                default => true,
            };
            if ($matches) {
                $date = Dates::fromNumber($day);
                yield [$date, $date, null];
            }
        }
    }

    /** @return iterable<array{string, string, null}> */
    private function monthly(TimeRule $rule, string $from, string $until): iterable
    {
        for ($month = substr($from, 0, 7).'-01'; $month <= $until; $month = Dates::addMonths($month, 1)) {
            $day = Dates::make(Dates::year($month), Dates::month($month), $rule->string('day') === 'last' ? 31 : $rule->int('day'));
            yield [$day, $day, null];
        }
    }

    /** @return iterable<array{string, string, string}> */
    private function sections(TimeRule $rule, string $from, string $until): iterable
    {
        foreach ($this->sectionDates($rule->string('section'), $from, $until) as [$start, $end, $name]) {
            if ($rule->string('at') === 'whole') {
                yield [$start, $end, $name];

                continue;
            }
            $day = Dates::addDays($rule->string('at') === 'end' ? $end : $start, $rule->int('offset'));
            yield [$day, $day, $name];
        }
    }

    /** @return iterable<array{string, string, string}> */
    private function sectionDates(string $section, string $from, string $until): iterable
    {
        if ($section === 'quarter') {
            // Versatz bis zwei Jahre
            for ($year = Dates::year($from) - 3; $year <= Dates::year($until) + 3; $year++) {
                for ($quarter = 1; $quarter <= 4; $quarter++) {
                    yield [Dates::make($year, 3 * $quarter - 2, 1), Dates::make($year, 3 * $quarter, 31), "Q{$quarter} {$year}"];
                }
            }

            return;
        }
        foreach ($this->calendar->years as $year) {
            if ($section === 'semester') {
                if ($year->firstSemesterEndsOn !== null) {
                    yield [$year->startsOn, $year->firstSemesterEndsOn, "1. Semester {$year->name}"];
                }
                if ($year->secondSemesterStartsOn !== null) {
                    yield [$year->secondSemesterStartsOn, $year->endsOn, "2. Semester {$year->name}"];
                }
            } elseif ($year->secondTrimesterStartsOn !== null && $year->thirdTrimesterStartsOn !== null) {
                yield [$year->startsOn, Dates::addDays($year->secondTrimesterStartsOn, -1), "1. Trimester {$year->name}"];
                yield [$year->secondTrimesterStartsOn, Dates::addDays($year->thirdTrimesterStartsOn, -1), "2. Trimester {$year->name}"];
                yield [$year->thirdTrimesterStartsOn, $year->endsOn, "3. Trimester {$year->name}"];
            }
        }
    }

    /** @return iterable<array{string, string, string}> */
    private function anchors(TimeRule $rule): iterable
    {
        $anchor = $rule->string('anchor');
        foreach ($this->calendar->years as $year) {
            foreach (self::anchorDates($year, $anchor) as $date) {
                $day = Dates::shift($date, $rule->int('offset'), $rule->string('unit'));
                yield [$day, $day, TimeRule::ANCHORS[$anchor]." {$year->name}: ".Dates::format($date)];
            }
        }
    }

    /** @return list<string> */
    private static function anchorDates(SchoolYearDates $year, string $anchor): array
    {
        $dates = match ($anchor) {
            'school_year_changeover' => [$year->changeoverOn],
            'school_year_start' => [$year->startsOn],
            'first_semester_end' => [$year->firstSemesterEndsOn],
            'second_semester_start' => [$year->secondSemesterStartsOn],
            'semester_end' => [$year->firstSemesterEndsOn, $year->endsOn],
            'school_year_end' => [$year->endsOn],
            default => self::holidayAnchor($year, $anchor),
        };

        return array_values(array_filter($dates, is_string(...)));
    }

    /** @return list<string> */
    private static function holidayAnchor(SchoolYearDates $year, string $anchor): array
    {
        $isEnd = str_ends_with($anchor, '_end');
        $key = substr($anchor, 0, $isEnd ? -4 : -6);
        foreach ($year->holidays as $holiday) {
            if ($holiday->anchor === $key) {
                return [$isEnd ? $holiday->until : $holiday->from];
            }
        }

        return [];
    }

    private function applyHolidayRule(Schedule $schedule, string $start, string $end, ?string $note): ?Occurrence
    {
        $rule = $schedule->holidayRule;
        $day = Dates::number($start);
        if ($rule === null || $start !== $end || in_array($schedule->rule->type, TimeRule::DAILY, true)
            || ! $this->calendar->covers($day) || $this->calendar->isSchoolDay($day)) {
            return new Occurrence($start, $start, $end, $note);
        }
        if ($rule === HolidayRule::Skip) {
            return null;
        }
        $step = $rule === HolidayRule::Before ? -1 : 1;
        for ($shift = 1; $shift <= self::MAX_SHIFT; $shift++) {
            if ($this->calendar->isSchoolDay($day + $step * $shift)) {
                $moved = Dates::fromNumber($day + $step * $shift);
                $reason = 'verschoben von '.Dates::format($start).' ('.$this->calendar->reason($day).')';

                return new Occurrence($start, $moved, $moved, $note === null ? $reason : "{$note} · {$reason}");
            }
        }

        return new Occurrence($start, $start, $end, $note);
    }

    private static function inYear(int $year, string $monthDay): string
    {
        return Dates::make($year, (int) substr($monthDay, 0, 2), (int) substr($monthDay, 3, 2));
    }
}
