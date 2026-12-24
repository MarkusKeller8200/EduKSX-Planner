<?php

namespace Tests\Feature;

use App\Calendar\CalendarFilter;
use App\Calendar\CalendarItem;
use App\Calendar\CalendarReader;
use App\Calendar\EventType;
use App\Calendar\OccurrenceStatus;
use App\Models\CalendarArea;
use App\Models\CalendarCompletion;
use App\Models\CalendarEvent;
use App\Models\CalendarRole;
use App\Models\OutboxEvent;
use App\Models\SchoolYear;
use App\Support\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

final class CalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-02-01 09:00:00');
    }

    public function test_event_is_created_with_roles_tasks_and_participants(): void
    {
        $user = $this->signIn('editor');
        $data = $this->input(['tasks' => [['title' => 'Unterkunft'], ['title' => 'Eltern informieren']], 'participants' => [['participant_type' => 'class', 'label' => '1a']]]);
        $this->post('/termine', $data)->assertSessionHasNoErrors()->assertRedirect();

        $event = CalendarEvent::query()->with(['participations', 'tasks', 'participants'])->sole();
        $this->assertSame($user->id, $event->getAttribute('created_by_id'));
        $this->assertSame(['A', 'V'], $event->participations->sole()->letters());
        $this->assertSame(['Unterkunft', 'Eltern informieren'], $event->tasks->pluck('title')->all());
        $this->assertSame('1a', $event->participants->sole()->label);
        $outbox = OutboxEvent::query()->sole();
        $this->assertSame('planner.calendar_event.created', $outbox->type);
        $this->assertEqualsCanonicalizing(['organization_id' => Organization::id(), 'calendar_event_id' => $event->id], $outbox->data(), 'nur IDs');
        $this->assertDatabaseHas('data_changes', ['subject_type' => 'calendar_events', 'subject_id' => $event->id, 'action' => 'created']);

        $this->get("/termine/{$event->id}")->assertOk()->assertInertia(fn (Page $page) => $page->component('events/show')->where('event.title', 'Klassenlager')->has('items', 3));
    }

    public function test_update_keeps_task_ids_and_refuses_an_outdated_state(): void
    {
        $this->signIn('editor');
        $this->post('/termine', $this->input(['tasks' => [['title' => 'Eins'], ['title' => 'Zwei']]]));
        $event = CalendarEvent::query()->with('tasks')->sole();
        [$one, $two] = $event->tasks->all();
        $change = $this->input(['lock_version' => 1, 'tasks' => [['id' => $two->id, 'title' => 'Zwei neu'], ['title' => 'Drei']], 'roles' => []]);

        $this->put("/termine/{$event->id}", $change)->assertSessionHasNoErrors()->assertRedirect();
        $event->refresh();
        $this->assertSame(2, $event->lock_version);
        $this->assertSame(['Zwei neu', 'Drei'], $event->tasks()->pluck('title')->all());
        $this->assertTrue($event->tasks()->whereKey($two->id)->exists());
        $this->assertFalse($event->tasks()->whereKey($one->id)->exists());

        $this->put("/termine/{$event->id}", $change)->assertSessionHasErrors('lock_version');
    }

    public function test_input_is_checked(): void
    {
        $this->signIn('editor');
        $foreign = Organization::run(self::OTHER_ORGANIZATION, fn () => CalendarArea::factory()->create()->id);
        $this->post('/termine', $this->input(['calendar_area_id' => $foreign]))->assertSessionHasErrors(['calendar_area_id' => 'Die Auswahl bei «Bereich» gibt es nicht mehr.']);
        $this->post('/termine', $this->input(['time_rule' => ['type' => 'date', 'date' => '02-31']]))->assertSessionHasErrors(['time_rule' => 'Bitte Tag und Monat angeben.']);
        $this->post('/termine', $this->input(['only_year' => 2027, 'every_years' => 2, 'cycle_start_year' => 2027]))->assertSessionHasErrors('only_year');
        $this->post('/termine', $this->input(['time_rule' => ['type' => 'daily'], 'holiday_rule' => 'before']))->assertSessionHasErrors('holiday_rule');
        $this->post('/termine', $this->input(['starts_at' => '10:00', 'ends_at' => '09:00']))->assertSessionHasErrors('ends_at');
        $this->post('/termine', $this->input(['tasks' => [['title' => '']]]))->assertSessionHasErrors(['tasks.0.title' => 'Bitte «Teilaufgabe» angeben.']);
        $this->assertSame(0, CalendarEvent::query()->count());
    }

    public function test_occurrence_and_task_are_completed_separately(): void
    {
        $this->signIn('editor');
        $this->post('/termine', $this->input(['time_rule' => ['type' => 'date', 'date' => '02-15'], 'tasks' => [['title' => 'Eins']]]));
        $event = CalendarEvent::query()->sole();
        $task = $event->tasks()->sole();
        $url = "/termine/{$event->id}/erledigt";

        $this->post($url, ['occurrence_on' => '2027-02-15', 'calendar_event_task_id' => $task->id, 'done' => true])->assertSessionHasNoErrors();
        $this->assertSame([$task->id], $this->item($event)->doneTaskIds);
        $this->assertSame(OccurrenceStatus::Soon, $this->item($event)->status);
        // doppelt senden ist ohne Wirkung
        $this->post($url, ['occurrence_on' => '2027-02-15', 'done' => true]);
        $this->post($url, ['occurrence_on' => '2027-02-15', 'done' => true])->assertSessionHasNoErrors();
        $this->assertSame(2, CalendarCompletion::query()->count());
        $this->assertSame(OccurrenceStatus::Done, $this->item($event)->status);
        $this->assertSame(OccurrenceStatus::Planned, $this->item($event, '2028-01-01', '2028-12-31')->status, 'andere Jahre bleiben offen');
        $this->post($url, ['occurrence_on' => '2027-02-15', 'done' => false]);
        $this->assertSame(OccurrenceStatus::Soon, $this->item($event)->status);

        $this->post($url, ['occurrence_on' => '2027-02-16', 'done' => true])->assertSessionHasErrors('occurrence_on');
        $other = CalendarEvent::factory()->create();
        $this->post("/termine/{$other->id}/erledigt", ['occurrence_on' => '2027-02-15', 'calendar_event_task_id' => $task->id, 'done' => true])->assertSessionHasErrors('calendar_event_task_id');
    }

    public function test_only_tasks_known_before_their_date_become_overdue(): void
    {
        $task = CalendarEvent::factory()->rule(['type' => 'date', 'date' => '02-15'])->create();
        $meeting = CalendarEvent::factory()->rule(['type' => 'date', 'date' => '02-15'])->create(['event_type' => EventType::Meeting]);
        $series = CalendarEvent::factory()->rule(['type' => 'weekly', 'weekday' => 1])->create();
        $this->travelTo('2027-02-20 09:00:00');
        $late = CalendarEvent::factory()->rule(['type' => 'date', 'date' => '02-15'])->create();
        $status = fn (CalendarEvent $event): OccurrenceStatus => $this->item($event, '2027-02-15', '2027-02-15')->status;
        $this->assertSame(OccurrenceStatus::Overdue, $status($task));
        $this->assertSame(OccurrenceStatus::Past, $status($meeting));
        $this->assertSame(OccurrenceStatus::Past, $status($series));
        $this->assertSame(OccurrenceStatus::Past, $status($late));
    }

    public function test_today_follows_zurich_time(): void
    {
        $this->travelTo('2027-06-30 22:30:00');   // UTC; in Zürich schon der 1. Juli
        $this->assertSame('2027-07-01', CalendarReader::today());
    }

    public function test_views_and_filters(): void
    {
        $this->signIn('reader');
        SchoolYear::factory()->create();
        $role = CalendarRole::factory()->create();
        $a = CalendarEvent::factory()->rule(['type' => 'date', 'date' => '02-24'])->create(['title' => 'Stellenplan 100%', 'flow_template_code' => 'plan', 'holiday_rule' => 'before']);
        $a->participations()->create(['calendar_role_id' => $role->id, 'executes' => true]);
        CalendarEvent::factory()->rule(['type' => 'weekly', 'weekday' => 2])->create();
        CalendarEvent::factory()->rule(['type' => 'anchor', 'anchor' => 'school_year_end', 'offset' => 0, 'unit' => 'days'])->create();

        $count = fn (string $query, int $n) => $this->get('/kalender?'.$query)->assertOk()->assertInertia(fn (Page $page) => $page->component('calendar/index')->has('items', $n));
        $count('', 3);                                    // Serie nur einmal
        $count('ansicht=monat&datum=2027-02-10', 5);      // vier Dienstage und der verschobene Stellenplan
        $count('ansicht=woche&datum=2027-02-17', 2);      // verschoben auf Freitag, 19. Februar
        $count('ansicht=woche&datum=2027-02-24', 1);
        $count('ansicht=tag&datum=2027-02-19', 1);
        $count('ansicht=tag&datum=2027-02-20', 0);
        $this->get('/kalender?ansicht=jahr&datum=2027-02-10')->assertInertia(fn (Page $page) => $page->where('period.from', '2026-08-01')->where('period.until', '2027-07-31'));
        $count('ansicht=liste&rolle='.$role->id, 1);
        $count('ansicht=liste&bereich='.$a->calendar_area_id, 1);
        $count('ansicht=quartale&regel=school_year', 1);
        $count('ansicht=liste&ablauf=1', 1);
        $count('ansicht=liste&suche='.urlencode('100%'), 1);
        $count('ansicht=liste&suche='.urlencode('%'), 1);
        $count('ansicht=unbekannt&datum=quatsch&jahr=-1&bereich[]=x&regel=x', 3);
        $this->get('/kalender?ansicht=monat&datum=2027-02-10')->assertInertia(fn (Page $page) => $page->where('period.from', '2027-02-01')->where('period.until', '2027-02-28')->has('marks', 1));
        $this->get('/')->assertOk()->assertInertia(fn (Page $page) => $page->component('start')->where('next_break.label', 'Sportferien'));
    }

    public function test_a_new_event_repeats_yearly_unless_a_day_was_chosen(): void
    {
        $this->signIn('editor');
        $this->get('/termine/neu')->assertInertia(fn (Page $page) => $page->component('events/form')->where('data.only_year', null));
        $this->get('/termine/neu?datum=2027-03-05')->assertInertia(fn (Page $page) => $page->where('data.only_year', 2027)->where('data.time_rule.date', '03-05'));
    }

    public function test_trash_and_restore(): void
    {
        $user = $this->signIn('editor');
        $event = CalendarEvent::factory()->create();
        $this->delete("/termine/{$event->id}")->assertRedirect('/kalender');
        $this->assertSoftDeleted($event);
        $this->assertDatabaseHas('calendar_events', ['id' => $event->id, 'deleted_by_id' => $user->id]);
        $this->get("/termine/{$event->id}")->assertNotFound();
        $this->get('/termine/papierkorb')->assertInertia(fn (Page $page) => $page->has('events', 1));
        $this->post("/termine/{$event->id}/wiederherstellen")->assertRedirect("/termine/{$event->id}");
        $this->assertDatabaseHas('calendar_events', ['id' => $event->id, 'deleted_at' => null, 'deleted_by_id' => null]);

        $this->delete("/termine/{$event->id}");
        $this->travel(29)->days();
        $this->artisan('planner:aufraeumen');
        $this->assertDatabaseHas('calendar_events', ['id' => $event->id]);
        $this->travel(2)->days();
        $this->artisan('planner:aufraeumen');
        $this->assertDatabaseMissing('calendar_events', ['id' => $event->id]);
        $this->assertDatabaseMissing('data_changes', ['subject_id' => $event->id]);   // Historie so lange wie das Objekt
    }

    public function test_preview_explains_the_rule(): void
    {
        $this->signIn('editor');
        $this->postJson('/termine/vorschau', ['time_rule' => ['type' => 'date', 'date' => '02-15']])->assertOk()->assertJsonPath('description', 'jährlich, am 15.02.')->assertJsonPath('occurrences.0.starts_on', '2027-02-15')->assertJsonCount(4, 'occurrences');
        $this->postJson('/termine/vorschau', ['time_rule' => ['type' => 'week', 'week' => 60]])->assertOk()->assertJsonPath('occurrences', [])->assertJsonPath('message', 'Die Kalenderwoche liegt zwischen 1 und 53.');
        $this->postJson('/termine/vorschau', ['time_rule' => ['type' => 'anchor', 'anchor' => 'school_year_end']])->assertOk()->assertJsonPath('occurrences', []);
    }

    /** PLN-NF-01: alle Vorkommen eines Jahres unter 500 ms bei 200 Terminen. */
    public function test_a_year_with_200_events_takes_less_than_500_ms(): void
    {
        SchoolYear::factory()->create();
        $area = CalendarArea::factory()->create();
        $rules = [['type' => 'date', 'date' => '02-15'], ['type' => 'week', 'week' => 22], ['type' => 'anchor', 'anchor' => 'school_year_end', 'offset' => -2, 'unit' => 'months'], ['type' => 'monthly', 'day' => 'last'],
            ['type' => 'weekly', 'weekday' => 2], ['type' => 'school_days'], ['type' => 'section', 'section' => 'semester', 'at' => 'end', 'offset' => 0], ['type' => 'range', 'from' => '11-01', 'until' => '03-31']];
        for ($i = 0; $i < 200; $i++) {
            CalendarEvent::factory()->rule($rules[$i % count($rules)])->create(['calendar_area_id' => $area->id, 'holiday_rule' => $i % 3 === 0 && $rules[$i % count($rules)]['type'] !== 'school_days' ? 'before' : null]);
        }
        $reader = app(CalendarReader::class);
        DB::enableQueryLog();
        $start = hrtime(true);
        $items = $reader->items($reader->events(new CalendarFilter), '2026-08-01', '2027-07-31');
        $milliseconds = (hrtime(true) - $start) / 1e6;
        $this->assertGreaterThan(5000, count($items));
        $this->assertLessThan(500, $milliseconds);
        $this->assertLessThan(12, count(DB::getQueryLog()), 'Zahl der Abfragen hängt nicht von der Zahl der Termine ab.');
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function input(array $changes = []): array
    {
        return $changes + [
            'event_type' => 'special_week', 'title' => 'Klassenlager', 'calendar_area_id' => CalendarArea::factory()->create()->id, 'time_rule' => ['type' => 'week', 'week' => 22],
            'roles' => [['calendar_role_id' => CalendarRole::factory()->create()->id, 'participation' => ['A', 'V']]], 'tasks' => [], 'participants' => [],
        ];
    }

    private function item(CalendarEvent $event, string $from = '2027-01-01', string $until = '2027-12-31'): CalendarItem
    {
        return app(CalendarReader::class)->items([$event->fresh()], $from, $until)[0];
    }
}
