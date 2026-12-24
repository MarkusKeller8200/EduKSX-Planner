<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\HasTrash;
use App\Models\Concerns\TracksUsers;
use Database\Factories\UserFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Lokales Konto mit zweitem Faktor (KONZEPT-ANMELDUNG AN1). Eine Rolle je Konto; geprüft wird immer das Recht (Gate).
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string $email
 * @property string $password
 * @property bool $must_change_password
 * @property string $role
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property int|null $two_factor_last_step
 * @property Carbon|null $last_login_on
 * @property Carbon|null $disabled_at
 * @property Carbon|null $deleted_at
 * @property int $lock_version
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use BelongsToOrganization, HasFactory, HasTrash, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    public const ROLES = ['reader' => 'Lesen', 'editor' => 'Planen', 'admin' => 'Administration'];

    /** @var list<string> */
    protected $fillable = ['name', 'email', 'password', 'role'];

    /** @var list<string> */
    protected $hidden = ['password', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** @var array<string, mixed> */
    protected $attributes = ['must_change_password' => false, 'lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_step' => 'integer',
            'last_login_on' => 'date',
            'disabled_at' => 'datetime',
            'lock_version' => 'integer',
        ];
    }

    public function hasTwoFactor(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isActive(): bool
    {
        return $this->disabled_at === null;
    }

    /** @return list<string> gesperrte Konten haben keine Rechte */
    public function roleNames(): array
    {
        return $this->isActive() ? [$this->role] : [];
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /** «Angemeldet bleiben» gibt es nicht (KONZEPT-ANMELDUNG AN5). */
    public function getRememberTokenName(): string
    {
        return '';
    }
}
