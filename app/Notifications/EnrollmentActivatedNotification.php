<?php

namespace App\Notifications;

use App\Models\Enrollment;
use App\Notifications\Concerns\AttachesEnrollmentDocuments;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Matrícula activa. El correo lleva adjuntos los contratos firmados y el
 * manual del estudiante (parte 15.3 del plan de mejoras).
 */
class EnrollmentActivatedNotification extends BaseNotification
{
    use AttachesEnrollmentDocuments;

    public function __construct(protected Enrollment $enrollment)
    {
        $this->enrollment->loadMissing('level.course');
    }

    public function title(): string
    {
        return '¡Tu matrícula está activa!';
    }

    public function lines(): array
    {
        return [
            "Tu matrícula en {$this->enrollment->level->course->name} {$this->enrollment->level->name} ya está activa. ¡Te esperamos en clase!",
        ];
    }

    public function actionUrl(): ?string
    {
        return route('dashboard');
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return $this->attachEnrollmentDocuments(parent::toMail($notifiable), $this->enrollment);
    }
}
