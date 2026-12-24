<?php

namespace App\Calendar;

use App\Models\CalendarCompletion;
use App\Models\CalendarEvent;
use App\Models\SchoolYear;
use App\Planner\Dates;
use App\Planner\OccurrenceCalculator;
use App\Planner\SchoolCalendar;
use App\Support\PlannerSettings;
use Carbon\CarbonInterface;
use EduKSX\Core\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Liest Termine und berechnet ihre Vorkommen mit Stand. Je Anfrage eine Instanz (scoped), damit die Schuljahre nur
 * einmal geladen werden.
 */
final class CalendarReader
{
    private ?SchoolCalendar $calendar = null;

    public function __construct(private readonly Settings $settings) {}

    public function calendar(): SchoolCalendar
    {
        return $this->calendar ??= new SchoolCalendar(
            SchoolYear::query()->with('holidays')->orderBy('starts_on')->get()->map(fn (SchoolYear $year) => $year->dates())
        );
    }

    public function calculator(): OccurrenceCalculator
    {
        return new OccurrenceCalculator($this->calendar());
    }

    public static function today(): string
    {
        return (string) self::localDate(now());
    }

    /** Kalendertag eines Zeitpunkts in Zürich; die Datenbank speichert UTC. */
    public static function localDate(?CarbonInterface $time): ?string
    {
        return $time?->toImmutable()->setTimezone((string) config('planner.timezone'))->toDateString();
    }

    /** @return Builder<CalendarEvent> */
    public function query(CalendarFilter $filter): Builder
    {
        return CalendarEvent::query()
            ->when($filter->areaId, fn (Builder $q, string $id) => $q->where('calendar_area_id', $id))
            ->when($filter->sourceId, fn (Builder $q, string $id) => $q->where('calendar_source_id', $id))
            ->when($filter->type, fn (Builder $q, EventType $type) => $q->where('event_type', $type->value))
            ->when($filter->roleId, fn (Builder $q, string $id) => $q->whereHas('participations', fn (Builder $p) => $p->where('calendar_role_id', $id)))
            ->when($filter->onlyWithFlow, fn (Builder $q) => $q->whereNotNull('flow_template_code'))
            ->when($filter->search !== '', function (Builder $q) use ($filter): void {
                $term = '%'.addcslashes($filter->search, '%_\\').'%';
                $q->where(fn (Builder $w) => $w->where('title', 'ilike', $term)->orWhere('location', 'ilike', $term)->orWhere('note', 'ilike', $term));
            });
    }

    /** @return Collection<int, CalendarEvent> */
    public function events(CalendarFilter $filter): Collection
    {
        $events = $this->query($filter)->with(['area', 'source', 'participations.role', 'tasks', 'participants'])->orderBy('title')->orderBy('id')->get();

        return $filter->ruleGroup === null ? $events : $events->filter(fn (CalendarEvent $e): bool => $e->schedule()->rule->group() === $filter->ruleGroup)->values();
    }

    /**
     * Vorkommen im Zeitraum, nach Datum geordnet.
     *
     * @param  iterable<CalendarEvent>  $events
     * @param  bool  $collapseSeries  von Serien (z. B. wöchentlich) nur das nächste Vorkommen, für Jahresübersichten
     * @return list<CalendarItem>
     */
    public function items(iterable $events, string $from, string $until, bool $collapseSeries = false, bool $onlyOpen = false): array
    {
        $events = $events instanceof Collection ? $events : new Collection($events);
        $calculator = $this->calculator();
        $completions = $this->completions($events, $from, $until);
        $today = self::today();

        $soon = Dates::addDays($today, $this->settings->int(PlannerSettings::UPCOMING_DAYS));

        $items = [];
        $order = [];
        foreach ($events as $event) {
            // je Termin einmal bestimmen: Serien haben im Jahr Hunderte Vorkommen
            $schedule = $event->schedule();
            $series = $schedule->rule->isSeries();
            $dueSince = $this->dueSince($event, $series);
            $sortKey = ($event->starts_at ?? '').'|'.$event->title.'|'.$event->id;
            $own = [];
            foreach ($collapseSeries ? $calculator->inPeriod($schedule, $from, $until) : $calculator->between($schedule, $from, $until) as $occurrence) {
                $done = $completions[$event->id][$occurrence->plannedOn] ?? [];
                $completedOn = $done[''] ?? null;
                unset($done['']);
                $status = match (true) {
                    $completedOn !== null => OccurrenceStatus::Done,
                    $occurrence->endsOn < $today => $dueSince !== null && $occurrence->endsOn >= $dueSince ? OccurrenceStatus::Overdue : OccurrenceStatus::Past,
                    $occurrence->startsOn <= $today => OccurrenceStatus::Current,
                    default => $occurrence->startsOn <= $soon ? OccurrenceStatus::Soon : OccurrenceStatus::Planned,
                };
                if (! $onlyOpen || $status->isOpen()) {
                    $own[] = new CalendarItem($event, $occurrence, $status, $completedOn, array_keys($done));
                }
            }
            if ($collapseSeries && $series && count($own) > 1) {
                $own = [$this->nextOf($own, $today)->withSeriesCount(count($own))];
            }
            foreach ($own as $item) {
                $items[] = $item;
                $order[] = $item->occurrence->startsOn.'|'.$sortKey;
            }
        }
        asort($order, SORT_STRING);

        return array_map(fn (int $i): CalendarItem => $items[$i], array_keys($order));
    }

    /**
     * Ab diesem Tag gilt ein vergangenes Vorkommen als überfällig, null = nie. Überfällig werden nur Aufgaben und Fristen,
     * die beim Erfassen noch bevorstanden: Sitzungen und Anlässe gehen vorbei, ein neu erfasster Termin mahnt nicht für
     * frühere Jahre, und Serien mahnen nie.
     */
    private function dueSince(CalendarEvent $event, bool $series): ?string
    {
        if ($series || ! in_array($event->event_type, [EventType::Task, EventType::Deadline], true)) {
            return null;
        }

        return self::localDate($event->created_at) ?? '';
    }

    /** @param  non-empty-list<CalendarItem>  $items */
    private function nextOf(array $items, string $today): CalendarItem
    {
        foreach ($items as $item) {
            if ($item->occurrence->endsOn >= $today && $item->status !== OccurrenceStatus::Done) {
                return $item;
            }
        }

        return $items[count($items) - 1];
    }

    /**
     * @param  Collection<int, CalendarEvent>  $events
     * @return array<string, array<string, array<string, string>>> Termin → geplanter Tag → Teilaufgabe → erledigt am
     */
    private function completions(Collection $events, string $from, string $until): array
    {
        $result = [];
        if ($events->isEmpty()) {
            return $result;
        }
        // Der geplante Tag kann ausserhalb liegen: verschoben oder Beginn eines langen Zeitraums
        CalendarCompletion::query()->whereIn('calendar_event_id', $events->modelKeys())
            ->whereBetween('occurrence_on', [Dates::addDays($from, -400), Dates::addDays($until, 62)])
            ->toBase()->get(['calendar_event_id', 'occurrence_on', 'calendar_event_task_id', 'completed_on'])
            ->each(function (object $row) use (&$result): void {
                $result[(string) $row->calendar_event_id][substr((string) $row->occurrence_on, 0, 10)][(string) $row->calendar_event_task_id] = substr((string) $row->completed_on, 0, 10);
            });

        return $result;
    }
}
