<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Datos del membrete de las constancias: líneas legales (licencia,
 * resolución), ciudad de expedición, sitio web, correo de quien firma y
 * nombre del programa académico.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->text('letterhead_text')->nullable()->after('email');
            $table->string('city')->nullable()->after('letterhead_text');
            $table->string('website')->nullable()->after('city');
            $table->string('academic_program_name')->nullable()->after('website');
            $table->string('signer_email')->nullable()->after('signer_title');
        });
    }

    public function down(): void
    {
        Schema::table('institution_settings', function (Blueprint $table) {
            $table->dropColumn(['letterhead_text', 'city', 'website', 'academic_program_name', 'signer_email']);
        });
    }
};
