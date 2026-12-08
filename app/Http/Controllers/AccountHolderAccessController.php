<?php

namespace App\Http\Controllers;

use App\Actions\Users\SendPortalCredentials;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Acceso del titular (parte 19 del plan de mejoras): desde la ficha del
 * estudiante se le crea un usuario de solo consulta al acudiente o a quien
 * paga. Si el titular ya tiene usuario (por ejemplo, de un hermano), solo
 * se le agrega este estudiante.
 */
class AccountHolderAccessController extends Controller
{
    public function store(Request $request, Student $student, SendPortalCredentials $sendCredentials): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ], [], ['name' => 'nombre', 'email' => 'correo', 'phone' => 'teléfono']);

        $existing = User::query()->where('email', $validated['email'])->first();

        if ($existing && ! $existing->hasRole('titular')) {
            return back()->withErrors(['email' => 'Ese correo ya pertenece a otra cuenta de la plataforma (estudiante o personal). Usa otro correo para el titular.']);
        }

        if ($existing) {
            $student->accountHolders()->syncWithoutDetaching([$existing->id]);
            $existing->update(['is_active' => true]);

            return back()->with('success', "{$existing->name} ya tenía acceso como titular: ahora también puede consultar a {$student->name}.");
        }

        $password = Str::password(12);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $password,
        ]);
        $user->assignRole('titular');
        $student->accountHolders()->attach($user->id);

        $credentials = $sendCredentials->handle($user, $password, phone: $validated['phone'] ?? $student->guardian_phone);

        return back()
            ->with('success', "Acceso de titular creado. Usuario: {$user->email} · Contraseña temporal: {$password}")
            ->with('credentials', $credentials);
    }

    /**
     * Quita al titular el acceso a este estudiante. Si ya no le queda
     * ninguno, su cuenta se desactiva.
     */
    public function destroy(Student $student, User $user): RedirectResponse
    {
        $student->accountHolders()->detach($user->id);

        if (! $user->heldStudents()->exists()) {
            $user->update(['is_active' => false]);
        }

        return back()->with('success', "{$user->name} ya no puede consultar a {$student->name}.");
    }
}
