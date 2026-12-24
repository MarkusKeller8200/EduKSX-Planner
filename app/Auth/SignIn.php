<?php

namespace App\Auth;

use App\Calendar\CalendarReader;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Anmeldung abschliessen, nachdem beide Faktoren geprüft sind (Code oder Passkey). */
final class SignIn
{
    public static function complete(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget([TwoFactor::SESSION_PENDING_ID, TwoFactor::SESSION_PENDING_AT]);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(TwoFactor::SESSION_CONFIRMED, now()->getTimestamp());
        $user->forceFill(['last_login_on' => CalendarReader::today()])->save();

        return redirect()->intended(route('home'));
    }
}
