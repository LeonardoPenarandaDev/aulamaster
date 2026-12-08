<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Notifications\PortalCredentialsNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Envía al estudiante su usuario y contraseña por correo y deja listos los
 * datos para enviarlos por WhatsApp desde la pantalla (parte 15.3 del plan
 * de mejoras). Si es menor de edad, el WhatsApp va al acudiente.
 */
class SendPortalCredentials
{
    /**
     * @return array{name: string, email: string, password: string, emailed: bool, phone: string|null, message: string}
     */
    public function handle(User $user, string $password, bool $isReset = false, ?string $phone = null): array
    {
        $student = $user->student;
        $emailed = false;

        if ($user->email) {
            Notification::route('mail', $user->email)
                ->notify(new PortalCredentialsNotification($user->name, $user->email, $password, $isReset));
            $emailed = true;
        }

        $toGuardian = $student?->isMinor() && $student->guardian_phone;

        return [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $password,
            'emailed' => $emailed,
            'phone' => $phone ?? ($toGuardian ? $student->guardian_phone : $student?->phone),
            'message' => implode("\n", [
                $toGuardian ? "Hola {$student->guardian_name}, estos son los datos de ingreso de {$user->name} a la plataforma:" : "Hola {$user->name}, estos son tus datos para ingresar a la plataforma:",
                route('login'),
                "Usuario: {$user->email}",
                "Contraseña: {$password}",
            ]),
        ];
    }
}
