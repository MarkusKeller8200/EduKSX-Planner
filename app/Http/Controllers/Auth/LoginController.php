<?php

namespace App\Http\Controllers\Auth;

use App\Auth\TwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\LoginThrottle;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Anmeldung mit lokalem Konto: Schritt 1 Passwort, Schritt 2 Code bzw. beim ersten Mal die Einrichtung
 * (TwoFactorController); mit Passkey beides in einem (PasskeyController). Versuche begrenzt, Texte generisch, Ereignisse im Sicherheitsprotokoll (nur IDs). Keine
 * Registrierung und kein Zurücksetzen per Mail: Konten legt die Administration oder planner:konto-anlegen an.
 */
class LoginController extends Controller
{
    public function create(): Response
    {
        Inertia::clearHistory();   // auch wenn die Sitzung von aussen endete

        return Inertia::render('auth/login', ['enabled' => (bool) config('eduksx.auth.local'), 'passkeys' => Passkeys::available()]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless((bool) config('eduksx.auth.local'), 404);
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:254'],
            'password' => ['required', 'string', 'max:'.PasswordRules::MAX],
        ]);
        $email = Str::lower(trim((string) $data['email']));
        $address = $request->ip();

        $wait = LoginThrottle::blockedFor($email, $address);
        if ($wait > 0) {
            LocalLogin::log('login.locked', Organization::id(), null, ['wait_seconds' => $wait]);

            throw ValidationException::withMessages(['email' => "Zu viele Versuche. Bitte in {$wait} Sekunden nochmals."]);
        }

        $user = User::query()->where('email', $email)->first();
        // auch ohne Konto ein Hash-Vergleich, damit die Antwortzeit nichts über Konten verrät
        $passwordOk = Hash::check((string) $data['password'], $user->password ?? self::dummyHash());
        if ($user === null || ! $passwordOk || ! $user->isActive()) {
            LoginThrottle::hit($email, $address);
            LocalLogin::log('login.failed', Organization::id(), $user !== null ? new Actor('user', $user->id) : null, ['step' => 'password']);

            throw ValidationException::withMessages(['email' => 'E-Mail oder Passwort stimmt nicht.']);
        }
        LoginThrottle::clear($email, $address);

        $request->session()->regenerate();
        $request->session()->put([TwoFactor::SESSION_PENDING_ID => $user->id, TwoFactor::SESSION_PENDING_AT => now()->getTimestamp()]);

        // Zweiter Faktor ist Pflicht: eingerichtet → Code abfragen, sonst zuerst einrichten
        return $user->hasTwoFactor()
            ? redirect()->route('login.code')
            : redirect()->route('two-factor.setup');
    }

    /** Zwischengespeichert: Ein neuer Hash je Anfrage würde die Antwort ohne Konto messbar verlangsamen. */
    private static function dummyHash(): string
    {
        return Cache::rememberForever('login.vergleich.'.config('hashing.bcrypt.rounds'), fn (): string => Hash::make(bin2hex(random_bytes(16))));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();
        if ($user instanceof User) {
            LocalLogin::log('session.logout', $user->organization_id, new Actor('user', $user->id));
        }

        return redirect()->route('login')->with('status', 'Sie sind abgemeldet.');
    }
}
