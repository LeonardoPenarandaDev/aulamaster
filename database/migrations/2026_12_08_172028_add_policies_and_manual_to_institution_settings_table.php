<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Políticas de tratamiento de datos (Habeas Data) y de cookies, y el manual
 * del estudiante (partes 15.1 y 15.2 del plan de mejoras). Cuando cambia la
 * política de datos, todos los usuarios deben aceptarla de nuevo.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->longText('privacy_policy')->nullable();
            $table->timestamp('privacy_policy_updated_at')->nullable();
            $table->longText('cookies_policy')->nullable();
            $table->string('student_manual_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->dropColumn(['privacy_policy', 'privacy_policy_updated_at', 'cookies_policy', 'student_manual_path']);
        });
    }
};
