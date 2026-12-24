<?php

namespace App\Models\Concerns;

use App\Support\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jede Zeile gehört einer Organisation (Mandantentrennung): beim Anlegen gesetzt, beim Lesen gefiltert. Zusätzlich
 * verhindern die zusammengesetzten Fremdschlüssel (organization_id, <eltern>_id) Verweise über die Grenze.
 */
trait BelongsToOrganization
{
    public static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', /** @param Builder<Model> $query */ function (Builder $query): void {
            $query->where($query->qualifyColumn('organization_id'), Organization::id());
        });
        static::creating(function (Model $model): void {
            $model->setAttribute('organization_id', $model->getAttribute('organization_id') ?? Organization::id());
        });
    }

    /**
     * Alle Organisationen: nur für die Suche nach einem geheimen, eindeutigen Merkmal, aus dem die Organisation erst
     * hervorgeht (Token eines Kalender-Abos), und für das Aufräumen nach Frist.
     *
     * @param  Builder<static>  $query
     */
    public function scopeAcrossOrganizations(Builder $query): void
    {
        $query->withoutGlobalScope('organization');
    }
}
