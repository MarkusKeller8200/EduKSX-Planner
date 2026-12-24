<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Termine mit Zeitregel, Beteiligung, Teilaufgaben, Teilnehmenden und Erledigt-Vermerken (PLN-F-01, F-08, F-09). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('event_type', 20);
            $t->string('title', 200);
            $t->uuid('calendar_area_id');
            $t->uuid('calendar_source_id')->nullable();
            $t->jsonb('time_rule');
            $t->smallInteger('only_year')->nullable();
            $t->smallInteger('every_years')->nullable();
            $t->smallInteger('cycle_start_year')->nullable();
            $t->string('holiday_rule', 10)->nullable();
            $t->string('starts_at', 5)->nullable();
            $t->string('ends_at', 5)->nullable();
            $t->string('location', 120)->nullable();
            $t->string('flow_template_code', 40)->nullable();
            $t->text('note')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->uuid('deleted_by_id')->nullable();
            $t->timestampsTz();
            $t->softDeletesTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'id']);
            $t->index(['organization_id', 'deleted_at']);
            $t->index(['organization_id', 'calendar_area_id']);
            $t->index(['organization_id', 'calendar_source_id']);
            $t->foreign(['organization_id', 'calendar_area_id'])->references(['organization_id', 'id'])->on('calendar_areas')->restrictOnDelete();
            $t->foreign(['organization_id', 'calendar_source_id'])->references(['organization_id', 'id'])->on('calendar_sources')->restrictOnDelete();
        });
        StrictSchema::harden('calendar_events', [
            'calendar_events_type_check' => "\"event_type\" in ('task', 'deadline', 'meeting', 'convention', 'occasion', 'special_week')",
            'calendar_events_holiday_rule_check' => "\"holiday_rule\" is null or \"holiday_rule\" in ('before', 'after', 'skip')",
            'calendar_events_cycle_check' => '("every_years" is null and "cycle_start_year" is null) or ("every_years" between 2 and 20 and "cycle_start_year" is not null and "only_year" is null)',
            'calendar_events_time_check' => "(\"starts_at\" is null or \"starts_at\" ~ '^([01][0-9]|2[0-3]):[0-5][0-9]$') and (\"ends_at\" is null or (\"starts_at\" is not null and \"ends_at\" ~ '^([01][0-9]|2[0-3]):[0-5][0-9]$' and \"ends_at\" > \"starts_at\"))",
        ]);
        StrictSchema::comment('calendar_events');

        Schema::create('calendar_event_roles', function (Blueprint $t): void {
            $t->id();
            $t->uuid('organization_id');
            $t->uuid('calendar_event_id');
            $t->uuid('calendar_role_id');
            $t->boolean('executes')->default(false);
            $t->boolean('decides')->default(false);
            $t->boolean('is_responsible')->default(false);
            $t->boolean('contributes')->default(false);
            $t->uuid('created_by_id')->nullable();
            $t->timestampsTz();
            $t->unique(['organization_id', 'calendar_event_id', 'calendar_role_id']);
            $t->index(['organization_id', 'calendar_role_id']);
            $t->foreign(['organization_id', 'calendar_event_id'])->references(['organization_id', 'id'])->on('calendar_events')->cascadeOnDelete();
            $t->foreign(['organization_id', 'calendar_role_id'])->references(['organization_id', 'id'])->on('calendar_roles')->restrictOnDelete();
        });
        StrictSchema::harden('calendar_event_roles', [
            'calendar_event_roles_participation_check' => '"executes" or "decides" or "is_responsible" or "contributes"',
        ]);
        StrictSchema::comment('calendar_event_roles');

        Schema::create('calendar_event_tasks', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('calendar_event_id');
            $t->unsignedSmallInteger('position');
            $t->string('title', 200);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'id']);
            $t->index(['organization_id', 'calendar_event_id', 'position']);
            $t->foreign(['organization_id', 'calendar_event_id'])->references(['organization_id', 'id'])->on('calendar_events')->cascadeOnDelete();
        });
        StrictSchema::comment('calendar_event_tasks');

        Schema::create('calendar_event_participants', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('calendar_event_id');
            $t->string('participant_type', 20);
            $t->uuid('platform_id')->nullable();
            $t->string('label', 80);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'calendar_event_id', 'participant_type', 'label']);
            $t->foreign(['organization_id', 'calendar_event_id'])->references(['organization_id', 'id'])->on('calendar_events')->cascadeOnDelete();
        });
        StrictSchema::harden('calendar_event_participants', [
            'calendar_event_participants_type_check' => "\"participant_type\" in ('class', 'level', 'team', 'guardians', 'everyone')",
        ]);
        StrictSchema::comment('calendar_event_participants');

        Schema::create('calendar_completions', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('calendar_event_id');
            $t->date('occurrence_on');
            $t->uuid('calendar_event_task_id')->nullable();
            $t->date('completed_on');
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            // leer = ganzer Termin; auch dann höchstens ein Vermerk je Vorkommen
            $t->unique(['organization_id', 'calendar_event_id', 'occurrence_on', 'calendar_event_task_id'], 'calendar_completions_once')->nullsNotDistinct();
            $t->index(['organization_id', 'occurrence_on']);
            $t->index(['organization_id', 'calendar_event_task_id']);
            $t->foreign(['organization_id', 'calendar_event_id'])->references(['organization_id', 'id'])->on('calendar_events')->cascadeOnDelete();
            $t->foreign(['organization_id', 'calendar_event_task_id'])->references(['organization_id', 'id'])->on('calendar_event_tasks')->cascadeOnDelete();
        });
        StrictSchema::comment('calendar_completions');
    }

    public function down(): void
    {
        foreach (['calendar_completions', 'calendar_event_participants', 'calendar_event_tasks', 'calendar_event_roles', 'calendar_events'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
