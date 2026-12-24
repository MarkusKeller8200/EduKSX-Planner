<?php

namespace App\Http\Controllers\Api;

use App\Calendar\CalendarFilter;
use App\Calendar\CalendarItem;
use App\Calendar\CalendarReader;
use App\Calendar\EventInput;
use App\Calendar\EventType;
use App\Calendar\EventWriter;
use App\Calendar\IcsExport;
use App\Http\Controllers\Controller;
use App\Models\CalendarEvent;
use App\Support\PlannerSettings;
use EduKSX\Core\Http\CursorPagination;
use EduKSX\Core\Http\ETag;
use EduKSX\Core\Settings\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Termine und Vorkommen für andere Module (PLN-F-10), geschützt mit dem Token eines Servicekontos. */
class EventController extends Controller
{
    use ReadsPeriod;

    private const RELATIONS = ['participations', 'tasks', 'participants'];

    public function __construct(private readonly CalendarReader $reader, private readonly EventWriter $writer) {}

    public function index(Request $request): JsonResponse
    {
        $page = CursorPagination::paginate($this->reader->query($this->filter($request))->with(self::RELATIONS), $request, ['title', 'created_at', 'updated_at'], 'id', fn (CalendarEvent $e): array => self::resource($e));

        return response()->json($page, headers: ETag::privateHeaders());
    }

    public function show(CalendarEvent $calendarEvent): JsonResponse
    {
        return $this->respond($calendarEvent);
    }

    public function store(Request $request): JsonResponse
    {
        $event = $this->writer->create(EventInput::validate($request->json()->all()));

        return $this->respond($event, 201)->header('Location', route('api.calendar-events.show', $event, false));
    }

    /** Teilweise Änderung: fehlende Felder bleiben, `roles`, `tasks` und `participants` gelten als ganze Liste. */
    public function update(Request $request, CalendarEvent $calendarEvent): JsonResponse
    {
        ETag::requireMatch($request, $calendarEvent);
        $calendarEvent->load(self::RELATIONS);
        $changes = array_intersect_key($request->json()->all(), array_flip([...EventInput::FIELDS, 'roles', 'tasks', 'participants']));

        return $this->respond($this->writer->update($calendarEvent, EventInput::validate($changes + EventInput::fromEvent($calendarEvent))));
    }

    public function destroy(Request $request, CalendarEvent $calendarEvent): Response
    {
        ETag::requireMatch($request, $calendarEvent);
        $this->writer->delete($calendarEvent);

        return response()->noContent();
    }

    public function occurrences(Request $request): JsonResponse
    {
        [$from, $until] = $this->requirePeriod($request, 400);
        $items = $this->reader->items($this->reader->events($this->filter($request)), $from, $until, onlyOpen: $request->boolean('only_open'));

        return response()->json(['data' => array_map(self::occurrence(...), $items), 'meta' => ['from' => $from, 'until' => $until, 'count' => count($items)]], headers: ETag::privateHeaders());
    }

    public function export(Request $request, Settings $settings): Response
    {
        [$from, $until] = $this->requirePeriod($request, 800);
        $items = $this->reader->items($this->reader->events($this->filter($request)), $from, $until);

        return response(IcsExport::render($items, $settings->string(PlannerSettings::SCHOOL_NAME)), 200, ['Content-Type' => 'text/calendar; charset=utf-8'] + ETag::privateHeaders());
    }

    public function complete(Request $request, CalendarEvent $calendarEvent): Response
    {
        return $this->mark($request->json()->all(), $calendarEvent, true);
    }

    public function reopen(Request $request, CalendarEvent $calendarEvent): Response
    {
        return $this->mark($request->query(), $calendarEvent, false);
    }

    /** @param  array<array-key, mixed>  $input */
    private function mark(array $input, CalendarEvent $event, bool $done): Response
    {
        $data = validator($input, ['occurrence_on' => ['required', 'date_format:Y-m-d'], 'calendar_event_task_id' => ['nullable', 'uuid']])->validate();
        $this->writer->complete($event, $data['occurrence_on'], $data['calendar_event_task_id'] ?? null, $done);

        return response()->noContent();
    }

    private function filter(Request $request): CalendarFilter
    {
        $data = $request->validate([
            'calendar_area_id' => ['nullable', 'uuid'], 'calendar_role_id' => ['nullable', 'uuid'], 'calendar_source_id' => ['nullable', 'uuid'],
            'event_type' => ['nullable', Rule::enum(EventType::class)], 'only_open' => ['nullable', 'in:0,1,true,false'],
        ]);

        return new CalendarFilter($data['calendar_area_id'] ?? null, $data['calendar_role_id'] ?? null, $data['calendar_source_id'] ?? null, isset($data['event_type']) ? EventType::from($data['event_type']) : null);
    }

    private function respond(CalendarEvent $event, int $status = 200): JsonResponse
    {
        return ETag::withModel(response()->json(['data' => self::resource($event->load(self::RELATIONS))], $status, ETag::privateHeaders()), $event);
    }

    /** @return array<string, mixed> */
    private static function resource(CalendarEvent $event): array
    {
        return ['id' => $event->id] + EventInput::fromEvent($event) + [
            'rule_text' => $event->schedule()->describe(),
            'created_at' => $event->created_at?->toIso8601ZuluString(),
            'updated_at' => $event->updated_at?->toIso8601ZuluString(),
            'lock_version' => $event->lock_version,
        ];
    }

    /** @return array<string, mixed> */
    private static function occurrence(CalendarItem $item): array
    {
        return [
            'calendar_event_id' => $item->event->id,
            'occurrence_on' => $item->occurrence->plannedOn,
            'starts_on' => $item->occurrence->startsOn,
            'ends_on' => $item->occurrence->endsOn,
            'starts_at' => $item->event->starts_at,
            'ends_at' => $item->event->ends_at,
            'event_type' => $item->event->event_type->value,
            'title' => $item->event->title,
            'calendar_area_id' => $item->event->calendar_area_id,
            'flow_template_code' => $item->event->flow_template_code,
            'section' => $item->occurrence->note,
            'status' => $item->status->value,
            'completed_on' => $item->completedOn,
        ];
    }
}
