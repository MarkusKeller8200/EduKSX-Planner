<?php

namespace App\Models;

use App\Calendar\EventType;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use App\Planner\HolidayRule;
use App\Planner\Schedule;
use App\Planner\TimeRule;
use Database\Factories\CalendarEventFactory;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Termin mit Zeitregel; die Vorkommen werden berechnet, nie gespeichert (PLN-F-01).
 *
 * @property string $id
 * @property string $organization_id
 * @property EventType $event_type
 * @property string $title
 * @property string $calendar_area_id
 * @property string|null $calendar_source_id
 * @property array<string, int|string> $time_rule
 * @property int|null $only_year
 * @property int|null $every_years
 * @property int|null $cycle_start_year
 * @property HolidayRule|null $holiday_rule
 * @property string|null $starts_at
 * @property string|null $ends_at
 * @property string|null $location
 * @property string|null $flow_template_code
 * @property string|null $note
 * @property string|null $deleted_by_id
 * @property Carbon|null $deleted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $lock_version
 * @property-read CalendarArea $area
 * @property-read CalendarSource|null $source
 * @property-read Collection<int, CalendarEventRole> $participations
 * @property-read Collection<int, CalendarEventTask> $tasks
 * @property-read Collection<int, CalendarEventParticipant> $participants
 * @property-read Collection<int, CalendarCompletion> $completions
 */
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use BelongsToOrganization, HasFactory, HasUuids, OptimisticLocking, RecordsDataChanges, SoftDeletes, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['event_type', 'title', 'calendar_area_id', 'calendar_source_id', 'time_rule', 'only_year', 'every_years', 'cycle_start_year', 'holiday_rule', 'starts_at', 'ends_at', 'location', 'flow_template_code', 'note'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['event_type' => EventType::class, 'holiday_rule' => HolidayRule::class, 'time_rule' => 'array', 'only_year' => 'integer', 'every_years' => 'integer', 'cycle_start_year' => 'integer', 'lock_version' => 'integer'];
    }

    protected static function booted(): void
    {
        // Papierkorb: Wer gelöscht hat, steht in der Zeile, bis die Frist abläuft
        static::softDeleted(function (self $event): void {
            $user = Auth::user();
            $event->newQueryWithoutScopes()->whereKey($event->id)->update(['deleted_by_id' => $user instanceof User ? $user->id : null]);
        });
    }

    /** @return BelongsTo<CalendarArea, $this> */
    public function area(): BelongsTo
    {
        return $this->belongsTo(CalendarArea::class, 'calendar_area_id');
    }

    /** @return BelongsTo<CalendarSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(CalendarSource::class, 'calendar_source_id');
    }

    /** @return HasMany<CalendarEventRole, $this> */
    public function participations(): HasMany
    {
        return $this->hasMany(CalendarEventRole::class);
    }

    /** @return HasMany<CalendarEventTask, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(CalendarEventTask::class)->orderBy('position');
    }

    /** @return HasMany<CalendarEventParticipant, $this> */
    public function participants(): HasMany
    {
        return $this->hasMany(CalendarEventParticipant::class)->orderBy('participant_type')->orderBy('label');
    }

    /** @return HasMany<CalendarCompletion, $this> */
    public function completions(): HasMany
    {
        return $this->hasMany(CalendarCompletion::class);
    }

    public function schedule(): Schedule
    {
        return new Schedule(TimeRule::from($this->time_rule), $this->only_year, $this->every_years, $this->cycle_start_year, $this->holiday_rule);
    }
}
