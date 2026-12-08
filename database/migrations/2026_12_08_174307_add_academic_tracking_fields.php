<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Registro académico interno (parte 17.3 del plan de mejoras): la nota
 * diagnóstica del estudiante, la fecha del próximo examen de cada matrícula
 * y si ya se le entregó el certificado.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->decimal('diagnostic_grade', 5, 2)->nullable();
            $table->date('diagnostic_date')->nullable();
            $table->text('academic_notes')->nullable();
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->date('next_exam_date')->nullable();
            $table->timestamp('certificate_delivered_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn(['diagnostic_grade', 'diagnostic_date', 'academic_notes']);
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['next_exam_date', 'certificate_delivered_at']);
        });
    }
};
