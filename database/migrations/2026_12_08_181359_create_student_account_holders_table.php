<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Acceso para titulares (parte 19 del plan de mejoras): el acudiente o
 * quien paga tiene su propio usuario, con el rol "titular", y consulta la
 * cartera y el informe académico de uno o varios estudiantes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_account_holders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'user_id']);
        });

        Role::findOrCreate('titular', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('student_account_holders');

        Role::query()->where('name', 'titular')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
