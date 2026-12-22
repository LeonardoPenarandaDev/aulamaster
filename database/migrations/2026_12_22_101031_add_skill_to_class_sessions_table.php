<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Habilidad que se trabaja en la clase (formato de programación de la
 * institución): listening, speaking, reading, writing, conversacional o
 * vocabulario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->string('skill', 20)->nullable()->after('level_topic_id');
        });
    }

    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropColumn('skill');
        });
    }
};
