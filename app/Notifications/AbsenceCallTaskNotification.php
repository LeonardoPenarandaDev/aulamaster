<?php

namespace App\Notifications;

use App\Models\AbsenceCallTask;

/**
 * "Llamar estudiante código…" para el personal (parte 16.3 del plan de
 * mejoras).
 */
class AbsenceCallTaskNotification extends BaseNotification
{
    public function __construct(protected AbsenceCallTask $task)
    {
        $this->task->loadMissing('student:id,code,name');
    }

    public function title(): string
    {
        return "Llamar estudiante código {$this->task->student->code}";
    }

    public function lines(): array
    {
        return [
            "{$this->task->student->name} sigue faltando a clase después de {$this->task->notices_count} avisos de inasistencia.",
        ];
    }

    public function actionText(): ?string
    {
        return 'Ver llamadas pendientes';
    }

    public function actionUrl(): ?string
    {
        return route('absence-call-tasks.index');
    }

    /**
     * @return array<int, string>
     */
    public function via(mixed $notifiable): array
    {
        return ['database'];
    }
}
