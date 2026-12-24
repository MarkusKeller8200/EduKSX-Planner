<?php

namespace App\Http\Controllers;

use App\Models\User;
use EduKSX\Core\Auth\LocalLogin;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Auth\PasswordRules;
use EduKSX\Core\Data\Actor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Eigenes Konto: Angaben ansehen, Passwort ändern, Passkeys führen. */
class AccountController extends Controller
{
    public function show(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('account', [
            'email' => $user->email, 'must_change' => $user->must_change_password,
            'passkeys' => Passkeys::available() ? Passkeys::forOwner($user->id) : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordRules::rule(true)],
        ], ['current_password.current_password' => 'Das bisherige Passwort stimmt nicht.'], ['current_password' => 'Bisheriges Passwort', 'password' => 'Neues Passwort']);
        /** @var User $user */
        $user = $request->user();
        DB::transaction(function () use ($user, $data, $request): void {
            $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
            // andere Sitzungen dieses Kontos beenden
            DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
            LocalLogin::log('password.changed', $user->organization_id, new Actor('user', $user->id));
        });
        $request->session()->regenerate();

        return redirect()->route('home')->with('status', 'Passwort geändert.');
    }
}
