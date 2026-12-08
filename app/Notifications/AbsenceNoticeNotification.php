<?php

namespace App\Notifications;

use App\Models\Student;
use Illuminate\Support\Carbon;

/**
 * Aviso semanal de inasistencia para el estudiante y su acudiente (parte
 * 16.3 del plan de mejoras).
 */
class AbsenceNoticeNotification extends BaseNotification
{
    public function __construct(
        protected Student $student,
        protected Carbon $from,
        protected Carbon $to,
        protected int $absences,
    ) {}

    public function title(): string
    {
        return 'Te extrañamos en clase';
    }

    public function lines(): array
    {
        $classes = $this->absences === 1 ? '1 clase' : "{$this->absences} clases";

        return [
            "Registramos que {$this->student->name} faltó a {$classes} entre el {$this->from->format('d/m/Y')} y el {$this->to->format('d/m/Y')}.",
            '¿Todo bien? Escríbenos para ayudarte a ponerte al día y reprogramar las clases.',
        ];
    }

    public function actionText(): ?string
    {
        return 'Ver horarios';
    }

    public function actionUrl(): ?string
    {
        return route('login');
    }
}
