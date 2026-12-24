<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teilaufgabe eines Termins, abgehakt je Vorkommen (PL8, vorläufig als Checkliste am Termin).
 *
 * @property string $id
 * @property string $calendar_event_id
 * @property int $position
 * @property string $title
 * @property int $lock_version
 */
class CalendarEventTask extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['calendar_event_id', 'position', 'title'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['position' => 'integer', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }
}
