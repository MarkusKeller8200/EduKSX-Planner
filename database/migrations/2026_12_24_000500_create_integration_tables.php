<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kalender-Abos (PLN-F-07), Fristen anderer Module (PLN-F-06, F-14) und ausgehende Ereignisse (PLN-F-10). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_subscriptions', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('name', 80);
            $t->uuid('calendar_role_id')->nullable();
            // nur der Hash: die Adresse wird einmal angezeigt
            $t->string('token_hash', 64)->unique();
            $t->date('last_used_on')->nullable();
            $t->timestampTz('revoked_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->index(['organization_id', 'calendar_role_id']);
            $t->foreign(['organization_id', 'calendar_role_id'])->references(['organization_id', 'id'])->on('calendar_roles')->cascadeOnDelete();
        });
        StrictSchema::harden('calendar_subscriptions', ['calendar_subscriptions_hash_check' => 'length("token_hash") = 64']);
        StrictSchema::comment('calendar_subscriptions');

        Schema::create('external_deadlines', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('source_module', 40);
            $t->string('source_reference', 80);
            $t->string('title', 200);
            $t->date('due_on');
            $t->string('status', 20);
            $t->uuid('calendar_event_id')->nullable();
            $t->date('occurrence_on')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'source_module', 'source_reference']);
            $t->index(['organization_id', 'due_on']);
            $t->index(['organization_id', 'calendar_event_id']);
            $t->foreign(['organization_id', 'calendar_event_id'])->references(['organization_id', 'id'])->on('calendar_events')->cascadeOnDelete();
        });
        StrictSchema::harden('external_deadlines', [
            'external_deadlines_status_check' => "\"status\" in ('open', 'in_progress', 'done', 'cancelled')",
            'external_deadlines_occurrence_check' => '"occurrence_on" is null or "calendar_event_id" is not null',
        ]);
        StrictSchema::comment('external_deadlines');

        Schema::create('outbox_events', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id')->index();
            $t->string('type', 80);
            $t->uuid('subject_id');
            $t->jsonb('payload');
            $t->timestampTz('occurred_at');
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestampTz('next_attempt_at');
            $t->timestampTz('delivered_at')->nullable();
            $t->timestampTz('failed_at')->nullable();
            $t->string('last_error', 40)->nullable();
            $t->timestampsTz();
            $t->index(['delivered_at', 'failed_at', 'next_attempt_at']);
            $t->index(['subject_id', 'occurred_at']);
        });
        StrictSchema::harden('outbox_events', ['outbox_events_attempts_check' => '"attempts" between 0 and 12']);
        StrictSchema::comment('outbox_events');
    }

    public function down(): void
    {
        foreach (['outbox_events', 'external_deadlines', 'calendar_subscriptions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
