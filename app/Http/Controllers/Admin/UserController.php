<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Organization;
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

/** Benutzerverwaltung: Konten anlegen, Rolle ändern, sperren und den Zugang zurücksetzen. */
class UserController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/users', [
            'users' => User::query()->orderBy('name')->get()->map(fn (User $u): array => [
                'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'active' => $u->isActive(), 'two_factor' => $u->hasTwoFactor(),
                'last_login_on' => $u->last_login_on?->toDateString(), 'self' => $u->id === $request->user()?->getAuthIdentifier(),
            ])->all(),
            'roles' => User::ROLES,
            'initial' => $request->session()->get('initial_password'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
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
            // sperrt gleichzeitige Änderungen, damit nie die letzte Administration verschwindet
            $admins = User::query()->where('role', 'admin')->whereNull('disabled_at')->lockForUpdate()->pluck('id');
            if ($admins->contains($user->id) && $admins->count() === 1 && ($data['role'] !== 'admin' || ! $active)) {
                throw ValidationException::withMessages(['role' => 'Mindestens ein aktives Konto braucht die Rolle Administration.']);
            }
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

    /** Passwort oder Handy verloren: neues Startpasswort, zweiter Faktor wird neu eingerichtet. */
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
            self::endSessions($user);
            $this->log($request, 'account.reset', $user);
        });

        return redirect()->route('admin.users.index')->with('initial_password', ['name' => $user->name, 'password' => $password]);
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
