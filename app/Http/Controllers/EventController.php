<?php

namespace App\Http\Controllers;

use App\Calendar\CalendarPresenter;
use App\Calendar\CalendarReader;
use App\Calendar\EventInput;
use App\Calendar\EventType;
use App\Calendar\EventWriter;
use App\Calendar\ParticipantType;
use App\Models\CalendarEvent;
use App\Models\CalendarTerm;
use App\Models\ExternalDeadline;
use App\Models\User;
use App\Planner\Dates;
use App\Planner\HolidayRule;
use App\Planner\Schedule;
use App\Planner\TimeRule;
use EduKSX\Core\Eloquent\StaleModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class EventController extends Controller
{
    public function __construct(private readonly CalendarReader $reader, private readonly EventWriter $writer) {}

    public function show(CalendarEvent $event): Response
    {
        $event->load(['area', 'source', 'participations.role', 'tasks', 'participants']);
        $today = CalendarReader::today();
        // ein Jahr zurück und zwei voraus; bei Serien nur die nächsten Wochen
        $series = $event->schedule()->rule->isSeries();
        $items = $this->reader->items([$event], Dates::addDays($today, $series ? -14 : -366), Dates::addDays($today, $series ? 42 : 800));

        return Inertia::render('events/show', [
            'event' => CalendarPresenter::event($event) + [
                'type_label' => $event->event_type->label(),
                'area' => ['name' => $event->area->name, 'color' => $event->area->color],
                'holiday_rule' => $event->holiday_rule?->label(),
                'note' => $event->note,
                'task_list' => $event->tasks->map(fn ($t): array => ['id' => $t->id, 'title' => $t->title])->all(),
                'participant_list' => $event->participants->map(fn ($p): array => ['type' => $p->participant_type->label(), 'label' => $p->label])->all(),
                'updated_at' => $event->updated_at?->toIso8601String(),
                'updated_by' => User::query()->whereKey($event->getAttribute('updated_by_id'))->value('name'),
            ],
            'items' => array_map(CalendarPresenter::item(...), $items),
            'today' => $today,
            'series' => $series,
            'flow_url' => $event->flow_template_code !== null && config('planner.flow_url') !== '' ? config('planner.flow_url').'/vorlagen/'.rawurlencode($event->flow_template_code) : null,
            'deadlines' => ExternalDeadline::query()->where('calendar_event_id', $event->id)->orderByDesc('due_on')->limit(20)->get()->map(CalendarPresenter::deadline(...))->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $date = $request->query('datum');
        $chosen = is_string($date) && Dates::isValid($date);
        $date = $chosen ? $date : CalendarReader::today();
        $copy = $request->query('vorlage');
        $source = is_string($copy) && Str::isUuid($copy) ? CalendarEvent::query()->with(['participations', 'tasks', 'participants'])->find($copy) : null;
        if ($source !== null) {
            $data = EventInput::fromEvent($source);
            $data['title'] = mb_substr('Kopie von '.$source->title, 0, 200);
            $data['tasks'] = array_map(fn (array $t): array => ['id' => null] + $t, $data['tasks']);
        } else {
            // Im Kalender ein Tag angetippt: einmaliger Termin; sonst gilt die Regel jedes Jahr.
            $data = ['event_type' => EventType::Task->value, 'time_rule' => ['type' => 'date', 'date' => substr($date, 5)], 'only_year' => $chosen ? Dates::year($date) : null, 'roles' => [], 'tasks' => [], 'participants' => []] + array_fill_keys(EventInput::FIELDS, null);
            $area = $request->query('bereich');
            $data['calendar_area_id'] = is_string($area) ? $area : null;
        }

        return $this->form(null, $data);
    }

    public function edit(CalendarEvent $event): Response
    {
        $event->load(['participations', 'tasks', 'participants']);

        return $this->form($event, EventInput::fromEvent($event));
    }

    public function store(Request $request): RedirectResponse
    {
        $event = $this->writer->create(EventInput::validate($request->all()));

        return redirect()->route('events.show', $event)->with('status', 'Termin angelegt.');
    }

    public function update(Request $request, CalendarEvent $event): RedirectResponse
    {
        $data = EventInput::validate($request->all());
        try {
            $event->assertLockVersion($request->integer('lock_version'));
            $this->writer->update($event, $data);
        } catch (StaleModel) {
            throw ValidationException::withMessages(['lock_version' => 'Jemand hat diesen Termin inzwischen geändert. Bitte die Seite neu laden und die Änderung nochmals eingeben.']);
        }

        return redirect()->route('events.show', $event)->with('status', 'Änderungen gespeichert.');
    }

    public function destroy(CalendarEvent $event): RedirectResponse
    {
        $this->writer->delete($event);

        return redirect()->route('calendar.index')->with('status', 'Termin in den Papierkorb gelegt. Er bleibt dort '.config('planner.trash_days').' Tage.');
    }

    public function trash(): Response
    {
        return Inertia::render('events/trash', [
            'days' => config('planner.trash_days'),
            'events' => CalendarEvent::onlyTrashed()->with('area')->orderByDesc('deleted_at')->limit(200)->get()->map(fn (CalendarEvent $e): array => [
                'id' => $e->id, 'title' => $e->title, 'area' => $e->area->name, 'rule' => $e->schedule()->describe(), 'deleted_on' => CalendarReader::localDate($e->deleted_at),
            ])->all(),
        ]);
    }

    public function restore(string $event): RedirectResponse
    {
        $model = CalendarEvent::onlyTrashed()->findOrFail($event);
        $this->writer->restore($model);

        return redirect()->route('events.show', $model)->with('status', 'Termin wiederhergestellt.');
    }

    public function complete(Request $request, CalendarEvent $event): RedirectResponse
    {
        $data = $request->validate([
            'occurrence_on' => ['required', 'date_format:Y-m-d'],
            'calendar_event_task_id' => ['nullable', 'uuid'],
            'done' => ['required', 'boolean'],
        ]);
        $this->writer->complete($event, $data['occurrence_on'], $data['calendar_event_task_id'] ?? null, (bool) $data['done']);

        return back();
    }

    /** Vorschau der Zeitregel im Formular: Regel in Worten und die nächsten Vorkommen. */
    public function preview(Request $request): JsonResponse
    {
        try {
            $schedule = new Schedule(
                TimeRule::from((array) $request->input('time_rule')),
                $request->filled('only_year') ? $request->integer('only_year') : null,
                $request->filled('every_years') ? $request->integer('every_years') : null,
                $request->filled('cycle_start_year') ? $request->integer('cycle_start_year') : null,
                HolidayRule::tryFrom((string) $request->string('holiday_rule')),
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage(), 'description' => null, 'occurrences' => []]);
        }
        $today = CalendarReader::today();
        // mehrjährige Termine können erst in vielen Jahren wieder kommen
        $years = $schedule->rule->isYearly() ? 20 : ($schedule->rule->isSeries() ? 1 : 3);
        $occurrences = array_slice($this->reader->calculator()->between($schedule, $today, Dates::addDays($today, 366 * $years)), 0, 4);

        return response()->json([
            'message' => $occurrences === [] ? ($schedule->rule->isYearly() ? 'Diese Regel ergibt ab heute keinen Termin.' : 'Ab heute kein Termin. Ist das passende Schuljahr mit Ferien und Semestern erfasst?') : null,
            'description' => $schedule->describe(),
            'occurrences' => array_map(fn ($o): array => ['planned_on' => $o->plannedOn, 'starts_on' => $o->startsOn, 'ends_on' => $o->endsOn, 'note' => $o->note], $occurrences),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    private function form(?CalendarEvent $event, array $data): Response
    {
        $keep = [$data['calendar_area_id'], $data['calendar_source_id'], ...array_column($data['roles'], 'calendar_role_id')];
        // Kataloge «Zeitpunkte» und «Intervalle» steuern die Auswahl (PL5); die gewählte Regel bleibt wählbar
        $terms = CalendarTerm::query()->with('period')->whereNotNull('rule_key')->where('is_active', true)->orderBy('position')->get();
        $options = function (string $type, array $known, ?string $current) use ($terms): array {
            $rows = $terms->where('term_type', $type)->filter(fn (CalendarTerm $t): bool => $t->rule_key !== null && isset($known[$t->rule_key]))
                ->map(fn (CalendarTerm $t): array => ['key' => $t->rule_key, 'name' => $t->name, 'description' => $t->description, 'period' => $t->period?->name])->values()->all();
            if ($rows === []) {
                return array_map(fn (string $key): array => ['key' => $key, 'name' => $known[$key], 'description' => null, 'period' => null], array_keys($known));
            }
            if ($current !== null && isset($known[$current]) && ! in_array($current, array_column($rows, 'key'), true)) {
                $rows[] = ['key' => $current, 'name' => $known[$current].' (nicht mehr aktiv)', 'description' => null, 'period' => null];
            }

            return $rows;
        };

        return Inertia::render('events/form', [
            'event' => $event === null ? null : ['id' => $event->id, 'title' => $event->title, 'lock_version' => $event->lock_version],
            'data' => $data,
            'catalogs' => CalendarPresenter::catalogs($keep),
            'types' => EventType::options(),
            'participant_types' => ParticipantType::options(),
            'rule_types' => $options('interval', TimeRule::TYPES, $data['time_rule']['type'] ?? null),
            'anchors' => $options('anchor', TimeRule::ANCHORS, $data['time_rule']['anchor'] ?? null),
        ]);
    }
}
