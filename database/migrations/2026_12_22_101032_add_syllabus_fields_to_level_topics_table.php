<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Malla del tema (formato de programación de la institución): objetivos de
 * la unidad, vocabulario, gramática y actividades por habilidad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('level_topics', function (Blueprint $table) {
            $table->text('unit_goals')->nullable()->after('teacher_notes');
            $table->text('vocabulary')->nullable()->after('unit_goals');
            $table->text('grammar')->nullable()->after('vocabulary');
            $table->text('listening_activities')->nullable()->after('grammar');
            $table->text('speaking_activities')->nullable()->after('listening_activities');
            $table->text('reading_activities')->nullable()->after('speaking_activities');
            $table->text('writing_activities')->nullable()->after('reading_activities');
        });
    }

    public function down(): void
    {
        Schema::table('level_topics', function (Blueprint $table) {
            $table->dropColumn(['unit_goals', 'vocabulary', 'grammar', 'listening_activities', 'speaking_activities', 'reading_activities', 'writing_activities']);
        });
    }
};
