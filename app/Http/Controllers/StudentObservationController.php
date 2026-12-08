<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudentObservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Observaciones del personal administrativo por estudiante, separadas por
 * área: Cartera y Programación (parte 18.2 del plan de mejoras). Cada quien
 * borra las suyas; el admin, cualquiera.
 */
class StudentObservationController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'area' => ['nullable', Rule::in(array_keys(StudentObservation::AREAS))],
            'student_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return Inertia::render('StudentObservations/Index', [
            'observations' => StudentObservation::query()
                ->with(['student:id,code,name', 'author:id,name'])
                ->when($filters['area'] ?? null, fn ($query, $area) => $query->where('area', $area))
                ->when($filters['student_id'] ?? null, fn ($query, $studentId) => $query->where('student_id', $studentId))
                ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereHas('student', fn ($students) => $students
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")))
                ->latest()
                ->latest('id')
                ->paginate(25)
                ->withQueryString()
                ->through(fn (StudentObservation $observation) => [
                    'id' => $observation->id,
                    'student' => $observation->student->only(['id', 'code', 'name']),
                    'area' => $observation->area,
                    'body' => $observation->body,
                    'author' => $observation->author?->name,
                    'created_at' => $observation->created_at->format('Y-m-d H:i'),
                    'can_delete' => $this->canDelete($request, $observation),
                ]),
            'students' => Student::query()->orderBy('name')->get(['id', 'code', 'name']),
            'areas' => StudentObservation::AREAS,
            'filters' => [
                'area' => $filters['area'] ?? '',
                'student_id' => isset($filters['student_id']) ? (int) $filters['student_id'] : null,
                'search' => $filters['search'] ?? '',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'exists:students,id'],
            'area' => ['required', Rule::in(array_keys(StudentObservation::AREAS))],
            'body' => ['required', 'string', 'max:2000'],
        ], [], ['student_id' => 'estudiante', 'area' => 'área', 'body' => 'observación']);

        StudentObservation::create([...$validated, 'user_id' => $request->user()->id]);

        return back()->with('success', 'Observación guardada.');
    }

    public function destroy(Request $request, StudentObservation $studentObservation): RedirectResponse
    {
        abort_unless($this->canDelete($request, $studentObservation), 403);

        $studentObservation->delete();

        return back()->with('success', 'Observación eliminada.');
    }

    private function canDelete(Request $request, StudentObservation $observation): bool
    {
        return $request->user()->hasRole('admin') || $observation->user_id === $request->user()->id;
    }
}
