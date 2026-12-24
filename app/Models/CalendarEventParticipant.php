<?php

namespace App\Models;

use App\Calendar\ParticipantType;
use App\Models\Concerns\BelongsToOrganization;
use App\Models\Concerns\TracksUsers;
use EduKSX\Core\Data\RecordsDataChanges;
use EduKSX\Core\Eloquent\OptimisticLocking;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Teilnehmende eines Anlasses (PLN-F-08): Klasse, Stufe oder Gruppe, nie einzelne Lernende.
 *
 * @property string $id
 * @property string $calendar_event_id
 * @property ParticipantType $participant_type
 * @property string|null $platform_id
 * @property string $label
 * @property int $lock_version
 */
class CalendarEventParticipant extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['calendar_event_id', 'participant_type', 'platform_id', 'label'];

    /** @var array<string, mixed> */
    protected $attributes = ['lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['participant_type' => ParticipantType::class, 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }
}
