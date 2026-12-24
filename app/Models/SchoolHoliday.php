<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use App\Planner\HolidayPeriod;
use App\Planner\HolidayType;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Ferien, freier oder besonderer Tag eines Schuljahrs.
 *
 * @property string $id
 * @property string $school_year_id
 * @property string $name
 * @property HolidayType $holiday_type
 * @property string|null $anchor
 * @property Carbon $valid_from
 * @property Carbon $valid_until
 * @property int $lock_version
 */
class SchoolHoliday extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['name', 'holiday_type', 'anchor', 'valid_from', 'valid_until'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['holiday_type' => HolidayType::class, 'valid_from' => 'date:Y-m-d', 'valid_until' => 'date:Y-m-d', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function period(): HolidayPeriod
    {
        return new HolidayPeriod($this->name, $this->holiday_type, $this->valid_from->toDateString(), $this->valid_until->toDateString(), $this->anchor);
    }
}
