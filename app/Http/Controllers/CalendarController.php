<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarFilter;
use App\Calendar\CalendarItem;
use App\Calendar\CalendarPresenter;
use App\Calendar\CalendarReader;
use App\Calendar\DeadlineStatus;
use App\Calendar\EventType;
use App\Calendar\IcsExport;
use App\Calendar\OccurrenceStatus;
use App\Models\ExternalDeadline;
use App\Models\SchoolYear;
use App\Planner\Dates;
use App\Support\PlannerSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Übersicht, Ansichten des Kalenders (PLN-F-05, F-06) und Export. */
class CalendarController extends Controller
{
    public const VIEWS = ['zeitleiste', 'jahr', 'monat', 'woche', 'tag', 'liste', 'quartale'];

    public function __construct(private readonly CalendarReader $reader) {}

    /** Startseite: was überfällig ist, was heute läuft und was demnächst kommt. */
    public function home(Settings $settings): Response
    {
        $today = CalendarReader::today();
        $days = $settings->int(PlannerSettings::UPCOMING_DAYS);
        $until = Dates::addDays($today, $days);
        $events = $this->reader->events(new CalendarFilter);
        $items = $this->reader->items($events, Dates::addDays($today, -365), $until, onlyOpen: true);
        // Serien nur in den nächsten sieben Tagen, sonst füllen sie die Übersicht
        $week = Dates::addDays($today, 6);
        $items = array_values(array_filter($items, fn (CalendarItem $i): bool => ! $i->event->schedule()->rule->isSeries() || $i->occurrence->startsOn <= $week));

        $calendar = $this->reader->calendar();
        $marks = CalendarPresenter::marks($calendar, $today, Dates::addDays($today, 200));
        $current = SchoolYear::query()->where('starts_on', '<=', Dates::addDays($today, 40))->orderByDesc('starts_on')->first();

        return Inertia::render('start', [
            'today' => $today,
            'days' => $days,
            'items' => array_map(CalendarPresenter::item(...), $items),
            'events' => CalendarPresenter::eventsOf($events, $items),
            'areas' => CalendarPresenter::catalogs(all: true)['areas'],
            'deadlines' => $this->deadlines(null, $until, true),
            'overdue' => count(array_filter($items, fn (CalendarItem $i): bool => $i->status === OccurrenceStatus::Overdue)),
            'next_break' => collect($marks)->firstWhere('kind', 'ferien'),
            'reason_today' => $calendar->reason(Dates::number($today)),
            'school_year' => $current === null ? null : [
                'name' => $current->name,
                'ends_on' => $current->ends_on->toDateString(),
                'days_left' => $calendar->countSchoolDays(max($today, $current->starts_on->toDateString()), $current->ends_on->toDateString()),
            ],
            'has_events' => $events->isNotEmpty(),
        ]);
    }

    public function index(Request $request): Response
    {
        $view = $request->query('ansicht');
        $view = is_string($view) && in_array($view, self::VIEWS, true) ? $view : 'zeitleiste';
        $filter = CalendarFilter::fromRequest($request);
        [$from, $until, $period] = $this->period($request, $view);

        $events = $this->reader->events($filter);
        $overview = in_array($view, ['zeitleiste', 'liste', 'quartale'], true);
        $items = $this->reader->items($events, $from, $until, collapseSeries: $overview, onlyOpen: $filter->onlyOpen);
        $catalogs = CalendarPresenter::catalogs(all: true);

        return Inertia::render('calendar/index', [
            'view' => $view,
            'period' => $period + ['from' => $from, 'until' => $until, 'today' => CalendarReader::today()],
            'filter' => $filter->toArray(),
            'items' => array_map(CalendarPresenter::item(...), $items),
            'events' => CalendarPresenter::eventsOf($events, $items),
            'marks' => CalendarPresenter::marks($this->reader->calendar(), $from, $until),
            'deadlines' => $this->deadlines($from, $until, $filter->onlyOpen),
            'catalogs' => $catalogs,
            'types' => EventType::options(),
            'rule_groups' => CalendarFilter::RULE_GROUPS,
            // Termine, die im Zeitraum gar nicht vorkommen, z. B. weil das Schuljahr noch fehlt
            'without_occurrence' => $overview && ! $filter->onlyOpen ? $events->whereNotIn('id', array_map(fn (CalendarItem $i): string => $i->event->id, $items))->count() : 0,
        ]);
    }

    /** ICS-Datei des gezeigten Zeitraums mit denselben Filtern. */
    public function export(Request $request, Settings $settings): HttpResponse
    {
        $filter = CalendarFilter::fromRequest($request);
        [$from, $until, $period] = $this->period($request, (string) $request->query('ansicht'));
        $items = $this->reader->items($this->reader->events($filter), $from, $until, onlyOpen: $filter->onlyOpen);

        return response(IcsExport::render($items, $settings->string(PlannerSettings::SCHOOL_NAME)), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="kalender-'.$from.'-bis-'.$until.'.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Zeitraum aus der Adresse: `datum` für Jahr (Schuljahr), Monat, Woche und Tag, sonst `jahr` mit `basis` (Kalender- oder Schuljahr).
     *
     * @return array{string, string, array{date: string, year: int, basis: string}}
     */
    private function period(Request $request, string $view): array
    {
        $today = CalendarReader::today();
        $date = $request->query('datum');
        $date = is_string($date) && Dates::isValid($date) && Dates::year($date) >= 2000 && Dates::year($date) <= 2100 ? $date : $today;
        $basis = $request->query('basis') === 'kalender' ? 'kalender' : 'schuljahr';
        $year = $request->integer('jahr');
        if ($year < 2000 || $year > 2100) {
            $year = Dates::year($today) - ($basis === 'schuljahr' && Dates::month($today) < 8 ? 1 : 0);
        }
        $period = ['date' => $date, 'year' => $year, 'basis' => $basis];
        if ($view === 'monat') {
            // ganze Wochen, wie sie das Monatsblatt zeigt
            $first = substr($date, 0, 7).'-01';
            $last = Dates::make(Dates::year($date), Dates::month($date), 31);

            return [Dates::addDays($first, 1 - Dates::weekday($first)), Dates::addDays($last, 7 - Dates::weekday($last)), $period];
        }
        if ($view === 'tag') {
            return [$date, $date, $period];
        }
        if ($view === 'jahr') {
            $start = Dates::year($date) - (Dates::month($date) < 8 ? 1 : 0);

            return ["{$start}-08-01", ($start + 1).'-07-31', $period];
        }
        if ($view === 'woche') {
            $monday = Dates::addDays($date, 1 - Dates::weekday($date));

            return [$monday, Dates::addDays($monday, 6), $period];
        }

        return $basis === 'kalender' ? ["{$year}-01-01", "{$year}-12-31", $period] : ["{$year}-08-01", ($year + 1).'-07-31', $period];
    }

    /** @return list<array<string, mixed>> */
    private function deadlines(?string $from, string $until, bool $onlyOpen): array
    {
        return array_values(ExternalDeadline::query()
            ->when($from, fn ($q) => $q->where('due_on', '>=', $from))->where('due_on', '<=', $until)
            ->where('status', '!=', DeadlineStatus::Cancelled->value)
            ->when($onlyOpen, fn ($q) => $q->whereIn('status', [DeadlineStatus::Open->value, DeadlineStatus::InProgress->value]))
            ->orderBy('due_on')->limit(500)->get()->map(CalendarPresenter::deadline(...))->all());
    }
}
