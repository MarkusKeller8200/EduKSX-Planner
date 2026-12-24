<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Konten zuerst vorläufig löschen (DB-Standard B3), endgültig durch planner:aufraeumen. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t): void {
            $t->timestampTz('deleted_at')->nullable();
            $t->uuid('deleted_by_id')->nullable();
        });
        StrictSchema::comment('users');
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['deleted_at', 'deleted_by_id']));
    }
};
