<?php

namespace App\Notifications;

use App\Models\Payment;

/**
 * Recordatorio amable para el titular cuando se genera, está por vencer o
 * venció una mensualidad de uno de sus estudiantes (parte 19 del plan de
 * mejoras; reutiliza el calendario de cobro de la parte 8).
 */
class AccountHolderPaymentNotification extends BaseNotification
{
    /**
     * @param  'generada'|'recordatorio'|'vencida'  $kind
     */
    public function __construct(protected Payment $payment, protected string $kind) {}

    public function title(): string
    {
        $student = $this->payment->student->name;

        return match ($this->kind) {
            'generada' => "Ya está disponible la mensualidad de {$student}",
            'recordatorio' => "Recordatorio amable: la mensualidad de {$student} vence pronto",
            default => "La mensualidad de {$student} está pendiente",
        };
    }

    public function lines(): array
    {
        $amount = '$'.number_format((float) $this->payment->final_amount, 0, ',', '.');
        $dueDate = $this->payment->due_date?->format('d/m/Y');

        return [
            match ($this->kind) {
                'generada' => "Se generó el cobro \"{$this->payment->concept}\" por {$amount}, con fecha límite el {$dueDate}.",
                'recordatorio' => "Te recordamos que \"{$this->payment->concept}\" por {$amount} vence el {$dueDate}.",
                default => "\"{$this->payment->concept}\" por {$amount} venció el {$dueDate}. Mientras esté pendiente, el estudiante no puede reservar clases.",
            },
            $this->kind === 'vencida'
                ? 'Si necesitas un acuerdo de pago, comunícate con nosotros. Si ya pagaste, ignora este mensaje.'
                : 'Si ya pagaste, ignora este mensaje. ¡Gracias!',
        ];
    }

    public function actionText(): ?string
    {
        return 'Ver estado de cuenta';
    }

    public function actionUrl(): ?string
    {
        return route('holder-students.show', $this->payment->student_id);
    }
}
