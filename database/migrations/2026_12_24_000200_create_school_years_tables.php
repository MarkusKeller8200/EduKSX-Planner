<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schuljahre mit Semestern, Ferien und freien Tagen (PLN-F-04). Beginn und Ende gehören `connect`; bis dieses Modul
 * produktiv ist, führt der Planner sie befristet selbst (`platform_id` nimmt später die ID aus connect auf).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_years', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('platform_id')->nullable();
            $t->string('name', 20);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->date('changeover_on')->nullable();
            $t->date('first_semester_ends_on')->nullable();
            $t->date('second_semester_starts_on')->nullable();
            $t->date('second_trimester_starts_on')->nullable();
            $t->date('third_trimester_starts_on')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'name']);
            $t->unique(['organization_id', 'id']);
            $t->unique(['organization_id', 'platform_id']);
        });
        StrictSchema::harden('school_years', [
            'school_years_dates_check' => '"ends_on" > "starts_on"',
        ]);
        StrictSchema::comment('school_years');

        Schema::create('school_holidays', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->uuid('school_year_id');
            $t->string('name', 120);
            $t->string('holiday_type', 20);
            $t->string('anchor', 30)->nullable();
            $t->date('valid_from');
            $t->date('valid_until');
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            // Verweis nur innerhalb derselben Organisation möglich
            $t->foreign(['organization_id', 'school_year_id'])->references(['organization_id', 'id'])->on('school_years')->cascadeOnDelete();
            $t->index(['organization_id', 'school_year_id', 'valid_from']);
            $t->unique(['school_year_id', 'anchor']);
        });
        StrictSchema::harden('school_holidays', [
            'school_holidays_dates_check' => '"valid_until" >= "valid_from"',
            'school_holidays_type_check' => "\"holiday_type\" in ('holidays', 'public_holiday', 'bridge_day', 'training_day', 'day_off', 'special_day')",
            'school_holidays_anchor_check' => "\"anchor\" is null or (\"holiday_type\" = 'holidays' and \"anchor\" in ('autumn_holidays', 'christmas_holidays', 'sports_holidays', 'spring_holidays', 'summer_holidays'))",
        ]);
        StrictSchema::comment('school_holidays');
    }

    public function down(): void
    {
        Schema::dropIfExists('school_holidays');
        Schema::dropIfExists('school_years');
    }
};
