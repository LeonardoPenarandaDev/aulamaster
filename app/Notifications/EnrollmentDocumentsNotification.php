<?php

namespace App\Notifications;

use App\Models\Enrollment;
use App\Notifications\Concerns\AttachesEnrollmentDocuments;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Documentos de la matrícula por correo, a pedido del personal: contratos
 * firmados, ficha de matrícula y manual del estudiante (parte 15.3 del plan
 * de mejoras).
 */
class EnrollmentDocumentsNotification extends BaseNotification
{
    use AttachesEnrollmentDocuments;

    public function __construct(protected Enrollment $enrollment)
    {
        $this->enrollment->loadMissing(['level.course', 'student:id,name']);
    }

    public function title(): string
    {
        return 'Documentos de tu matrícula';
    }

    public function lines(): array
    {
        return [
            "Adjuntamos los documentos de la matrícula de {$this->enrollment->student->name} en {$this->enrollment->level->course->name} {$this->enrollment->level->name}: los contratos firmados y el manual del estudiante.",
            'También puedes consultarlos en "Documentos" dentro de la plataforma.',
        ];
    }

    public function actionText(): ?string
    {
        return 'Ingresar a la plataforma';
    }

    public function actionUrl(): ?string
    {
        return route('login');
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        return $this->attachEnrollmentDocuments(parent::toMail($notifiable), $this->enrollment);
    }
}
