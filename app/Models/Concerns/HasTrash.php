<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;

/** Papierkorb (DB-Standard B3): Wer gelöscht hat, steht in der Zeile, bis die Frist abläuft. */
trait HasTrash
{
    use SoftDeletes;

    public static function bootHasTrash(): void
    {
        static::softDeleted(function (Model $model): void {
            $user = Auth::user();
            $model->newQueryWithoutScopes()->whereKey($model->getKey())->update(['deleted_by_id' => $user instanceof User ? $user->id : null]);
        });
        static::restoring(function (Model $model): void {
            $model->setAttribute('deleted_by_id', null);
        });
    }
}
