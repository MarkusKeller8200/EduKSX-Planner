<?php

namespace App\Http\Controllers\Admin;

use App\Auth\AccountErasure;
use App\Calendar\CalendarReader;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Auth\Passkeys;
use EduKSX\Core\Data\Actor;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Benutzerverwaltung: Konten anlegen, Rolle ändern, sperren, löschen und den Zugang zurücksetzen. */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/users', [
            'users' => User::query()->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'active' => $u->isActive(), 'two_factor' => $u->hasTwoFactor(),
                'last_login_on' => $u->last_login_on?->toDateString(), 'self' => $u->id === $request->user()?->getAuthIdentifier(),
            ])->all(),
            'trash' => User::onlyTrashed()->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email,
                'erased_on' => CalendarReader::localDate($u->deleted_at?->addDays((int) config('planner.trash_days'))),
            ])->all(),
            'roles' => User::ROLES,
            'initial' => $request->session()->get('initial_password'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        if (User::onlyTrashed()->where('email', $request->input('email'))->exists()) {
            throw ValidationException::withMessages(['email' => 'Mit dieser Adresse besteht ein gelöschtes Konto. Stellen Sie es wieder her oder löschen Sie es endgültig.']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->where('organization_id', Organization::id())],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ], ['email.unique' => 'Mit dieser Adresse besteht schon ein Konto.'], ['name' => 'Name', 'email' => 'E-Mail', 'role' => 'Rolle']);
        $password = self::initialPassword();
        $user = new User($data + ['password' => $password]);
        $user->must_change_password = true;
        $user->save();
        $this->log($request, 'account.created', $user, ['role' => $user->role]);

        return redirect()->route('admin.users.index')->with('initial_password', ['name' => $user->name, 'password' => $password]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))], 'active' => ['required', 'boolean']], attributes: ['role' => 'Rolle']);
        $active = (bool) $data['active'];
        DB::transaction(function () use ($request, $user, $data, $active): void {
            self::keepAdministration($user, $data['role'] === 'admin' && $active);
            if ($user->role !== $data['role']) {
                $this->log($request, 'account.role_changed', $user, ['from' => $user->role, 'to' => $data['role']]);
                $user->role = $data['role'];
            }
            if ($user->isActive() !== $active) {
                $user->disabled_at = $active ? null : now();
                $this->log($request, $active ? 'account.enabled' : 'account.disabled', $user);
            }
            $user->save();
            if (! $active) {
                self::endSessions($user);
            }
        });

        return redirect()->route('admin.users.index')->with('status', "Konto von {$user->name} gespeichert.");
    }

    /** Passwort oder Handy verloren: neues Startpasswort, zweiter Faktor wird neu eingerichtet, Passkeys sind weg. */
    public function reset(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->getAuthIdentifier()) {
            throw ValidationException::withMessages(['user' => 'Das eigene Konto setzt eine andere Person mit der Rolle Administration zurück.']);
        }
        $password = self::initialPassword();
        DB::transaction(function () use ($request, $user, $password): void {
            $user->forceFill([
                'password' => $password, 'must_change_password' => true,
                'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_step' => null,
            ])->save();
            Passkeys::forgetAccount($user->id);
            self::endSessions($user);
            $this->log($request, 'account.reset', $user);
        });

        return redirect()->route('admin.users.index')->with('initial_password', ['name' => $user->name, 'password' => $password]);
    }

    /** Austritt: Die Person ist sofort abgemeldet; endgültig löscht planner:aufraeumen nach der Frist (DB-Standard B3). */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()?->getAuthIdentifier()) {
            throw ValidationException::withMessages(['user' => 'Das eigene Konto löscht eine andere Person mit der Rolle Administration.']);
        }
        DB::transaction(function () use ($request, $user): void {
            self::keepAdministration($user, false);
            $user->delete();
            self::endSessions($user);
            $this->log($request, 'account.deleted', $user);
        });

        return redirect()->route('admin.users.index')->with('status', "Konto von {$user->name} gelöscht. Es lässt sich ".config('planner.trash_days').' Tage lang wiederherstellen.');
    }

    public function restore(Request $request, string $user): RedirectResponse
    {
        $account = User::onlyTrashed()->findOrFail($user);
        DB::transaction(function () use ($request, $account): void {
            $account->restore();
            $this->log($request, 'account.restored', $account);
        });

        return redirect()->route('admin.users.index')->with('status', "Konto von {$account->name} wiederhergestellt.");
    }

    /** Gesuch der Person: ohne Frist endgültig löschen. */
    public function erase(string $user): RedirectResponse
    {
        AccountErasure::erase(User::onlyTrashed()->findOrFail($user), 'request');

        return redirect()->route('admin.users.index')->with('status', 'Konto endgültig gelöscht.');
    }

    /** Sperrt gleichzeitige Änderungen, damit nie die letzte Administration verschwindet. */
    private static function keepAdministration(User $user, bool $stays): void
    {
        $admins = User::query()->where('role', 'admin')->whereNull('disabled_at')->lockForUpdate()->pluck('id');
        if (! $stays && $admins->contains($user->id) && $admins->count() === 1) {
            throw ValidationException::withMessages(['role' => 'Mindestens ein aktives Konto braucht die Rolle Administration.']);
        }
    }

    /** Gut abzulesen, rund 95 Bit: vier Gruppen ohne verwechselbare Zeichen. */
    public static function initialPassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $groups = [];
        for ($i = 0; $i < 4; $i++) {
            $group = '';
            for ($j = 0; $j < 5; $j++) {
                $group .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $groups[] = $group;
        }

        return implode('-', $groups);
    }

    private static function endSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }

    /** @param  array<string, string>  $details */
    private function log(Request $request, string $action, User $user, array $details = []): void
    {
        SecurityLog::record($action, $user->organization_id, ['user_id' => $user->id] + $details, null, new Actor('user', (string) $request->user()?->getAuthIdentifier()));
    }
}
