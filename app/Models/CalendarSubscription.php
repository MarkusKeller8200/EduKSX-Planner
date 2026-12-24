<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * iCalendar-Abo (PLN-F-07). Gespeichert ist nur der Hash der geheimen Adresse.
 *
 * @property string $id
 * @property string $organization_id
 * @property string $name
 * @property string|null $calendar_role_id
 * @property string $token_hash
 * @property Carbon|null $last_used_on
 * @property Carbon|null $revoked_at
 * @property string|null $created_by_id
 * @property Carbon|null $created_at
 * @property int $lock_version
 * @property-read CalendarRole|null $role
 */
class CalendarSubscription extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['name', 'calendar_role_id', 'token_hash'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_used_on' => 'date:Y-m-d', 'revoked_at' => 'datetime', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarRole, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(CalendarRole::class, 'calendar_role_id');
    }
}
