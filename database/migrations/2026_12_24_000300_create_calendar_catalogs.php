<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Kataloge des Kalenders (PLN-F-13): Bereiche, Rollen, Quellen sowie Zeitpunkte, Intervalle und Perioden. */
return new class extends Migration
{
    public const COLORS = "('brand', 'slate', 'sky', 'cyan', 'teal', 'emerald', 'amber', 'orange', 'rose', 'violet', 'indigo')";

    public function up(): void
    {
        foreach (['calendar_areas', 'calendar_roles', 'calendar_sources'] as $table) {
            Schema::create($table, function (Blueprint $t): void {
                $t->uuid('id')->primary();
                $t->uuid('organization_id');
                $t->string('code', 20);
                $t->string('name', 120);
                $t->string('description', 500)->nullable();
                $t->string('color', 20)->default('slate');
                $t->unsignedSmallInteger('position')->default(0);
                $t->boolean('is_active')->default(true);
                $t->uuid('created_by_id')->nullable();
                $t->uuid('updated_by_id')->nullable();
                $t->timestampsTz();
                $t->unsignedInteger('lock_version')->default(1);
                $t->unique(['organization_id', 'code']);
                $t->unique(['organization_id', 'id']);
            });
            StrictSchema::harden($table, ["{$table}_color_check" => '"color" in '.self::COLORS]);
            StrictSchema::comment($table);
        }

        Schema::create('calendar_terms', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('term_type', 20);
            // fester Schlüssel der Zeitregel (Anker, Art der Regel); bei Perioden leer
            $t->string('rule_key', 40)->nullable();
            $t->uuid('period_id')->nullable();
            $t->string('code', 20);
            $t->string('name', 120);
            $t->string('description', 500)->nullable();
            $t->string('color', 20)->default('slate');
            $t->decimal('times_per_year', 8, 4)->nullable();
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('is_active')->default(true);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'term_type', 'code']);
            $t->unique(['organization_id', 'term_type', 'rule_key']);
            $t->unique(['organization_id', 'id']);
            $t->index(['organization_id', 'period_id']);
        });
        Schema::table('calendar_terms', function (Blueprint $t): void {
            $t->foreign(['organization_id', 'period_id'])->references(['organization_id', 'id'])->on('calendar_terms')->restrictOnDelete();
        });
        StrictSchema::harden('calendar_terms', [
            'calendar_terms_type_check' => "\"term_type\" in ('anchor', 'interval', 'period')",
            'calendar_terms_color_check' => '"color" in '.self::COLORS,
            'calendar_terms_period_check' => "(\"term_type\" = 'period') = (\"times_per_year\" is not null and \"times_per_year\" > 0)",
            'calendar_terms_key_check' => "\"term_type\" = 'period' or \"rule_key\" is not null",
        ]);
        StrictSchema::comment('calendar_terms');
    }

    public function down(): void
    {
        foreach (['calendar_terms', 'calendar_sources', 'calendar_roles', 'calendar_areas'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
