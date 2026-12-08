<?php

namespace App\Actions\Dashboard;

use App\Actions\Payments\GetAccountStatement;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Inicio del titular (parte 19 del plan de mejoras): cada uno de sus
 * estudiantes con el nivel, el avance y el estado de cuenta.
 */
class GetHolderDashboardData
{
    public function __construct(protected GetAccountStatement $getAccountStatement) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(User $holder): array
    {
        return $holder->heldStudents()
            ->orderBy('name')
            ->get()
            ->map(function (Student $student) {
                $enrollment = $student->currentEnrollment();
                $pending = $this->pendingPayments($student);

                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'code' => $student->code,
                    'photo_url' => $student->photo_url,
                    'level' => $enrollment ? trim("{$enrollment->level->course?->name} {$enrollment->level->name}") : null,
                    'progress' => $enrollment ? round((float) $enrollment->progress_percentage) : null,
                    'account' => $this->getAccountStatement->handle($student),
                    'next_payment' => $pending->first(),
                    'overdue_count' => $pending->where('status', 'vencido')->count(),
                ];
            })
            ->all();
    }

    /**
     * Cobros pendientes y vencidos del estudiante, del más antiguo al más
     * reciente.
     *
     * @return Collection<int, array{id: int, concept: string, amount: float, due_date: string|null, status: string}>
     */
    public function pendingPayments(Student $student): Collection
    {
        return $student->payments()
            ->whereIn('status', ['vencido', 'pendiente'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->get()
            ->map(fn (Payment $payment) => [
                'id' => $payment->id,
                'concept' => $payment->concept,
                'amount' => (float) $payment->final_amount,
                'due_date' => $payment->due_date?->toDateString(),
                'status' => $payment->status,
            ]);
    }
}
