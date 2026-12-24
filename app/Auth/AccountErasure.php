<?php

namespace App\Auth;

use App\Data\PlannerTables;
use App\Models\CalendarSubscription;
use App\Models\User;
use EduKSX\Core\Data\DataChanges;
use EduKSX\Core\Erasure\ErasureRegister;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Support\Facades\DB;

/**
 * Konto endgültig löschen (DB-Standard B3, B9): Konto, Sitzungen, Passkeys und Kalender-Abos verschwinden, Termine und
 * Protokolle verlieren den Bezug auf die Person. Das Löschregister verhindert, dass eine Sicherung sie zurückbringt.
 */
final class AccountErasure
{
    /** @param  'retention'|'request'  $reason  Frist abgelaufen oder Gesuch der Person */
    public static function erase(User $user, string $reason): void
    {
        $id = $user->id;
        ErasureRegister::record('account', $id, $reason);
        DB::transaction(function () use ($user, $id): void {
            DB::table('sessions')->where('user_id', $id)->delete();
            CalendarSubscription::query()->acrossOrganizations()->where('created_by_id', $id)->delete();
            $user->forceDelete();
            foreach (PlannerTables::userReferences() as $table => $columns) {
                foreach ($columns as $column) {
                    DB::table($table)->where($column, $id)->update([$column => null]);
                }
            }
            DB::table('service_accounts')->where('responsible_user_id', $id)->update(['responsible_user_id' => null]);
            // Die Historie hält auch «angelegt von» und «geändert von» als Wert fest
            DB::update('update data_changes set changes = cast(replace(cast(changes as text), ?, ?) as json) where cast(changes as text) like ?', ['"'.$id.'"', 'null', '%'.$id.'%']);
            DataChanges::forget($id);
            SecurityLog::forget($id);   // samt Passkeys (Core)
        });
    }
}
