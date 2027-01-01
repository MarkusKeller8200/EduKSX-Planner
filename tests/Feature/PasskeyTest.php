<?php

namespace Tests\Feature;

use App\Models\User;
use Closure;
use Database\Factories\UserFactory;
use EduKSX\Core\Auth\Passkeys;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

/** Passkeys (KONZEPT-ANMELDUNG §3a): Schranken des Moduls, Protokoll; Sonderfälle der Signatur testet eduksx/core. */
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

    public function test_log_entries_name_the_organization(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $sign = $this->device($user);
        $this->post('/anmelden/passkey', ['response' => $sign($this->postJson('/anmelden/passkey/optionen')->json('challenge'))])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('security_events', ['action' => 'login.succeeded', 'organization_id' => $user->organization_id]);
        $this->post('/abmelden');

        $user->refresh()->forceFill(['disabled_at' => now()])->save();
        $this->post('/anmelden/passkey', ['response' => $sign($this->postJson('/anmelden/passkey/optionen')->json('challenge'))])->assertSessionHasErrors('passkey');
        $this->assertGuest();
        $this->assertDatabaseHas('security_events', ['action' => 'login.failed', 'organization_id' => $user->organization_id]);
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

    /**
     * Gerät mit erfundenem Schlüssel (ES256), das eine Anmeldung unterschreibt
     *
     * @return Closure(string): string Aufgabe des Servers → Antwort des Browsers
     */
    private function device(User $user): Closure
    {
        $b64 = fn (string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $this->assertNotFalse($key);
        $point = openssl_pkey_get_details($key)['ec'] ?? [];
        $cose = "\xa5\x01\x02\x03\x26\x20\x01\x21\x58\x20".str_pad($point['x'], 32, "\0", STR_PAD_LEFT)."\x22\x58\x20".str_pad($point['y'], 32, "\0", STR_PAD_LEFT);
        [$credential, $handle] = [$b64(random_bytes(32)), $b64(random_bytes(32))];
        DB::table(Passkeys::TABLE)->where('id', $this->passkey($user))->update(['credential_id' => $credential, 'user_handle' => $handle, 'public_key' => $b64($cose)]);
        $counter = 0;

        return function (string $challenge) use ($b64, $key, $credential, $handle, &$counter): string {
            $url = (string) config('app.url');
            $client = json_encode(['type' => 'webauthn.get', 'challenge' => $challenge, 'origin' => $url, 'crossOrigin' => false], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $data = hash('sha256', (string) parse_url($url, PHP_URL_HOST), true)."\x05".pack('N', ++$counter);
            openssl_sign($data.hash('sha256', $client, true), $signature, $key, OPENSSL_ALGO_SHA256);

            return json_encode(['id' => $credential, 'rawId' => $credential, 'type' => 'public-key', 'clientExtensionResults' => (object) [], 'response' => [
                'clientDataJSON' => $b64($client), 'authenticatorData' => $b64($data), 'signature' => $b64($signature), 'userHandle' => $handle,
            ]], JSON_THROW_ON_ERROR);
        };
    }

    private function passkey(User $user): string
    {
        $id = (string) Str::uuid7();
        DB::table(Passkeys::TABLE)->insert(['id' => $id, 'account_id' => $user->id, 'user_handle' => Str::random(32), 'credential_id' => Str::random(32), 'public_key' => 'erfunden', 'backup_eligible' => false, 'label' => 'Laptop', 'created_on' => '2026-12-24']);

        return $id;
    }
}
