<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lokale Konten mit zweitem Faktor (KONZEPT-ANMELDUNG AN1, AN12), bis EduKSX-Ident die Konten führt. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->uuid('id')->primary();
            $t->uuid('organization_id');
            $t->string('name', 120);
            $t->string('email', 254);
            $t->string('password');
            $t->boolean('must_change_password')->default(false);
            $t->string('role', 20);
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestampTz('two_factor_confirmed_at')->nullable();
            $t->bigInteger('two_factor_last_step')->nullable();
            $t->date('last_login_on')->nullable();
            $t->timestampTz('disabled_at')->nullable();
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->unsignedInteger('lock_version')->default(1);
            $t->unique(['organization_id', 'email']);
        });
        StrictSchema::harden('users', [
            'users_role_check' => "\"role\" in ('reader', 'editor', 'admin')",
            'users_email_check' => '"email" = lower("email")',
        ]);
        StrictSchema::comment('users');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
