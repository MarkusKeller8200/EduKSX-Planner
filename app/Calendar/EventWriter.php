<?php

namespace App\Calendar;

use App\Models\CalendarCompletion;
use App\Models\CalendarEvent;
use App\Models\CalendarEventTask;
use App\Outbox\Outbox;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Schreibt Termine mit Beteiligung, Teilaufgaben und Teilnehmenden in einer Transaktion samt Ereignis. */
final class EventWriter
{
    public function __construct(private readonly CalendarReader $reader) {}

    /** @param  array<string, mixed>  $data  aus EventInput::validate() */
    public function create(array $data): CalendarEvent
    {
        return DB::transaction(function () use ($data): CalendarEvent {
            $event = CalendarEvent::query()->create(array_intersect_key($data, array_flip(EventInput::FIELDS)));
            $this->relations($event, $data);
            Outbox::record('planner.calendar_event.created', $event->organization_id, $event->id, ['calendar_event_id' => $event->id]);

            return $event;
        });
    }

    /** @param  array<string, mixed>  $data */
    public function update(CalendarEvent $event, array $data): CalendarEvent
    {
        return DB::transaction(function () use ($event, $data): CalendarEvent {
            $event->fill(array_intersect_key($data, array_flip(EventInput::FIELDS)));
            // auch wenn nur Beteiligung oder Teilaufgaben ändern, gilt ein neuer Stand (ETag, gleichzeitige Bearbeitung)
            $event->updated_at = now()->max($event->updated_at?->copy()->addSecond());
            $event->save();
            $this->relations($event, $data);
            Outbox::record('planner.calendar_event.updated', $event->organization_id, $event->id, ['calendar_event_id' => $event->id]);

            return $event->unsetRelations();
        });
    }

    public function delete(CalendarEvent $event): void
    {
        DB::transaction(function () use ($event): void {
            $event->delete();
            Outbox::record('planner.calendar_event.deleted', $event->organization_id, $event->id, ['calendar_event_id' => $event->id]);
        });
    }

    public function restore(CalendarEvent $event): void
    {
        DB::transaction(function () use ($event): void {
            $event->deleted_by_id = null;
            $event->restore();
            Outbox::record('planner.calendar_event.created', $event->organization_id, $event->id, ['calendar_event_id' => $event->id]);
        });
    }

    /** Vorkommen oder Teilaufgabe als erledigt vermerken bzw. den Vermerk entfernen; mehrfach ohne Wirkung. */
    public function complete(CalendarEvent $event, string $occurrenceOn, ?string $taskId, bool $done): void
    {
        if ($taskId !== null && ! CalendarEventTask::query()->where('calendar_event_id', $event->id)->whereKey($taskId)->exists()) {
            throw ValidationException::withMessages(['calendar_event_task_id' => 'Diese Teilaufgabe gehört nicht zum Termin.']);
        }
        if ($done && $this->reader->calculator()->find($event->schedule(), $occurrenceOn) === null) {
            throw ValidationException::withMessages(['occurrence_on' => 'An diesem Tag gibt es kein Vorkommen des Termins.']);
        }
        DB::transaction(function () use ($event, $occurrenceOn, $taskId, $done): void {
            // sperrt gleichzeitige Vermerke am selben Termin
            CalendarEvent::query()->whereKey($event->id)->lockForUpdate()->first();
            $existing = CalendarCompletion::query()->where('calendar_event_id', $event->id)->where('occurrence_on', $occurrenceOn)->where('calendar_event_task_id', $taskId)->first();
            if (($existing !== null) === $done) {
                return;
            }
            if ($existing !== null) {
                $existing->delete();
            } else {
                CalendarCompletion::query()->create([
                    'calendar_event_id' => $event->id, 'occurrence_on' => $occurrenceOn, 'calendar_event_task_id' => $taskId, 'completed_on' => CalendarReader::today(),
                ]);
            }
            Outbox::record('planner.calendar_completion.'.($done ? 'created' : 'deleted'), $event->organization_id, $event->id, [
                'calendar_event_id' => $event->id, 'calendar_event_task_id' => $taskId, 'occurrence_on' => $occurrenceOn,
            ]);
        });
    }

    /** @param  array<string, mixed>  $data */
    private function relations(CalendarEvent $event, array $data): void
    {
        if (is_array($data['roles'] ?? null)) {
            $wanted = [];
            foreach ($data['roles'] as $role) {
                $values = [];
                foreach (EventInput::PARTICIPATION as $letter => $column) {
                    $values[$column] = in_array($letter, $role['participation'], true);
                }
                $wanted[$role['calendar_role_id']] = $values;
            }
            foreach ($event->participations()->get() as $row) {
                if (! isset($wanted[$row->calendar_role_id])) {
                    $row->delete();

                    continue;
                }
                $row->fill($wanted[$row->calendar_role_id])->save();
                unset($wanted[$row->calendar_role_id]);
            }
            foreach ($wanted as $roleId => $values) {
                $event->participations()->create($values + ['calendar_role_id' => $roleId, 'created_by_id' => Auth::id()]);
            }
        }
        if (is_array($data['tasks'] ?? null)) {
            // bestehende Teilaufgaben behalten ihre ID, damit die Vermerke früherer Vorkommen bleiben
            $existing = $event->tasks()->get()->keyBy('id');
            foreach (array_values($data['tasks']) as $position => $task) {
                $row = isset($task['id']) ? $existing->pull($task['id']) : null;
                if ($row !== null) {
                    $row->fill(['title' => $task['title'], 'position' => $position])->save();
                } else {
                    $event->tasks()->create(['title' => $task['title'], 'position' => $position]);
                }
            }
            $existing->each(fn (CalendarEventTask $task) => $task->delete());
        }
        if (is_array($data['participants'] ?? null)) {
            $existing = $event->participants()->get()->keyBy(fn ($p): string => $p->participant_type->value.'|'.$p->label);
            foreach ($data['participants'] as $participant) {
                $row = $existing->pull($participant['participant_type'].'|'.$participant['label']);
                if ($row !== null) {
                    $row->fill(['platform_id' => $participant['platform_id'] ?? null])->save();
                } else {
                    $event->participants()->create($participant);
                }
            }
            $existing->each(fn ($participant) => $participant->delete());
        }
    }
}
