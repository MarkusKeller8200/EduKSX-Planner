<?php

namespace Tests\Feature;

use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use App\Models\ExternalDeadline;
use App\Models\OutboxEvent;
use App\Models\SchoolYear;
use App\Outbox\Outbox;
use App\Support\Organization;
use EduKSX\Core\Events\Signer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-02-01 09:00:00');
    }

    public function test_events_are_created_changed_and_deleted_with_etag(): void
    {
        $headers = $this->serviceToken('planner:calendar.read', 'planner:calendar.write');
        $area = CalendarArea::factory()->create();
        $created = $this->postJson('/api/v1/org/calendar-events', ['event_type' => 'task', 'title' => 'Bestellen', 'calendar_area_id' => $area->id, 'time_rule' => ['type' => 'date', 'date' => '03-01'], 'tasks' => [['title' => 'Offerte']]], $headers)
            ->assertCreated()->assertJsonPath('data.rule_text', 'jährlich, am 01.03.')->assertJsonPath('data.lock_version', 1);
        $url = (string) $created->headers->get('Location');
        $etag = (string) $created->headers->get('ETag');
        $this->getJson($url, $headers)->assertOk()->assertHeader('ETag', $etag);

        $this->patchJson($url, ['title' => 'Material bestellen'], $headers)->assertStatus(428);
        $changed = $this->patchJson($url, ['title' => 'Material bestellen'], $headers + ['If-Match' => $etag])->assertOk()->assertJsonPath('data.title', 'Material bestellen')->assertJsonCount(1, 'data.tasks');
        $this->patchJson($url, ['title' => 'Zu spät'], $headers + ['If-Match' => $etag])->assertStatus(412)->assertHeader('Content-Type', 'application/problem+json');
        $this->patchJson($url, ['title' => ''], $headers + ['If-Match' => (string) $changed->headers->get('ETag')])->assertStatus(422)->assertHeader('Content-Type', 'application/problem+json');
        $this->deleteJson($url, [], $headers + ['If-Match' => (string) $changed->headers->get('ETag')])->assertNoContent();
        $this->getJson($url, $headers)->assertNotFound();
        $this->assertSame(['planner.calendar_event.created', 'planner.calendar_event.updated', 'planner.calendar_event.deleted'], OutboxEvent::query()->orderBy('id')->pluck('type')->all());
    }

    public function test_every_scope_covers_only_its_own_endpoints(): void
    {
        $event = CalendarEvent::factory()->create();
        $calls = [
            'planner:calendar.read' => ['GET', '/api/v1/org/calendar-events'],
            'planner:calendar.write' => ['DELETE', "/api/v1/org/calendar-events/{$event->id}"],
            'planner:completions.write' => ['PUT', "/api/v1/org/calendar-events/{$event->id}/completion"],
            'planner:deadlines.write' => ['PUT', '/api/v1/org/external-deadlines/flow/a1'],
        ];
        foreach ($calls as $scope => $_) {
            $headers = $this->serviceToken($scope);
            foreach ($calls as $needed => [$method, $url]) {
                $status = $this->json($method, $url, [], $headers)->getStatusCode();
                $scope === $needed ? $this->assertNotSame(403, $status, "{$scope} {$url}") : $this->assertSame(403, $status, "{$scope} {$url}");
            }
        }
        $this->getJson('/api/v1/org/calendar-events')->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
    }

    public function test_occurrences_completion_and_export(): void
    {
        $headers = $this->serviceToken('planner:calendar.read', 'planner:completions.write');
        $event = CalendarEvent::factory()->rule(['type' => 'date', 'date' => '02-15'])->create(['title' => 'Budget; Teil 1, Entwurf']);
        $period = 'from=2027-01-01&until=2027-12-31';
        $this->getJson("/api/v1/org/calendar-occurrences?{$period}", $headers)->assertOk()->assertJsonPath('meta.count', 1)->assertJsonPath('data.0.occurrence_on', '2027-02-15')->assertJsonPath('data.0.status', 'soon');
        $this->putJson("/api/v1/org/calendar-events/{$event->id}/completion", ['occurrence_on' => '2027-02-15'], $headers)->assertNoContent();
        $this->getJson("/api/v1/org/calendar-occurrences?{$period}", $headers)->assertJsonPath('data.0.status', 'done')->assertJsonPath('data.0.completed_on', '2027-02-01');
        $this->getJson("/api/v1/org/calendar-occurrences?{$period}&only_open=1", $headers)->assertJsonPath('meta.count', 0);
        $this->deleteJson("/api/v1/org/calendar-events/{$event->id}/completion?occurrence_on=2027-02-15", [], $headers)->assertNoContent();
        $this->getJson("/api/v1/org/calendar-occurrences?{$period}", $headers)->assertJsonPath('data.0.status', 'soon');
        $this->getJson('/api/v1/org/calendar-occurrences', $headers)->assertStatus(422);
        $this->getJson('/api/v1/org/calendar-occurrences?from=2020-01-01&until=2027-12-31', $headers)->assertStatus(422);

        $ics = $this->get("/api/v1/org/calendar-events/export?{$period}", $headers)->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $this->assertStringContainsString("DTSTART;VALUE=DATE:20270215\r\nDTEND;VALUE=DATE:20270216", (string) $ics);
        $this->assertStringContainsString('Budget\; Teil 1\, Entwurf', (string) $ics);
        foreach (explode("\r\n", (string) $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }
    }

    public function test_school_calendar_for_other_modules(): void
    {
        SchoolYear::factory()->create();
        $headers = $this->serviceToken('planner:calendar.read');
        $this->getJson('/api/v1/org/school-years', $headers)->assertOk()->assertJsonPath('data.0.name', '2026/27');
        $this->getJson('/api/v1/org/school-holidays?from=2027-01-01&until=2027-12-31', $headers)->assertOk();
        $this->getJson('/api/v1/org/school-days?from=2027-02-15&until=2027-02-28', $headers)->assertOk();
        $this->getJson('/api/v1/org/calendar-catalogs', $headers)->assertOk();
    }

    public function test_deadlines_of_other_modules(): void
    {
        $headers = $this->serviceToken('planner:deadlines.write', 'planner:calendar.read');
        $url = '/api/v1/org/external-deadlines/flow/schritt-1';
        $data = ['title' => 'Vertrag prüfen', 'due_on' => '2027-02-10', 'status' => 'open'];
        $this->putJson($url, $data, $headers)->assertCreated();
        $this->putJson($url, ['status' => 'done'] + $data, $headers)->assertOk()->assertJsonPath('data.status', 'done');
        $this->assertSame(1, ExternalDeadline::query()->count());
        $this->putJson($url, ['calendar_event_id' => (string) Str::uuid7()] + $data, $headers)->assertStatus(422);
        $this->getJson('/api/v1/org/external-deadlines?module=flow', $headers)->assertJsonCount(1, 'data');
        $this->deleteJson($url, [], $headers)->assertNoContent();
        $this->deleteJson($url, [], $headers)->assertNotFound();
    }

    public function test_outbox_is_signed_ordered_and_retried(): void
    {
        config(['outbox.target_url' => 'https://plattform.example/ereignisse', 'outbox.signing_keys' => [str_repeat('k', 40)]]);
        $id = (string) Str::uuid7();
        DB::transaction(function () use ($id): void {
            Outbox::record('planner.calendar_event.created', Organization::id(), $id, ['calendar_event_id' => $id]);
            Outbox::record('planner.calendar_event.updated', Organization::id(), $id, ['calendar_event_id' => $id]);
        });
        $answers = [500, 200, 200];
        $sent = [];
        Http::fake(function (Request $request) use (&$answers, &$sent) {
            $sent[] = $request->data()['type'];
            $this->assertTrue($request->hasHeader(Signer::HEADER));

            return Http::response('', array_shift($answers));
        });
        $this->artisan('planner:ereignisse-zustellen');
        $this->assertSame(['planner.calendar_event.created'], $sent, 'das spätere wartet');
        $this->artisan('planner:ereignisse-zustellen');
        $this->assertCount(1, $sent, 'erst nach der Wartezeit');
        $this->travel(2)->minutes();
        $this->artisan('planner:ereignisse-zustellen');
        $this->assertSame(['planner.calendar_event.created', 'planner.calendar_event.created', 'planner.calendar_event.updated'], $sent);
        $this->assertSame(0, OutboxEvent::query()->whereNull('delivered_at')->count());
    }

    public function test_every_described_endpoint_exists_and_is_described(): void
    {
        /** @var array{paths: array<string, array<string, mixed>>} $spec */
        $spec = json_decode((string) file_get_contents(base_path('openapi/planner-v1.json')), true);
        $described = [];
        foreach ($spec['paths'] as $path => $operations) {
            foreach (array_intersect(array_keys($operations), ['get', 'post', 'put', 'patch', 'delete']) as $method) {
                $described[] = strtoupper($method).' '.preg_replace('/\{[^}]+\}/', '{}', ltrim(preg_replace('#^/v1#', '', $path) ?? '', '/'));
            }
        }
        $routes = [];
        foreach (app('router')->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'api/v1/org/')) {
                $routes[] = $route->methods()[0].' '.preg_replace('/\{[^}]+\}/', '{}', substr($route->uri(), 7));
            }
        }
        $this->assertEqualsCanonicalizing($routes, array_values(array_filter($described, fn (string $d): bool => str_contains($d, ' org/'))));
    }
}
