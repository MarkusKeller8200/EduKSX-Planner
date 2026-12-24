<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Passkeys (KONZEPT-ANMELDUNG §3a): Schranken des Moduls; die Prüfung der Signatur testet eduksx/core. */
final class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_in_reveals_no_account(): void
    {
        $this->passkey(User::factory()->withTwoFactor()->create());
        $this->get('/anmelden')->assertInertia(fn (Page $page) => $page->where('passkeys', true));
        $this->postJson('/anmelden/passkey/optionen')->assertOk()->assertJsonPath('userVerification', 'required')->assertJsonMissingPath('allowCredentials.0');
        $this->post('/anmelden/passkey', ['response' => '{}'])->assertSessionHasErrors('passkey');
        $this->assertGuest();
        $this->assertDatabaseHas('security_events', ['action' => 'login.failed']);

        config(['eduksx.auth.local' => false]);
        $this->postJson('/anmelden/passkey/optionen')->assertNotFound();
    }

    public function test_attempts_are_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/anmelden/passkey/optionen')->assertOk();
        }
        $this->postJson('/anmelden/passkey/optionen')->assertTooManyRequests();
    }

    public function test_setup_needs_the_password(): void
    {
        $user = $this->signIn('reader');
        $this->postJson('/konto/passkeys/optionen', ['password' => 'falsch'])->assertJsonValidationErrors('password');
        $this->postJson('/konto/passkeys/optionen', ['password' => UserFactory::PASSWORD])->assertOk()
            ->assertJsonPath('user.name', $user->email)->assertJsonPath('attestation', 'none');
        $this->post('/konto/passkeys', ['label' => 'Laptop', 'response' => '{}'])->assertSessionHasErrors('label');
        $this->assertSame(0, Passkeys::count($user->id));
    }

    public function test_only_the_owner_sees_and_removes_a_passkey(): void
    {
        $other = User::factory()->withTwoFactor()->create();
        $foreign = $this->passkey($other);
        $user = $this->signIn();
        $own = $this->passkey($user);
        $this->get('/konto')->assertInertia(fn (Page $page) => $page->has('passkeys', 1)->where('passkeys.0.id', $own));
        $this->delete("/konto/passkeys/{$foreign}")->assertNotFound();
        $this->delete("/konto/passkeys/{$own}")->assertSessionHasNoErrors();
        $this->assertSame([0, 1], [Passkeys::count($user->id), Passkeys::count($other->id)]);

        $this->post("/admin/benutzer/{$other->id}/zuruecksetzen")->assertSessionHasNoErrors();
        $this->assertSame(0, Passkeys::count($other->id), 'Zurücksetzen entfernt auch die Passkeys');
    }

    private function passkey(User $user): string
    {
        $id = (string) Str::uuid7();
        DB::table(Passkeys::TABLE)->insert(['id' => $id, 'account_id' => $user->id, 'user_handle' => Str::random(32), 'credential_id' => Str::random(32), 'public_key' => 'erfunden', 'backup_eligible' => false, 'label' => 'Laptop', 'created_on' => '2026-12-24']);

        return $id;
    }
}
