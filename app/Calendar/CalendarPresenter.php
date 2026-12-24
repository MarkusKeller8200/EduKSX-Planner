<?php

namespace App\Calendar;

use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use App\Models\CalendarEventRole;
use App\Models\CalendarRole;
use App\Models\CalendarSource;
use App\Models\ExternalDeadline;
use App\Planner\Dates;
use App\Planner\HolidayPeriod;
use App\Planner\HolidayType;
use App\Planner\PublicHolidays;
use App\Planner\SchoolCalendar;

/** Angaben für die Oberfläche: nur, was die Seiten zeigen. */
final class CalendarPresenter
{
    /** @return array<string, mixed> */
    public static function item(CalendarItem $item): array
    {
        return [
            'key' => $item->event->id.'|'.$item->occurrence->plannedOn,
            'event_id' => $item->event->id,
            'planned_on' => $item->occurrence->plannedOn,
            'starts_on' => $item->occurrence->startsOn,
            'ends_on' => $item->occurrence->endsOn,
            'note' => $item->occurrence->note,
            'status' => $item->status->value,
            'completed_on' => $item->completedOn,
            'tasks_done' => $item->doneTaskIds,
            'series_count' => $item->seriesCount,
        ];
    }

    /** @return array<string, mixed> */
    public static function event(CalendarEvent $event): array
    {
        return [
            'id' => $event->id,
            'type' => $event->event_type->value,
            'title' => $event->title,
            'area_id' => $event->calendar_area_id,
            'source' => $event->source?->name,
            'rule' => $event->schedule()->describe(),
            'starts_at' => $event->starts_at,
            'ends_at' => $event->ends_at,
            'location' => $event->location,
            'flow' => $event->flow_template_code,
            'roles' => $event->participations->sortBy(fn (CalendarEventRole $r): array => [$r->role->position, $r->role->code])
                ->map(fn (CalendarEventRole $r): array => ['code' => $r->role->code, 'name' => $r->role->name, 'letters' => $r->letters()])->values()->all(),
            'participants' => $event->participants->pluck('label')->all(),
            'tasks' => $event->tasks->count(),
        ];
    }

    /**
     * @param  iterable<CalendarEvent>  $events
     * @param  list<CalendarItem>  $items
     * @return array<string, array<string, mixed>> nur Termine, die in $items vorkommen
     */
    public static function eventsOf(iterable $events, array $items): array
    {
        $used = array_flip(array_map(fn (CalendarItem $item): string => $item->event->id, $items));
        $result = [];
        foreach ($events as $event) {
            if (isset($used[$event->id])) {
                $result[$event->id] = self::event($event);
            }
        }

        return $result;
    }

    /** @return array<string, mixed> */
    public static function deadline(ExternalDeadline $deadline): array
    {
        return [
            'id' => $deadline->id,
            'module' => $deadline->source_module,
            'title' => $deadline->title,
            'due_on' => $deadline->due_on->toDateString(),
            'status' => $deadline->status->value,
            'status_label' => $deadline->status->label(),
            'overdue' => $deadline->due_on->toDateString() < CalendarReader::today() && in_array($deadline->status, [DeadlineStatus::Open, DeadlineStatus::InProgress], true),
            'event_id' => $deadline->calendar_event_id,
        ];
    }

    /**
     * Ferien, Feiertage und freie Tage als Bänder.
     *
     * @return list<array{start: string, end: string, label: string, kind: string}>
     */
    public static function marks(SchoolCalendar $calendar, string $from, string $until): array
    {
        $marks = [];
        foreach ($calendar->years as $year) {
            foreach ($year->holidays as $holiday) {
                /** @var HolidayPeriod $holiday */
                if ($holiday->type->isFree() && $holiday->from <= $until && $holiday->until >= $from) {
                    $marks[] = [
                        'start' => $holiday->from, 'end' => $holiday->until, 'label' => $holiday->name,
                        'kind' => match ($holiday->type) {
                            HolidayType::Holidays => 'ferien',
                            HolidayType::PublicHoliday => 'feiertag',
                            default => 'schulfrei',
                        },
                    ];
                }
            }
        }
        foreach (self::publicHolidays($from, $until) as $day => $name) {
            $marks[] = ['start' => $day, 'end' => $day, 'label' => $name, 'kind' => 'feiertag'];
        }
        usort($marks, fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        return $marks;
    }

    /** @return array<string, string> Tag → berechneter Feiertag des Kantons Zürich */
    public static function publicHolidays(string $from, string $until): array
    {
        $days = [];
        for ($year = Dates::year($from); $year <= Dates::year($until); $year++) {
            $days += PublicHolidays::inYear($year);
        }

        return array_filter($days, fn (string $day): bool => $day >= $from && $day <= $until, ARRAY_FILTER_USE_KEY);
    }

    /**
     * Auswahllisten; nicht mehr aktive Einträge nur, wenn sie noch gebraucht werden.
     *
     * @param  list<string|null>  $keep  IDs, die auch ohne «Aktiv» erscheinen
     * @return array{areas: list<array<string, mixed>>, roles: list<array<string, mixed>>, sources: list<array<string, mixed>>}
     */
    public static function catalogs(array $keep = [], bool $all = false): array
    {
        /** @param  iterable<CalendarArea|CalendarRole|CalendarSource>  $rows */
        $list = function (iterable $rows) use ($keep, $all): array {
            $result = [];
            foreach ($rows as $row) {
                if ($all || $row->is_active || in_array($row->id, $keep, true)) {
                    $result[] = ['id' => $row->id, 'code' => $row->code, 'name' => $row->name, 'color' => $row->color, 'description' => $row->description, 'active' => $row->is_active];
                }
            }

            return $result;
        };

        return [
            'areas' => $list(CalendarArea::query()->orderBy('position')->orderBy('name')->get()),
            'roles' => $list(CalendarRole::query()->orderBy('position')->orderBy('code')->get()),
            'sources' => $list(CalendarSource::query()->orderBy('position')->orderBy('name')->get()),
        ];
    }
}
