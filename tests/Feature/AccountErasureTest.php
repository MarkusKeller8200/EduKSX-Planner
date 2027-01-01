<?php

namespace Tests\Feature;

use App\Models\CalendarEvent;
use App\Models\CalendarSubscription;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Service\ServiceAccountResponsibleLost;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Konten löschen: zuerst vorläufig, nach der Frist oder auf Gesuch endgültig (DB-Standard B3, B9). */
final class AccountErasureTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleted_account_is_locked_and_can_be_restored(): void
    {
        $admin = $this->signIn();
        $user = User::factory()->withTwoFactor()->create();
        $this->delete("/admin/benutzer/{$user->id}")->assertSessionHasNoErrors();
        $this->assertSoftDeleted($user);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_by_id' => $admin->id]);
        $this->get('/admin/benutzer')->assertInertia(fn (Page $page) => $page->has('users', 1)->where('trash.0.id', $user->id));
        $this->post('/admin/benutzer', ['name' => 'Neu', 'email' => $user->email, 'role' => 'reader'])->assertSessionHasErrors('email');

        $this->post("/admin/benutzer/{$user->id}/wiederherstellen")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null, 'deleted_by_id' => null]);
        $this->delete("/admin/benutzer/{$admin->id}")->assertSessionHasErrors('user');
        $this->delete("/admin/benutzer/{$user->id}/endgueltig")->assertNotFound();   // nur aus dem Papierkorb
    }

    public function test_account_disappears_after_the_period_without_leaving_a_reference(): void
    {
        $user = $this->signIn('editor');
        $event = CalendarEvent::factory()->create();
        $this->post('/abos', ['name' => 'Handy'])->assertSessionHasNoErrors();
        DB::table('service_accounts')->insert(['id' => (string) Str::uuid7(), 'organization_id' => $user->organization_id, 'name' => 'Test', 'purpose' => 'Test', 'responsible_user_id' => $user->id, 'scopes' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->assertSame($user->id, $event->getAttribute('created_by_id'));
        $user->delete();

        $this->travel(29)->days();
        $this->artisan('planner:aufraeumen')->assertSuccessful();
        $this->assertSoftDeleted($user);
        $this->travel(2)->days();
        $this->artisan('planner:aufraeumen')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertSame(0, CalendarSubscription::query()->count());
        $this->assertDatabaseHas('calendar_events', ['id' => $event->id, 'created_by_id' => null, 'updated_by_id' => null]);
        $this->assertNoReference($user->id);
    }

    public function test_request_of_the_person_erases_at_once(): void
    {
        config(['eduksx.erasure.key' => base64_encode(random_bytes(32)), 'eduksx.erasure.path' => $path = sys_get_temp_dir().'/'.uniqid('register')]);
        $this->signIn();
        $user = User::factory()->withTwoFactor()->create();
        $this->put("/admin/benutzer/{$user->id}", ['role' => 'editor', 'active' => true]);
        $this->delete("/admin/benutzer/{$user->id}");
        $this->delete("/admin/benutzer/{$user->id}/endgueltig")->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('security_events', ['action' => 'security_log.forgotten']);
        $this->artisan('planner:aufraeumen');
        $this->assertNoReference($user->id);

        // Das Löschregister entfernt das Konto auch aus einer zurückgespielten Sicherung
        $this->assertTrue(ErasureRegister::enabled());
        $this->assertNotSame([], glob($path.'/*'));
        File::deleteDirectory($path);
    }

    public function test_service_account_without_responsible_person_is_reported(): void
    {
        $user = $this->signIn();
        $this->post('/admin/servicekonten', ['name' => 'Ablauf-Modul', 'purpose' => 'Fristen melden', 'scopes' => ['planner:calendar.read']])->assertSessionHasNoErrors();
        $account = (string) DB::table('service_accounts')->value('id');
        $this->signIn();
        $this->get('/admin/servicekonten')->assertInertia(fn (Page $page) => $page->where('accounts.0.without_responsible', false));

        Event::fake([ServiceAccountResponsibleLost::class]);
        $this->delete("/admin/benutzer/{$user->id}")->assertSessionHasNoErrors();
        $this->delete("/admin/benutzer/{$user->id}/endgueltig")->assertSessionHasNoErrors();

        Event::assertDispatched(ServiceAccountResponsibleLost::class, fn (ServiceAccountResponsibleLost $event): bool => $event->serviceAccountId === $account);
        $this->assertDatabaseHas('service_account_audit', ['service_account_id' => $account, 'action' => 'service.responsible_deleted']);
        $this->artisan('planner:aufraeumen');
        $this->assertNoReference($user->id);
        $this->assertContains('service_accounts', (array) config('eduksx.system.checks'));
        $this->get('/admin/servicekonten')->assertInertia(fn (Page $page) => $page->where('accounts.0.active', true)->where('accounts.0.without_responsible', true));

        $this->put("/admin/servicekonten/{$account}", ['active' => false])->assertSessionHasNoErrors();
        $this->get('/admin/servicekonten')->assertInertia(fn (Page $page) => $page->where('accounts.0.without_responsible', false));
    }

    public function test_other_organization_is_out_of_reach(): void
    {
        $own = Organization::id();
        Organization::set(self::OTHER_ORGANIZATION);
        $other = User::factory()->create();
        $other->delete();
        Organization::set($own);
        $this->signIn();
        $this->post("/admin/benutzer/{$other->id}/wiederherstellen")->assertNotFound();
        $this->delete("/admin/benutzer/{$other->id}/endgueltig")->assertNotFound();
    }

    /** Keine Spalte einer Tabelle nennt das Konto noch. */
    private function assertNoReference(string $id): void
    {
        $columns = DB::select("select table_name, column_name from information_schema.columns where table_schema = 'planner' and table_name <> 'service_accounts' and data_type in ('uuid', 'text', 'character varying', 'json', 'jsonb')");
        $this->assertGreaterThan(100, count($columns));
        foreach ($columns as $column) {
            $found = DB::table($column->table_name)->whereRaw("cast(\"{$column->column_name}\" as text) like ?", ["%{$id}%"])->count();
            $this->assertSame(0, $found, "{$column->table_name}.{$column->column_name}");
        }
        $this->assertDatabaseMissing('service_accounts', ['responsible_user_id' => $id]);
    }
}
