<?php

namespace App\Actions\Payments;

use App\Models\Course;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Dashboard de Cartera (parte 18.3 del plan de mejoras): todo lo que se le
 * debe a la institución, separado en vencido (la misma regla de "Cartera
 * en mora") y por vencer, con la antigüedad de lo vencido, el programa y
 * el tipo de cobro.
 */
class GetPortfolioSummary
{
    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'matricula' => 'Matrículas',
        'mensualidad' => 'Mensualidades',
        'otro' => 'Otros cobros',
    ];

    /**
     * @return array{
     *     totals: array{total: float, overdue: float, upcoming: float, students: int, overdue_students: int},
     *     aging: list<array{label: string, amount: float, count: int}>,
     *     by_program: list<array{label: string, overdue: float, upcoming: float}>,
     *     by_type: list<array{label: string, overdue: float, upcoming: float}>,
     *     upcoming_by_month: list<array{month: string, amount: float}>
     * }
     */
    public function handle(?CarbonInterface $today = null): array
    {
        $today = ($today ?? now())->copy()->startOfDay();

        $overdue = Payment::query()->overdue()->with('enrollment.level.course:id,program')->get();
        $upcoming = Payment::query()->where('status', 'pendiente')->with('enrollment.level.course:id,program')->get();

        return [
            'totals' => [
                'total' => (float) ($overdue->sum('final_amount') + $upcoming->sum('final_amount')),
                'overdue' => (float) $overdue->sum('final_amount'),
                'upcoming' => (float) $upcoming->sum('final_amount'),
                'students' => $overdue->concat($upcoming)->pluck('student_id')->unique()->count(),
                'overdue_students' => $overdue->pluck('student_id')->unique()->count(),
            ],
            'aging' => $this->aging($overdue, $today),
            'by_program' => $this->split($overdue, $upcoming, fn (Payment $payment) => $payment->enrollment?->level?->course?->program, [...Course::PROGRAMS, '' => 'Sin programa']),
            'by_type' => $this->split($overdue, $upcoming, fn (Payment $payment) => $payment->type, self::TYPES),
            'upcoming_by_month' => $upcoming
                ->groupBy(fn (Payment $payment) => ($payment->due_date ?? $payment->created_at)->format('Y-m'))
                ->sortKeys()
                ->map(fn (Collection $payments, string $month) => ['month' => $month, 'amount' => (float) $payments->sum('final_amount')])
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, Payment>  $overdue
     * @return list<array{label: string, amount: float, count: int}>
     */
    private function aging(Collection $overdue, CarbonInterface $today): array
    {
        $buckets = ['1 a 30 días' => [1, 30], '31 a 60 días' => [31, 60], '61 a 90 días' => [61, 90], 'Más de 90 días' => [91, PHP_INT_MAX]];

        return collect($buckets)
            ->map(function (array $range, string $label) use ($overdue, $today) {
                $payments = $overdue->filter(function (Payment $payment) use ($range, $today) {
                    $days = max(1, (int) ($payment->due_date ?? $payment->created_at)->copy()->startOfDay()->diffInDays($today));

                    return $days >= $range[0] && $days <= $range[1];
                });

                return ['label' => $label, 'amount' => (float) $payments->sum('final_amount'), 'count' => $payments->count()];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Payment>  $overdue
     * @param  Collection<int, Payment>  $upcoming
     * @param  callable(Payment): ?string  $keyOf
     * @param  array<string, string>  $labels
     * @return list<array{label: string, overdue: float, upcoming: float}>
     */
    private function split(Collection $overdue, Collection $upcoming, callable $keyOf, array $labels): array
    {
        $sumBy = fn (Collection $payments) => $payments->groupBy(fn (Payment $payment) => (string) $keyOf($payment))->map->sum('final_amount');
        $overdueBy = $sumBy($overdue);
        $upcomingBy = $sumBy($upcoming);

        return collect($labels)
            ->map(fn (string $label, string $key) => [
                'label' => $label,
                'overdue' => (float) ($overdueBy[$key] ?? 0),
                'upcoming' => (float) ($upcomingBy[$key] ?? 0),
            ])
            ->filter(fn (array $row) => $row['overdue'] > 0 || $row['upcoming'] > 0)
            ->values()
            ->all();
    }
}
