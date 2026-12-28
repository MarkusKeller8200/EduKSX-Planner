<?php

namespace Tests\Feature;

use App\Calendar\CatalogDefaults;
use App\Models\CalendarArea;
use App\Models\CalendarEvent;
use App\Models\CalendarTerm;
use App\Models\User;
use App\Support\PlannerSettings;
use EduKSX\Core\Service\ServiceAccount;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

final class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_account_gets_an_initial_password_once(): void
    {
        $this->signIn();
        $this->post('/admin/benutzer', ['name' => 'Neue Person', 'email' => ' Neu@Schule.example ', 'role' => 'editor'])->assertSessionHasNoErrors();
        $user = User::query()->where('email', 'neu@schule.example')->sole();
        $this->assertTrue($user->must_change_password);
        $this->get('/admin/benutzer')->assertInertia(fn (Page $page) => $page->where('initial.name', 'Neue Person')->has('initial.password'));
        $this->get('/admin/benutzer')->assertInertia(fn (Page $page) => $page->where('initial', null));
        $this->post('/admin/benutzer', ['name' => 'Doppelt', 'email' => 'neu@schule.example', 'role' => 'editor'])->assertSessionHasErrors('email');
    }

    public function test_last_administration_stays(): void
    {
        $admin = $this->signIn();
        $this->put("/admin/benutzer/{$admin->id}", ['role' => 'reader', 'active' => true])->assertSessionHasErrors('role');
        $this->put("/admin/benutzer/{$admin->id}", ['role' => 'admin', 'active' => false])->assertSessionHasErrors('role');
        $this->post("/admin/benutzer/{$admin->id}/zuruecksetzen")->assertSessionHasErrors('user');
        $other = User::factory()->role('admin')->withTwoFactor()->create();
        $this->put("/admin/benutzer/{$other->id}", ['role' => 'editor', 'active' => true])->assertSessionHasNoErrors();
        $this->assertSame('editor', $other->fresh()?->role);
        $this->post("/admin/benutzer/{$other->id}/zuruecksetzen")->assertSessionHasNoErrors();
        $this->assertFalse($other->fresh()?->hasTwoFactor());
        $this->assertDatabaseHas('security_events', ['action' => 'account.reset']);
    }

    public function test_catalogs(): void
    {
        $this->signIn();
        CatalogDefaults::install();
        $before = CalendarTerm::query()->count();
        CatalogDefaults::install();
        $this->assertSame($before, CalendarTerm::query()->count(), 'mehrfach ohne Wirkung');

        $data = ['code' => 'NEU', 'name' => 'Neuer Bereich', 'description' => null, 'color' => 'teal', 'position' => 90, 'is_active' => true];
        $this->post('/admin/kataloge/bereiche', $data)->assertSessionHasNoErrors();
        $this->post('/admin/kataloge/bereiche', $data)->assertSessionHasErrors(['code' => 'Dieses Kürzel gibt es schon.']);
        $area = CalendarArea::query()->where('code', 'NEU')->sole();
        $this->put("/admin/kataloge/bereiche/{$area->id}", ['name' => 'Anders', 'lock_version' => $area->lock_version] + $data)->assertSessionHasNoErrors();
        $this->put("/admin/kataloge/bereiche/{$area->id}", ['name' => 'Zu spät', 'lock_version' => 1] + $data)->assertSessionHasErrors('name');
        CalendarEvent::factory()->create(['calendar_area_id' => $area->id]);
        $this->delete("/admin/kataloge/bereiche/{$area->id}")->assertSessionHasErrors('delete');
        CalendarEvent::query()->forceDelete();
        $this->delete("/admin/kataloge/bereiche/{$area->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($area);

        // Zeitpunkte und Intervalle sind mit der Berechnung verbunden: weder neue noch gelöschte
        $this->post('/admin/kataloge/intervalle', $data)->assertNotFound();
        $term = CalendarTerm::query()->where('term_type', 'interval')->firstOrFail();
        $this->delete("/admin/kataloge/intervalle/{$term->id}")->assertNotFound();
        $this->put("/admin/kataloge/intervalle/{$term->id}", ['code' => $term->code, 'name' => 'Umbenannt', 'color' => 'sky', 'position' => 1, 'is_active' => false, 'lock_version' => $term->lock_version, 'rule_key' => 'gehackt'])->assertSessionHasNoErrors();
        $this->assertSame($term->rule_key, $term->fresh()?->rule_key);
        $this->get('/termine/neu')->assertInertia(fn (Page $page) => $page->where('rule_types', fn ($types): bool => ! collect($types)->contains('key', $term->rule_key)));
    }

    public function test_settings(): void
    {
        $this->signIn();
        // als Liste, nicht als Objekt: sonst bleibt die Seite leer (#22)
        $this->get('/admin/einstellungen')->assertInertia(fn (Page $page) => $page->component('admin/settings')->where('settings', fn ($settings): bool => array_is_list(collect($settings)->all()) && count($settings) === count(PlannerSettings::EDITABLE)));
        $this->put('/admin/einstellungen', ['values' => [PlannerSettings::SCHOOL_NAME => 'Schule Beispiel', PlannerSettings::UPCOMING_DAYS => 10, 'fremd' => 1]])->assertSessionHasNoErrors();
        $this->assertSame(10, app(Settings::class)->int(PlannerSettings::UPCOMING_DAYS));
        $this->get('/')->assertInertia(fn (Page $page) => $page->where('school', 'Schule Beispiel')->where('days', 10));
        $this->put('/admin/einstellungen', ['values' => [PlannerSettings::UPCOMING_DAYS => 0]])->assertSessionHasErrors('values.'.PlannerSettings::UPCOMING_DAYS);
        $this->get('/hilfe')->assertInertia(fn (Page $page) => $page->where('school', 'Schule Beispiel'));
        $this->post('/abmelden');
        $this->get('/hilfe')->assertInertia(fn (Page $page) => $page->where('school', null)->where('auth', null));
    }

    public function test_service_account_and_token(): void
    {
        $this->signIn();
        $this->post('/admin/servicekonten', ['name' => 'Ablauf-Modul', 'purpose' => 'Fristen melden', 'scopes' => ['planner:calendar.read']])->assertSessionHasNoErrors();
        $account = ServiceAccount::query()->sole();
        $this->post("/admin/servicekonten/{$account->id}/tokens", ['name' => 'Betrieb', 'days' => 90])->assertSessionHasNoErrors();
        $value = '';
        $this->get('/admin/servicekonten')->assertInertia(function (Page $page) use (&$value): void {
            $value = (string) $page->has('accounts.0.tokens', 1)->toArray()['props']['new_token']['value'];
        });
        $headers = ['Authorization' => 'Bearer '.$value];
        $this->getJson('/api/v1/org/calendar-events', $headers)->assertOk();
        $this->putJson('/api/v1/org/external-deadlines/flow/x', [], $headers)->assertForbidden();
        $this->put("/admin/servicekonten/{$account->id}", ['active' => false]);
        $this->getJson('/api/v1/org/calendar-events', $headers)->assertUnauthorized();
        $this->put("/admin/servicekonten/{$account->id}", ['active' => true]);
        $this->delete('/admin/servicekonten/tokens/'.$account->tokens()->sole()->id)->assertSessionHasNoErrors();
        $this->getJson('/api/v1/org/calendar-events', $headers)->assertUnauthorized();
    }

    public function test_commands(): void
    {
        $this->artisan('planner:konto-anlegen', ['email' => 'leitung@schule.example', 'name' => 'Leitung'])->expectsOutputToContain('Startpasswort')->assertSuccessful();
        $this->artisan('planner:konto-anlegen', ['email' => 'andere@schule.example', 'name' => 'Andere', '--falls-keines' => true])->expectsOutputToContain('besteht schon')->assertSuccessful();
        $this->artisan('planner:konto-anlegen', ['email' => 'leitung@schule.example', 'name' => 'Leitung'])->assertFailed();
        $this->assertSame(1, User::query()->count());
        $this->artisan('planner:demo')->assertSuccessful();
        $count = CalendarEvent::query()->count();
        $this->assertGreaterThan(20, $count);
        $this->artisan('planner:demo')->assertSuccessful();
        $this->assertSame($count, CalendarEvent::query()->count());
    }
}
