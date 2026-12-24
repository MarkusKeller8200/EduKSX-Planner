<?php

namespace Tests\Feature;

use App\Auth\TwoFactor;
use App\Models\CalendarEvent;
use App\Models\CalendarSubscription;
use App\Models\User;
use App\Support\Organization;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Page;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Anmeldung, Rechte je Rolle und Trennung der Organisationen. */
final class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('')]);
    }

    public function test_first_sign_in_sets_up_the_second_factor_and_a_new_password(): void
    {
        $user = User::factory()->role('admin')->create();
        $user->forceFill(['must_change_password' => true])->save();

        $this->get('/')->assertRedirect('/anmelden');
        $this->post('/anmelden', ['email' => strtoupper($user->email), 'password' => UserFactory::PASSWORD])->assertRedirect('/anmelden/einrichten');
        $this->assertGuest();
        $secret = '';
        $this->get('/anmelden/einrichten')->assertOk()->assertInertia(function (Page $page) use (&$secret): void {
            $secret = str_replace(' ', '', (string) $page->component('auth/two-factor-setup')->toArray()['props']['secret']);
        });
        $this->post('/anmelden/einrichten', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/anmelden/einrichten', ['code' => Totp::code($secret, time())])->assertRedirect('/konto/codes');
        $this->assertAuthenticatedAs($user);

        $this->get('/konto/codes')->assertInertia(fn (Page $page) => $page->component('auth/recovery-codes')->has('codes', 8));
        $this->get('/konto/codes')->assertRedirect('/');           // nur einmal
        $this->get('/kalender')->assertRedirect('/konto');         // zuerst ein eigenes Passwort
        $this->put('/konto/passwort', ['current_password' => 'falsch', 'password' => 'Neues-Passwort-2027-x', 'password_confirmation' => 'Neues-Passwort-2027-x'])->assertSessionHasErrors('current_password');
        $this->put('/konto/passwort', ['current_password' => UserFactory::PASSWORD, 'password' => 'Neues-Passwort-2027-x', 'password_confirmation' => 'Neues-Passwort-2027-x'])->assertSessionHasNoErrors()->assertRedirect('/');
        $this->get('/kalender')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseHas('security_events', ['action' => 'mfa.enabled']);
        $this->assertDatabaseHas('security_events', ['action' => 'password.changed']);
    }

    public function test_sign_in_with_code_and_with_recovery_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD])->assertRedirect('/anmelden/code');
        $code = Totp::code((string) $user->two_factor_secret, time());
        $this->post('/anmelden/code', ['code' => $code])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/abmelden')->assertRedirect('/anmelden');

        // derselbe Code gilt kein zweites Mal
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD]);
        $this->post('/anmelden/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_password_and_unknown_account_look_the_same_and_are_limited(): void
    {
        $user = User::factory()->create();
        $disabled = User::factory()->create();
        $disabled->forceFill(['disabled_at' => now()])->save();
        foreach ([[$user->email, 'falsch'], ['niemand@schule.example', 'falsch'], [$disabled->email, UserFactory::PASSWORD]] as [$email, $password]) {
            $this->post('/anmelden', ['email' => $email, 'password' => $password])->assertSessionHasErrors(['email' => 'E-Mail oder Passwort stimmt nicht.']);
        }
        for ($i = 0; $i < 10; $i++) {
            $this->post('/anmelden', ['email' => $user->email, 'password' => 'falsch']);
        }
        $this->post('/anmelden', ['email' => $user->email, 'password' => UserFactory::PASSWORD])->assertSessionHasErrors('email');
        $this->assertStringContainsString('Zu viele Versuche', (string) session('errors')?->first('email'));
        $this->assertGuest();
    }

    public function test_session_without_second_factor_is_not_enough(): void
    {
        $this->actingAs(User::factory()->withTwoFactor()->create());
        $this->get('/kalender')->assertRedirect();
        $this->assertNotSame(200, $this->get('/kalender')->getStatusCode());
        $this->withSession([TwoFactor::SESSION_CONFIRMED => now()->getTimestamp()]);
    }

    public function test_disabled_account_loses_its_session(): void
    {
        $user = $this->signIn('reader');
        $this->get('/kalender')->assertOk();
        $user->forceFill(['disabled_at' => now()])->save();
        $this->get('/kalender')->assertRedirect('/anmelden');
    }

    /** @return array<string, array{string, array<string, int>}> */
    public static function roles(): array
    {
        return [
            'Lesen' => ['reader', ['/' => 200, '/kalender' => 200, '/schuljahre' => 200, '/abos' => 200, '/termine/neu' => 403, '/termine/papierkorb' => 403, '/schuljahre/neu' => 403, '/admin/kataloge' => 403, '/admin/benutzer' => 403, '/admin/servicekonten' => 403, '/admin/einstellungen' => 403]],
            'Bearbeiten' => ['editor', ['/kalender' => 200, '/termine/neu' => 200, '/termine/papierkorb' => 200, '/schuljahre/neu' => 200, '/admin/kataloge' => 403, '/admin/benutzer' => 403, '/admin/einstellungen' => 403]],
            'Administration' => ['admin', ['/termine/neu' => 200, '/admin/kataloge' => 200, '/admin/kataloge/intervalle' => 200, '/admin/kataloge/quatsch' => 404, '/admin/benutzer' => 200, '/admin/servicekonten' => 200, '/admin/einstellungen' => 200]],
        ];
    }

    /** @param  array<string, int>  $pages */
    #[DataProvider('roles')]
    public function test_pages_by_role(string $role, array $pages): void
    {
        $this->signIn($role);
        foreach ($pages as $path => $status) {
            $this->assertSame($status, $this->get($path)->getStatusCode(), $path);
        }
    }

    public function test_reader_cannot_change_anything(): void
    {
        $this->signIn('reader');
        $event = CalendarEvent::factory()->create();
        $this->post('/termine', [])->assertForbidden();
        $this->put("/termine/{$event->id}", [])->assertForbidden();
        $this->delete("/termine/{$event->id}")->assertForbidden();
        $this->post("/termine/{$event->id}/erledigt", ['occurrence_on' => '2027-01-01', 'done' => true])->assertForbidden();
        $this->post('/schuljahre', [])->assertForbidden();
        $this->post('/admin/benutzer', [])->assertForbidden();
        $this->put('/admin/einstellungen', [])->assertForbidden();
    }

    /** Jede Adresse ausser der ausdrücklich öffentlichen verlangt eine Anmeldung. */
    public function test_every_other_page_requires_a_sign_in(): void
    {
        $public = ['up', 'ready', 'health', 'robots.txt', 'sitemap.xml', 'llms.txt', 'version.json', 'anmelden', 'ical', 'hilfe', 'datenschutz', 'barrierefreiheit', 'ki-hinweise', 'entwickler', 'rechtliches', 'impressum', 'versionen', 'lizenzen', 'api/docs', 'openapi', 'sitemap', 'storage', 'security.txt', '.well-known', '{fallbackPlaceholder}'];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (array_filter($public, fn (string $p): bool => $uri === $p || str_starts_with($uri, $p.'/')) !== []) {
                continue;
            }
            $middleware = implode(' ', $route->gatherMiddleware());
            $this->assertMatchesRegularExpression('/\bauth\b|service-token|signature|eduksx/i', $middleware, "{$uri} ist ohne Schutz erreichbar.");
        }
    }

    public function test_other_organizations_are_invisible(): void
    {
        [$event, $token] = Organization::run(self::OTHER_ORGANIZATION, function (): array {
            $user = User::factory()->create();
            CalendarSubscription::query()->create(['name' => 'Fremd', 'token_hash' => hash('sha256', str_repeat('ab', 24))])->forceFill(['created_by_id' => $user->id])->save();

            return [CalendarEvent::factory()->create(['title' => 'Fremder Termin']), str_repeat('ab', 24)];
        });
        $this->get("/ical/{$token}.ics")->assertOk()->assertSee('Fremder Termin');
        $this->signIn('admin');
        $this->get("/termine/{$event->id}")->assertNotFound();
        $this->put("/termine/{$event->id}", [])->assertNotFound();
        $this->get('/kalender?ansicht=liste')->assertInertia(fn (Page $page) => $page->has('items', 0)->has('catalogs.areas', 0));
        $this->get('/admin/benutzer')->assertInertia(fn (Page $page) => $page->has('users', 1));
        $this->getJson("/api/v1/org/calendar-events/{$event->id}", $this->serviceToken('planner:calendar.read'))->assertNotFound();
    }
}
