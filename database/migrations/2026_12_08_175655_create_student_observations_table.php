<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observaciones del personal administrativo por estudiante, separadas por
 * área: Cartera y Programación (parte 18.2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_observations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('area', 20);
            $table->text('body');
            $table->timestamps();

            $table->index(['student_id', 'area']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_observations');
    }
};
