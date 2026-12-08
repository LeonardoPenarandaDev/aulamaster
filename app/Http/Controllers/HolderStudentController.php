<?php

namespace App\Http\Controllers;

use App\Actions\Academic\GetStudentTopicHistory;
use App\Actions\Dashboard\GetHolderDashboardData;
use App\Actions\Payments\GetAccountStatement;
use App\Models\Enrollment;
use App\Models\EvaluationResult;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Portal del titular (parte 19 del plan de mejoras): consulta, sin poder
 * modificar nada, la cartera y el informe académico de sus estudiantes.
 */
class HolderStudentController extends Controller
{
    public function __construct(
        protected GetAccountStatement $getAccountStatement,
        protected GetHolderDashboardData $getHolderData,
    ) {}

    public function show(Request $request, Student $student, GetStudentTopicHistory $getTopicHistory): Response
    {
        abort_unless($request->user()->heldStudents()->whereKey($student->id)->exists(), 403);

        $enrollments = $student->enrollments()
            ->with(['level:id,name,course_id,class_group', 'level.course:id,name'])
            ->where('status', '!=', 'cancelada')
            ->latest('start_date')
            ->get();

        $results = EvaluationResult::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->with('evaluation:id,name')
            ->orderBy('evaluated_at')
            ->get()
            ->groupBy('enrollment_id');

        $current = $student->currentEnrollment();
        $history = $getTopicHistory->handle($student);

        return Inertia::render('Portal/HolderStudent', [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'code' => $student->code,
                'photo_url' => $student->photo_url,
            ],
            'account' => $this->getAccountStatement->handle($student),
            'pendingPayments' => $this->getHolderData->pendingPayments($student)->values(),
            'paidPayments' => $student->payments()
                ->where('status', 'pagado')
                ->latest('paid_at')
                ->limit(12)
                ->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'concept' => $payment->concept,
                    'amount' => (float) $payment->final_amount,
                    'paid_at' => $payment->paid_at?->toDateString(),
                ]),
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'level' => trim("{$enrollment->level->course?->name} {$enrollment->level->name}"),
                'status' => $enrollment->status,
                'start_date' => $enrollment->start_date?->toDateString(),
                'progress' => round((float) $enrollment->progress_percentage),
                'hours' => "{$enrollment->accumulated_hours} / {$enrollment->required_hours}",
                'next_exam_date' => $enrollment->next_exam_date?->toDateString(),
                'results' => ($results->get($enrollment->id) ?? collect())->map(fn (EvaluationResult $result) => [
                    'evaluation' => $result->evaluation->name,
                    'date' => $result->evaluated_at?->toDateString(),
                    'grade' => $result->grade,
                    'result' => $result->result,
                ])->values(),
            ]),
            'attendance' => $history['summary'],
            'recentClasses' => array_slice($history['attendances'], 0, 10),
            'topics' => $current ? $getTopicHistory->topicsOfLevel($student, $current->level) : [],
        ]);
    }
}
