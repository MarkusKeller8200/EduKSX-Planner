<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\CalendarRole;
use App\Models\CalendarSubscription;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Schuljahre (PLN-F-04) und Kalender-Abos (PLN-F-07). */
final class SchoolYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_year_is_created_changed_and_deleted(): void
    {
        $this->signIn('editor');
        $this->post('/schuljahre', $this->input())->assertSessionHasNoErrors();
        $year = SchoolYear::query()->with('holidays')->sole();
        $this->assertCount(2, $year->holidays);
        $this->get("/schuljahre/{$year->id}")->assertInertia(fn (Page $page) => $page->component('school-years/show', false)->where('check.hints', fn ($hints): bool => count($hints) > 0));
        $this->assertDatabaseHas('outbox_events', ['type' => 'planner.school_year.created', 'subject_id' => $year->id]);

        $data = $this->input(['lock_version' => $year->lock_version, 'holidays' => [['id' => $year->holidays[0]?->id, 'name' => 'Herbst', 'holiday_type' => 'holidays', 'anchor' => 'autumn_holidays', 'valid_from' => '2027-10-11', 'valid_until' => '2027-10-22']]]);
        $this->put("/schuljahre/{$year->id}", $data)->assertSessionHasNoErrors();
        $this->assertSame(['Herbst'], $year->holidays()->pluck('name')->all());
        $this->put("/schuljahre/{$year->id}", $data)->assertSessionHasErrors('lock_version');
        $this->delete("/schuljahre/{$year->id}")->assertRedirect('/schuljahre');
        $this->assertModelMissing($year);
    }

    public function test_input_is_checked(): void
    {
        SchoolYear::factory()->create();   // 2026/27
        $this->signIn('editor');
        $this->post('/schuljahre', $this->input(['name' => '2026/27']))->assertSessionHasErrors('name');
        $this->post('/schuljahre', $this->input(['starts_on' => '2027-07-01']))->assertSessionHasErrors('starts_on');
        $this->post('/schuljahre', $this->input(['ends_on' => '2029-07-14']))->assertSessionHasErrors('ends_on');
        $this->post('/schuljahre', $this->input(['second_semester_starts_on' => '2028-01-01']))->assertSessionHasErrors('second_semester_starts_on');
        $holiday = ['id' => null, 'name' => 'x', 'holiday_type' => 'holidays', 'anchor' => null, 'valid_from' => '2027-10-20', 'valid_until' => '2027-10-10'];
        $this->post('/schuljahre', $this->input(['holidays' => [$holiday]]))->assertSessionHasErrors(['holidays.0.valid_until' => 'Der letzte Tag liegt vor dem ersten.']);
        $this->assertSame(1, SchoolYear::query()->count());
    }

    public function test_new_year_is_proposed_from_the_last_one(): void
    {
        $last = SchoolYear::factory()->create();
        $this->signIn('editor');
        $this->get('/schuljahre/neu')->assertInertia(fn (Page $page) => $page->component('school-years/form', false)->where('data.name', '2027/28')->where('copied_from', '2026/27')
            ->where('data.starts_on', $last->starts_on->addDays(364)->toDateString()));
    }

    public function test_subscription_delivers_the_events_of_a_role_until_it_ends(): void
    {
        $user = $this->signIn('reader');
        $role = CalendarRole::factory()->create();
        CalendarEvent::factory()->rule(['type' => 'monthly', 'day' => 'last'])->create(['title' => 'Meiner'])->participations()->create(['calendar_role_id' => $role->id, 'executes' => true]);
        CalendarEvent::factory()->rule(['type' => 'monthly', 'day' => 'last'])->create(['title' => 'Anderer']);
        $this->post('/abos', ['name' => 'Handy', 'calendar_role_id' => $role->id])->assertRedirect('/abos');
        $url = '';
        $this->get('/abos')->assertInertia(function (Page $page) use (&$url): void {
            $url = (string) $page->component('subscriptions/index', false)->has('subscriptions', 1)->toArray()['props']['new_url'];
        });
        $this->get('/abos')->assertInertia(fn (Page $page) => $page->where('new_url', null));
        $this->assertDatabaseMissing('calendar_subscriptions', ['token_hash' => basename($url, '.ics')]);
        $this->post('/abmelden');

        $this->get($url)->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->assertSee('Meiner')->assertDontSee('Anderer')->assertCookieMissing((string) config('session.cookie'));
        $user->forceFill(['disabled_at' => now()])->save();
        $this->get($url)->assertNotFound();
        $user->forceFill(['disabled_at' => null])->save();

        $this->signIn('reader');   // fremdes Abo
        $id = CalendarSubscription::query()->sole()->id;
        $this->delete("/abos/{$id}")->assertNotFound();
        $this->actingAs($user)->delete("/abos/{$id}")->assertRedirect('/abos');
        $this->get($url)->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function input(array $changes = []): array
    {
        return $changes + [
            'name' => '2027/28', 'starts_on' => '2027-08-16', 'ends_on' => '2028-07-14', 'changeover_on' => '2027-08-01', 'first_semester_ends_on' => '2028-02-04', 'second_semester_starts_on' => '2028-02-07',
            'second_trimester_starts_on' => null, 'third_trimester_starts_on' => null,
            'holidays' => [
                ['id' => null, 'name' => 'Herbstferien', 'holiday_type' => 'holidays', 'anchor' => 'autumn_holidays', 'valid_from' => '2027-10-11', 'valid_until' => '2027-10-22'],
                ['id' => null, 'name' => 'Weihnachtsferien', 'holiday_type' => 'holidays', 'anchor' => 'christmas_holidays', 'valid_from' => '2027-12-24', 'valid_until' => '2028-01-07'],
            ],
        ];
    }
}
