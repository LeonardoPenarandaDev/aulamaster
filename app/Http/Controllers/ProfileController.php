<?php

namespace App\Http\Controllers;

use App\Actions\Audit\RecordAuditEvent;
use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'managesOwnCredentials' => $request->user()->managesOwnCredentials(),
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, RecordAuditEvent $recordAudit): RedirectResponse
    {
        $user = $request->user();
        $previous = $user->only(['name', 'email']);

        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();
        $this->syncStudentRecord($user, $previous, $recordAudit);

        return Redirect::route('profile.edit');
    }

    /**
     * El estudiante cambia su nombre y su correo desde "Mi perfil": se
     * actualiza también su ficha, para que el personal vea los datos nuevos
     * (parte 14.5 del plan de mejoras). Queda en la auditoría.
     *
     * @param  array{name: string, email: string}  $previous
     */
    private function syncStudentRecord(User $user, array $previous, RecordAuditEvent $recordAudit): void
    {
        $student = $user->hasRole('estudiante') ? $user->student : null;
        $changes = array_diff_assoc($user->only(['name', 'email']), $previous);

        if (! $student || $changes === []) {
            return;
        }

        $student->update($changes);

        $fields = array_map(fn (string $field) => $field === 'name' ? 'nombre' : 'correo', array_keys($changes));

        $recordAudit->handle(
            'actualizado',
            'estudiantes',
            $student,
            "{$student->name} actualizó su ".implode(' y ', $fields).' desde su perfil',
            ['antes' => array_intersect_key($previous, $changes), 'despues' => $changes],
        );
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->managesOwnCredentials(), 403, 'Tu cuenta la administra el instituto.');

        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
