<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use Database\Factories\CalendarRoleFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Rolle, die an Terminen beteiligt ist (PLN-F-01): Kürzel und Bezeichnung, keine Personen.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property int $position
 * @property bool $is_active
 * @property int $lock_version
 */
class CalendarRole extends Model
{
    /** @use HasFactory<CalendarRoleFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['code', 'name', 'description', 'color', 'position', 'is_active'];

    /** @var array<string, mixed> */
    protected $attributes = ['color' => 'slate', 'position' => 0, 'is_active' => true, 'lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'is_active' => 'boolean', 'lock_version' => 'integer'];
    }
}
