<?php

namespace App\Http\Controllers;

use App\Actions\Academic\GetStudentTopicHistory;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\EvaluationResult;
use App\Models\Level;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Seguimiento académico (partes 17.2 y 17.3 del plan de mejoras): los
 * estudiantes por nivel, fecha de inicio y fecha del próximo examen, y el
 * registro interno de cada uno (exámenes, nota diagnóstica, datos
 * personales, certificados y temas vistos).
 */
class AcademicTrackingController extends Controller
{
    /**
     * @var list<string>
     */
    private const ONGOING_STATUSES = ['pendiente', 'activa', 'en_recuperacion', 'extendida'];

    /**
     * @var array<string, string>
     */
    private const SORTS = [
        'proximo_examen' => 'next_exam_date',
        'inicio' => 'start_date',
    ];

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'level_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(array_keys(self::SORTS))],
        ]);
        $sort = $filters['sort'] ?? 'proximo_examen';

        $enrollments = Enrollment::query()
            ->whereIn('status', self::ONGOING_STATUSES)
            ->with(['student:id,code,name', 'level:id,name,course_id,color', 'level.course:id,name'])
            ->when($filters['level_id'] ?? null, fn ($query, $levelId) => $query->where('level_id', $levelId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereHas('student', fn ($students) => $students
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            // Sin fecha van al final.
            ->orderByRaw(self::SORTS[$sort].' is null')
            ->orderBy(self::SORTS[$sort])
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'student' => $enrollment->student->only(['id', 'code', 'name']),
                'level' => trim("{$enrollment->level->course?->name} {$enrollment->level->name}"),
                'level_color' => $enrollment->level->color,
                'status' => $enrollment->status,
                'start_date' => $enrollment->start_date?->toDateString(),
                'next_exam_date' => $enrollment->next_exam_date?->toDateString(),
                'progress' => $enrollment->progress_percentage,
            ]);

        return Inertia::render('AcademicTracking/Index', [
            'enrollments' => $enrollments,
            'levels' => Level::query()->with('course:id,name')->inRouteOrder()->get(['id', 'name', 'course_id']),
            'filters' => ['level_id' => $filters['level_id'] ?? null, 'search' => $filters['search'] ?? '', 'sort' => $sort],
        ]);
    }

    public function show(Request $request, Student $student, GetStudentTopicHistory $getTopicHistory): Response
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'level_id' => ['nullable', 'integer'],
            'topic_id' => ['nullable', 'integer'],
        ]);

        $enrollments = $student->enrollments()
            ->with(['level:id,name,course_id', 'level.course:id,name'])
            ->latest('start_date')
            ->get();

        $results = EvaluationResult::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->with('evaluation:id,name')
            ->orderBy('evaluated_at')
            ->get()
            ->groupBy('enrollment_id');

        $certificateRequests = DocumentRequest::query()
            ->where('student_id', $student->id)
            ->where('type', 'certificado')
            ->get()
            ->keyBy('enrollment_id');

        return Inertia::render('AcademicTracking/Show', [
            'student' => [
                ...$student->only(['id', 'code', 'name', 'document_type', 'document', 'email', 'phone', 'address', 'guardian_name', 'guardian_phone', 'guardian_email', 'academic_notes', 'photo_url']),
                'birth_date' => $student->birth_date?->toDateString(),
                'is_minor' => $student->isMinor(),
                'diagnostic_grade' => $student->diagnostic_grade,
                'diagnostic_date' => $student->diagnostic_date?->toDateString(),
            ],
            'enrollments' => $enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->id,
                'level' => trim("{$enrollment->level->course?->name} {$enrollment->level->name}"),
                'level_id' => $enrollment->level_id,
                'status' => $enrollment->status,
                'start_date' => $enrollment->start_date?->toDateString(),
                'end_date' => $enrollment->actual_end_date?->toDateString(),
                'next_exam_date' => $enrollment->next_exam_date?->toDateString(),
                'hours' => "{$enrollment->accumulated_hours} / {$enrollment->required_hours}",
                'results' => ($results->get($enrollment->id) ?? collect())->map(fn (EvaluationResult $result) => [
                    'evaluation' => $result->evaluation->name,
                    'date' => $result->evaluated_at?->toDateString(),
                    'grade' => $result->grade,
                    'result' => $result->result,
                    'attempt' => $result->attempt_number,
                    'is_recovery' => (bool) $result->is_recovery,
                ])->values(),
                'certificate' => $enrollment->status === 'aprobada' ? [
                    'requested' => $certificateRequests->has($enrollment->id),
                    'request_status' => $certificateRequests->get($enrollment->id)?->status,
                    'delivered_at' => $enrollment->certificate_delivered_at?->toDateString(),
                ] : null,
            ]),
            'history' => $getTopicHistory->handle(
                $student,
                isset($filters['from']) ? Carbon::parse($filters['from']) : null,
                isset($filters['to']) ? Carbon::parse($filters['to']) : null,
                $filters['level_id'] ?? null,
                $filters['topic_id'] ?? null,
            ),
            'filters' => [
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
                'level_id' => $filters['level_id'] ?? '',
                'topic_id' => $filters['topic_id'] ?? '',
            ],
        ]);
    }

    public function updateStudent(Request $request, Student $student): RedirectResponse
    {
        $student->update($request->validate([
            'diagnostic_grade' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'diagnostic_date' => ['nullable', 'date'],
            'academic_notes' => ['nullable', 'string', 'max:5000'],
        ], [], ['diagnostic_grade' => 'nota diagnóstica', 'diagnostic_date' => 'fecha del diagnóstico', 'academic_notes' => 'observaciones']));

        return back()->with('success', 'Registro académico actualizado.');
    }

    public function updateEnrollment(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'next_exam_date' => ['sometimes', 'nullable', 'date'],
            'certificate_delivered' => ['sometimes', 'boolean'],
        ], [], ['next_exam_date' => 'fecha del próximo examen']);

        if (array_key_exists('next_exam_date', $validated)) {
            $enrollment->next_exam_date = $validated['next_exam_date'];
        }

        if (array_key_exists('certificate_delivered', $validated)) {
            abort_unless($enrollment->status === 'aprobada', 422, 'Solo se entrega certificado de un nivel aprobado.');
            $enrollment->certificate_delivered_at = $validated['certificate_delivered'] ? now() : null;
        }

        $enrollment->save();

        return back()->with('success', 'Matrícula actualizada.');
    }
}
