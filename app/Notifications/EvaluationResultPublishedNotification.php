<?php

namespace App\Notifications;

use App\Models\EvaluationResult;

/**
 * Aviso al estudiante cuando se carga el resultado aprobado de un examen
 * (parte 16.2 del plan de mejoras). Los exámenes perdidos usan
 * EvaluationFailedNotification, que explica la recuperación.
 */
class EvaluationResultPublishedNotification extends BaseNotification
{
    public function __construct(protected EvaluationResult $result)
    {
        $this->result->loadMissing('evaluation');
    }

    public function title(): string
    {
        return 'Resultado de tu examen';
    }

    public function lines(): array
    {
        return [
            "Aprobaste {$this->result->evaluation->name} con nota {$this->result->grade}. ¡Felicitaciones!",
        ];
    }

    public function actionText(): ?string
    {
        return 'Ver mi progreso';
    }

    public function actionUrl(): ?string
    {
        return route('dashboard');
    }
}
