<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\UserController;
use App\Models\User;
use App\Support\Organization;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Erstes Konto anlegen; weitere legt die Administration in der Oberfläche an. */
class CreateAccount extends Command
{
    protected $signature = 'planner:konto-anlegen {email : Anmeldename} {name : Anzeigename} {--rolle=admin : reader, editor oder admin} {--falls-keines : nichts tun, wenn schon ein Konto besteht}';

    protected $description = 'Legt ein lokales Konto mit Startpasswort an (Passwort erscheint einmal)';

    public function handle(): int
    {
        if ($this->option('falls-keines') && User::query()->exists()) {
            $this->line('Es besteht schon ein Konto.');

            return self::SUCCESS;
        }
        $data = ['email' => Str::lower(trim((string) $this->argument('email'))), 'name' => trim((string) $this->argument('name')), 'role' => (string) $this->option('rolle')];
        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:254', Rule::unique('users', 'email')->where('organization_id', Organization::id())],
            'name' => ['required', 'max:120'],
            'role' => [Rule::in(array_keys(User::ROLES))],
        ], ['email.unique' => 'Mit dieser Adresse besteht schon ein Konto.']);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $password = UserController::initialPassword();
        $user = new User($data + ['password' => $password]);
        $user->must_change_password = true;
        $user->save();
        SecurityLog::record('account.created', $user->organization_id, ['user_id' => $user->id, 'role' => $user->role, 'via' => 'command']);

        $this->line("Konto angelegt: {$user->email} ({$user->roleLabel()})");
        $this->line("Startpasswort: {$password}");
        $this->line('Bei der ersten Anmeldung den zweiten Faktor einrichten und ein eigenes Passwort setzen.');

        return self::SUCCESS;
    }
}
