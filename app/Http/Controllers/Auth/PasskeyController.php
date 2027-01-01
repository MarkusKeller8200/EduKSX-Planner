<?php

namespace App\Http\Controllers\Auth;

use App\Auth\SignIn;
use App\Http\Controllers\Controller;
use App\Models\User;
use EduKSX\Core\Auth\PasskeyFailed;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\OrganizationContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Passkeys (KONZEPT-ANMELDUNG §3a, PK1–PK8) mit den Bausteinen von eduksx/core: Anmeldung ohne Passwort und Code,
 * Einrichten und Entfernen im eigenen Konto. Freiwillig und zusätzlich zum zweiten Faktor; Einträge im
 * Sicherheitsprotokoll schreibt der Core.
 */
class PasskeyController extends Controller
{
    /** Höchstlänge der Antwort des Browsers */
    private const RESPONSE = ['required', 'string', 'max:20000'];

    public function loginOptions(Request $request): JsonResponse
    {
        self::ensureLocalLogin();

        return response()->json(Passkeys::loginOptions($request));
    }

    public function login(Request $request): RedirectResponse
    {
        self::ensureLocalLogin();
        $data = $request->validate(['response' => self::RESPONSE]);
        $user = null;
        try {
            Passkeys::login($request, (string) $data['response'], function (string $id) use (&$user): bool {
                $user = User::query()->find($id);
                OrganizationContext::set($user?->organization_id);   // der Core schreibt sie in den Protokolleintrag

                return $user !== null && $user->isActive() && $user->hasTwoFactor();
            });
        } catch (PasskeyFailed) {
            throw ValidationException::withMessages(['passkey' => (string) __('eduksx::auth.passkey_failed')]);
        }
        /** @var User $user geprüft in Passkeys::login() */

        return SignIn::complete($request, $user);
    }

    /** Einrichten verlangt das Passwort: Eine offen gelassene Sitzung genügt nicht für einen dauerhaften Zugang. */
    public function options(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'current_password:web']], ['password.current_password' => 'Das Passwort stimmt nicht.'], ['password' => 'Passwort']);
        /** @var User $user */
        $user = $request->user();

        return response()->json(Passkeys::registrationOptions($request, $user->id, $user->email));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:'.Passkeys::LABEL_MAX], 'response' => self::RESPONSE], attributes: ['label' => 'Bezeichnung']);
        /** @var User $user */
        $user = $request->user();
        try {
            Passkeys::register($request, $user->id, (string) $data['response'], (string) $data['label']);
        } catch (PasskeyFailed $e) {
            throw ValidationException::withMessages(['label' => match ($e->reason) {
                'already_registered' => 'Dieser Passkey ist schon eingerichtet.',
                'label' => 'Bitte eine kurze Bezeichnung ohne Sonderzeichen wählen.',
                default => 'Der Passkey liess sich nicht einrichten. Bitte nochmals versuchen.',
            }]);
        }

        return redirect()->route('account.show')->with('status', 'Passkey eingerichtet. Ab jetzt können Sie sich damit anmelden.');
    }

    public function destroy(Request $request, string $passkey): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        try {
            Passkeys::remove($user->id, $passkey, secondFactorRequired: true, otherFactor: $user->hasTwoFactor());
        } catch (PasskeyFailed) {
            abort(404);
        }

        return redirect()->route('account.show')->with('status', 'Passkey entfernt. Löschen Sie ihn auch auf dem Gerät.');
    }

    private static function ensureLocalLogin(): void
    {
        abort_unless((bool) config('eduksx.auth.local') && Passkeys::available(), 404);
    }
}
