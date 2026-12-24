<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use EduKSX\Core\Data\RecordsDataChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Beteiligung einer Rolle an einem Termin (PLN-F-01): A ausführend, E entscheidend, V verantwortlich, M mitwirkend.
 *
 * @property int $id
 * @property string $calendar_event_id
 * @property string $calendar_role_id
 * @property bool $executes
 * @property bool $decides
 * @property bool $is_responsible
 * @property bool $contributes
 * @property-read CalendarRole $role
 */
class CalendarEventRole extends Model
{
    use BelongsToOrganization, RecordsDataChanges;

    /** @var list<string> */
    protected $fillable = ['calendar_event_id', 'calendar_role_id', 'executes', 'decides', 'is_responsible', 'contributes', 'created_by_id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['executes' => 'boolean', 'decides' => 'boolean', 'is_responsible' => 'boolean', 'contributes' => 'boolean'];
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'calendar_event_id');
    }

    /** @return BelongsTo<CalendarRole, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(CalendarRole::class, 'calendar_role_id');
    }

    /** @return list<string> Buchstaben der Beteiligung in fester Reihenfolge */
    public function letters(): array
    {
        return array_keys(array_filter(['A' => $this->executes, 'E' => $this->decides, 'V' => $this->is_responsible, 'M' => $this->contributes]));
    }
}
