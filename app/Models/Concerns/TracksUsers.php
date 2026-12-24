<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/** Wer hat die Zeile angelegt und zuletzt geändert (DB-Standard A3a); Servicekonten bleiben leer. */
trait TracksUsers
{
    public static function bootTracksUsers(): void
    {
        $userId = static function (): ?string {
            $user = Auth::user();

            return $user instanceof User ? $user->id : null;
        };
        static::creating(function (Model $model) use ($userId): void {
            $model->setAttribute('created_by_id', $model->getAttribute('created_by_id') ?? $userId());
            $model->setAttribute('updated_by_id', $model->getAttribute('updated_by_id') ?? $userId());
        });
        static::updating(function (Model $model) use ($userId): void {
            if ($userId() !== null) {
                $model->setAttribute('updated_by_id', $userId());
            }
        });
    }
}
