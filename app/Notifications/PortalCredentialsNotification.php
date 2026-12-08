<?php

namespace App\Notifications;

use App\Models\InstitutionSetting;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Datos de ingreso al portal del estudiante (parte 15.3 del plan de
 * mejoras). Solo por correo y sin encolar: la contraseña no se guarda en el
 * centro de notificaciones ni en la cola de trabajos.
 */
class PortalCredentialsNotification extends Notification
{
    public function __construct(
        protected string $name,
        protected string $email,
        protected string $password,
        protected bool $isReset = false,
    ) {}

    /**
     * @return list<string>
     */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $institution = InstitutionSetting::branding()['name'];

        return (new MailMessage)
            ->subject($this->isReset ? "Tu nueva contraseña de {$institution}" : "Tu acceso a la plataforma de {$institution}")
            ->greeting("Hola {$this->name}")
            ->line($this->isReset
                ? 'Restablecimos tu contraseña. Estos son tus datos para ingresar:'
                : 'Ya tienes acceso a la plataforma. Estos son tus datos para ingresar:')
            ->line("Usuario: {$this->email}")
            ->line("Contraseña: {$this->password}")
            ->action('Ingresar', route('login'))
            ->line('No compartas tu contraseña con nadie. Si no la pediste, comunícate con la institución.');
    }
}
