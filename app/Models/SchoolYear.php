<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use App\Planner\HolidayPeriod;
use App\Planner\SchoolYearDates;
use Database\Factories\SchoolYearFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Schuljahr mit Semestern, Ferien und freien Tagen (PLN-F-04). Beginn und Ende führt später `connect` (platform_id).
 *
 * @property string $id
 * @property string $organization_id
 * @property string|null $platform_id
 * @property string $name
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 * @property Carbon|null $changeover_on
 * @property Carbon|null $first_semester_ends_on
 * @property Carbon|null $second_semester_starts_on
 * @property Carbon|null $second_trimester_starts_on
 * @property Carbon|null $third_trimester_starts_on
 * @property Carbon|null $updated_at
 * @property int $lock_version
 * @property-read Collection<int, SchoolHoliday> $holidays
 */
class SchoolYear extends Model
{
    /** @use HasFactory<SchoolYearFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['platform_id', 'name', 'starts_on', 'ends_on', 'changeover_on', 'first_semester_ends_on', 'second_semester_starts_on', 'second_trimester_starts_on', 'third_trimester_starts_on'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_on' => 'date:Y-m-d', 'ends_on' => 'date:Y-m-d', 'changeover_on' => 'date:Y-m-d', 'first_semester_ends_on' => 'date:Y-m-d', 'second_semester_starts_on' => 'date:Y-m-d', 'second_trimester_starts_on' => 'date:Y-m-d', 'third_trimester_starts_on' => 'date:Y-m-d', 'lock_version' => 'integer'];
    }

    /** @return HasMany<SchoolHoliday, $this> */
    public function holidays(): HasMany
    {
        return $this->hasMany(SchoolHoliday::class)->orderBy('valid_from')->orderBy('name');
    }

    public function dates(): SchoolYearDates
    {
        return new SchoolYearDates(
            name: $this->name,
            startsOn: $this->starts_on->toDateString(),
            endsOn: $this->ends_on->toDateString(),
            changeoverOn: $this->changeover_on?->toDateString(),
            firstSemesterEndsOn: $this->first_semester_ends_on?->toDateString(),
            secondSemesterStartsOn: $this->second_semester_starts_on?->toDateString(),
            secondTrimesterStartsOn: $this->second_trimester_starts_on?->toDateString(),
            thirdTrimesterStartsOn: $this->third_trimester_starts_on?->toDateString(),
            holidays: array_values($this->holidays->map(fn (SchoolHoliday $holiday): HolidayPeriod => $holiday->period())->all()),
        );
    }
}
