<?php

namespace App\Calendar;

use App\Planner\Dates;
use App\Planner\HolidayPeriod;
use App\Planner\HolidayType;
use App\Planner\SchoolCalendar;
use App\Planner\SchoolYearDates;
use App\Planner\TimeRule;

/** Plausibilität eines gespeicherten Schuljahrs (PLN-F-04): Hinweise, die das Speichern nicht verhindern. */
final readonly class SchoolYearCheck
{
    /** Übliche Zahl Schultage; ausserhalb davon fehlen meist Ferien oder es sind zu viele erfasst. */
    private const USUAL_DAYS = [180, 200];

    /**
     * @param  list<string>  $hints
     */
    private function __construct(public int $schoolDays, public ?int $firstSemesterDays, public ?int $secondSemesterDays, public array $hints) {}

    public static function of(SchoolYearDates $year): self
    {
        $calendar = new SchoolCalendar([$year]);
        $days = $calendar->countSchoolDays($year->startsOn, $year->endsOn);
        $hints = [];

        $missing = array_diff_key(TimeRule::HOLIDAY_ANCHORS, array_flip(array_filter(array_map(fn (HolidayPeriod $h): ?string => $h->anchor, $year->holidays))));
        if ($missing !== []) {
            $hints[] = 'Noch nicht erfasst: '.implode(', ', $missing).'. Termine mit Bezug auf diese Ferien erscheinen nicht.';
        }
        if ($year->firstSemesterEndsOn === null || $year->secondSemesterStartsOn === null) {
            $hints[] = 'Semesterende und Semesterwechsel fehlen. Termine mit Bezug darauf erscheinen nicht.';
        } else {
            $gap = $calendar->countSchoolDays(Dates::addDays($year->firstSemesterEndsOn, 1), Dates::addDays($year->secondSemesterStartsOn, -1));
            if ($gap > 0) {
                $hints[] = "Zwischen den Semestern liegen {$gap} Schultage, die zu keinem Semester gehören.";
            }
        }
        foreach (['Schuljahresbeginn' => $year->startsOn, 'Ende 1. Semester' => $year->firstSemesterEndsOn, 'Beginn 2. Semester' => $year->secondSemesterStartsOn, 'Schuljahresende' => $year->endsOn] as $label => $day) {
            if ($day !== null && ! $calendar->isSchoolDay(Dates::number($day))) {
                $hints[] = "{$label} (".Dates::format($day).') ist kein Schultag: '.($calendar->reason(Dates::number($day)) ?? 'Wochenende').'.';
            }
        }
        $holidays = array_values(array_filter($year->holidays, fn (HolidayPeriod $h): bool => $h->type === HolidayType::Holidays));
        usort($holidays, fn (HolidayPeriod $a, HolidayPeriod $b): int => $a->from <=> $b->from);
        for ($i = 1; $i < count($holidays); $i++) {
            if ($holidays[$i]->from <= $holidays[$i - 1]->until) {
                $hints[] = "{$holidays[$i]->name} überschneiden sich mit {$holidays[$i - 1]->name}.";
            }
        }
        if ($days < self::USUAL_DAYS[0] || $days > self::USUAL_DAYS[1]) {
            $hints[] = "{$days} Schultage sind ungewöhnlich (üblich sind ".self::USUAL_DAYS[0].'–'.self::USUAL_DAYS[1].'). Sind alle Ferien und freien Tage erfasst?';
        }

        return new self(
            $days,
            $year->firstSemesterEndsOn !== null ? $calendar->countSchoolDays($year->startsOn, $year->firstSemesterEndsOn) : null,
            $year->secondSemesterStartsOn !== null ? $calendar->countSchoolDays($year->secondSemesterStartsOn, $year->endsOn) : null,
            $hints,
        );
    }
}
