<?php

namespace Tests\Feature;

use App\Http\Controllers\InfoController;
use App\Support\PlannerSettings;
use EduKSX\Core\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

final class InfoPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_without_sign_in(): void
    {
        foreach (['hilfe', 'datenschutz', 'barrierefreiheit', 'ki-hinweise', 'entwickler', 'rechtliches', 'impressum', 'versionen', 'lizenzen', 'sitemap'] as $page) {
            $this->get("/{$page}")->assertOk()->assertInertia(fn (Page $p) => $p->component("info/{$page}")->where('auth', null)->has('footer.version'));
        }
        $this->get('/api/docs')->assertOk()->assertInertia(fn (Page $p) => $p->component('info/api')->has('spec.endpoints'));
        $this->getJson('/openapi/planner-v1.json')->assertOk()->assertJsonPath('openapi', fn (string $v): bool => str_starts_with($v, '3.'));
    }

    /** Impressum und Adressen der Fusszeile kommen aus den Einstellungen der Instanz (MV8). */
    public function test_imprint_and_footer_links_come_from_the_settings(): void
    {
        $this->get('/impressum')->assertInertia(fn (Page $p) => $p->where('operator', ['name' => '', 'address' => '', 'contact' => '', 'privacy' => ''])->where('footer.sponsorUrl', 'https://ko-fi.com/markussxch'));

        app(Settings::class)->set([PlannerSettings::OPERATOR['name'] => 'Schule Beispiel'], null);
        config(['planner.footer.sponsor' => '', 'planner.footer.project_page' => '']);
        $this->get('/impressum')->assertInertia(fn (Page $p) => $p->where('operator.name', 'Schule Beispiel')->where('footer.sponsorUrl', null)->where('footer.projectPageUrl', null));
    }

    public function test_not_found_page_does_not_repeat_the_address(): void
    {
        $this->get('/gibt-es-nicht-geheim')->assertNotFound()->assertInertia(fn (Page $p) => $p->component('fehler')->where('status', 404));
        $this->getJson('/api/v1/gibt-es-nicht')->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
        $this->get('/ical/'.str_repeat('0', 48).'.ics')->assertNotFound();
    }

    public function test_changelog_becomes_release_notes(): void
    {
        $releases = InfoController::releases("# Änderungen\n\n## [Unveröffentlicht]\n\n### Neu\n\n- **Eins** mit [Link](https://x.example)\n  zweite Zeile\n- Zwei\n\n## [0.1.0] – 2027-01-01\n\n- Drei\n");
        $this->assertSame('Unveröffentlicht', $releases[0]['version']);
        $this->assertSame(['Eins mit Link zweite Zeile', 'Zwei'], $releases[0]['sections'][0]['entries']);
        $this->assertSame(['0.1.0', '2027-01-01'], [$releases[1]['version'], $releases[1]['date']]);
        $this->assertSame(['Drei'], $releases[1]['sections'][0]['entries']);
    }

    /** Jede verwendete Prüfregel hat eine deutsche Meldung. */
    public function test_validation_messages_are_complete(): void
    {
        $messages = require lang_path('de/validation.php');
        $files = [...glob(app_path('Http/Controllers/*.php')) ?: [], ...glob(app_path('Http/Controllers/*/*.php')) ?: [], app_path('Calendar/EventInput.php'), app_path('Calendar/SchoolYearInput.php')];
        $found = 0;
        foreach ($files as $file) {
            preg_match_all("/=> \[((?:'[a-z_]+(?::[^']*)?'(?:, )?)+)/", (string) file_get_contents($file), $lists);
            foreach ($lists[1] as $list) {
                preg_match_all("/'([a-z_]+)(?::[^']*)?'/", $list, $rules);
                if (! array_intersect($rules[1], ['required', 'nullable', 'sometimes', 'present'])) {
                    continue;
                }
                foreach (array_diff($rules[1], ['nullable', 'sometimes']) as $rule) {
                    $this->assertArrayHasKey($rule, $messages, basename($file).": {$rule}");
                    $found++;
                }
            }
        }
        $this->assertGreaterThan(60, $found);
    }

    public function test_version_for_the_update_hint(): void
    {
        $this->get('/version.json')->assertOk()->assertJsonStructure(['version', 'stage', 'build'])->assertCookieMissing((string) config('session.cookie'));
    }

    public function test_only_a_proxy_in_the_private_network_may_set_the_client_address(): void
    {
        Route::get('test-ip', fn (Request $request) => $request->ip());
        $this->get('/test-ip', ['REMOTE_ADDR' => '203.0.113.9', 'X-Forwarded-For' => '198.51.100.1'])->assertContent('203.0.113.9');
        $this->get('/test-ip', ['REMOTE_ADDR' => '172.18.0.2', 'X-Forwarded-For' => '198.51.100.1'])->assertContent('198.51.100.1');
    }

    public function test_help_has_every_picture_in_light_and_dark(): void
    {
        $source = (string) file_get_contents(resource_path('js/pages/info/hilfe.tsx'));
        $this->assertGreaterThan(3, preg_match_all('/name="([a-z]+)"\s+height=\{(\d+)\}/', $source, $matches, PREG_SET_ORDER));
        foreach ($matches as [, $name, $height]) {
            foreach ([$name, "{$name}-dunkel"] as $file) {
                [$width, $actual] = (array) getimagesize(public_path("bilder/hilfe/{$file}.webp"));
                $this->assertEqualsWithDelta((int) $height / 1000, $actual / $width, 0.01, $file);
            }
        }
    }
}
