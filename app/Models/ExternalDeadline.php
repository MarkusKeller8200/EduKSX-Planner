<?php

namespace App\Models;

use App\Calendar\DeadlineStatus;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Frist eines anderen Moduls (PLN-F-06, F-14), z. B. ein offener Schritt aus `flow` oder eine Frist der Einsatzplanung. Das andere Modul führt sie, der Planner zeigt sie.
 *
 * @property string $id
 * @property string $source_module
 * @property string $source_reference
 * @property string $title
 * @property Carbon $due_on
 * @property DeadlineStatus $status
 * @property string|null $calendar_event_id
 * @property Carbon|null $occurrence_on
 * @property int $lock_version
 */
class ExternalDeadline extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['source_module', 'source_reference', 'title', 'due_on', 'status', 'calendar_event_id', 'occurrence_on'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => DeadlineStatus::class, 'due_on' => 'date:Y-m-d', 'occurrence_on' => 'date:Y-m-d', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }
}
