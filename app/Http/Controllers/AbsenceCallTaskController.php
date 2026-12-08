<?php

namespace App\Http\Controllers;

use App\Models\AbsenceCallTask;
use App\Models\AbsenceNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Llamadas pendientes a estudiantes que siguen faltando después de dos
 * avisos de inasistencia (parte 16.3 del plan de mejoras).
 */
class AbsenceCallTaskController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status') === 'hecha' ? 'hecha' : 'pendiente';

        return Inertia::render('AbsenceCallTasks/Index', [
            'tasks' => AbsenceCallTask::query()
                ->where('status', $status)
                ->with(['student:id,code,name,phone,birth_date,guardian_name,guardian_phone', 'completedBy:id,name'])
                ->when($status === 'hecha', fn ($query) => $query->latest('completed_at'), fn ($query) => $query->oldest())
                ->paginate(20)
                ->withQueryString()
                ->through(fn (AbsenceCallTask $task) => [
                    'id' => $task->id,
                    'student' => [
                        'code' => $task->student->code,
                        'name' => $task->student->name,
                        'phone' => $task->student->phone,
                        'is_minor' => $task->student->isMinor(),
                        'guardian_name' => $task->student->guardian_name,
                        'guardian_phone' => $task->student->guardian_phone,
                    ],
                    'notices_count' => $task->notices_count,
                    'last_notices' => AbsenceNotice::query()
                        ->where('student_id', $task->student_id)
                        ->latest('week_start')
                        ->limit(3)
                        ->get(['week_start', 'absences_count'])
                        ->map(fn (AbsenceNotice $notice) => ['week_start' => $notice->week_start->toDateString(), 'absences' => $notice->absences_count]),
                    'outcome' => $task->outcome ? AbsenceCallTask::OUTCOMES[$task->outcome] ?? $task->outcome : null,
                    'notes' => $task->notes,
                    'completed_by' => $task->completedBy?->name,
                    'completed_at' => $task->completed_at?->format('Y-m-d H:i'),
                    'created_at' => $task->created_at->toDateString(),
                ]),
            'outcomes' => AbsenceCallTask::OUTCOMES,
            'filters' => ['status' => $status],
        ]);
    }

    public function complete(Request $request, AbsenceCallTask $absenceCallTask): RedirectResponse
    {
        if ($absenceCallTask->status !== 'pendiente') {
            throw ValidationException::withMessages(['outcome' => 'Esta llamada ya se registró.']);
        }

        $validated = $request->validate([
            'outcome' => ['required', Rule::in(array_keys(AbsenceCallTask::OUTCOMES))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], ['outcome' => 'resultado', 'notes' => 'nota']);

        $absenceCallTask->update([
            ...$validated,
            'status' => 'hecha',
            'completed_by_id' => $request->user()->id,
            'completed_at' => now(),
        ]);

        return back()->with('success', 'Llamada registrada.');
    }
}
