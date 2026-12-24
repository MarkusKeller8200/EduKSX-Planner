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
 * Zeitpunkt, Intervall oder Periode des Katalogs (PLN-F-13, PL5, PL6). `rule_key` verweist auf die Zeitregel; was nicht aktiv ist, steht beim Erfassen nicht zur Auswahl.
 *
 * @property string $id
 * @property string $term_type
 * @property string|null $rule_key
 * @property string|null $period_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property string $color
 * @property string|null $times_per_year
 * @property int $position
 * @property bool $is_active
 * @property int $lock_version
 */
class CalendarTerm extends Model
{
    use BelongsToOrganization, HasUuids, OptimisticLocking, RecordsDataChanges, TracksUsers;

    /** @var list<string> */
    protected $fillable = ['term_type', 'rule_key', 'period_id', 'code', 'name', 'description', 'color', 'times_per_year', 'position', 'is_active'];

    /** @var array<string, mixed> */
    protected $attributes = ['color' => 'slate', 'position' => 0, 'is_active' => true, 'lock_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['times_per_year' => 'decimal:4', 'position' => 'integer', 'is_active' => 'boolean', 'lock_version' => 'integer'];
    }

    /** @return BelongsTo<CalendarTerm, $this> */
    public function period(): BelongsTo
    {
        return $this->belongsTo(self::class, 'period_id');
    }
}
