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
 * Erledigt-Vermerk für ein Vorkommen, je Termin oder je Teilaufgabe. `occurrence_on` ist der geplante Tag nach der Zeitregel, damit der Vermerk bei geänderten Ferien bestehen bleibt.
 *
 * @property string $id
 * @property string $calendar_event_id
 * @property Carbon $occurrence_on
 * @property string|null $calendar_event_task_id
 * @property Carbon $completed_on
 * @property string|null $created_by_id
 * @property int $lock_version
 */
class CalendarCompletion extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['calendar_event_id', 'occurrence_on', 'calendar_event_task_id', 'completed_on'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['occurrence_on' => 'date:Y-m-d', 'completed_on' => 'date:Y-m-d', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }
}
