<?php

namespace App\Http\Controllers;

use App\Models\ClassPlan;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Planeación de clases (parte 17.4 del plan de mejoras): cada teacher
 * planea sus clases por fecha y nivel; el admin y el coordinador ven las de
 * todos y pueden filtrar por teacher.
 */
class ClassPlanController extends Controller
{
    public function index(Request $request): Response
    {
        $teacher = $this->ownTeacher($request);
        $isStaff = $teacher === null;
        $teacherFilter = $isStaff ? ($request->integer('teacher_id') ?: null) : $teacher->id;
        $month = $request->input('month', now()->format('Y-m'));
        abort_unless(preg_match('/^\d{4}-\d{2}$/', (string) $month) === 1, 422);
        $firstDay = Carbon::parse("{$month}-01")->startOfMonth();

        $plans = ClassPlan::query()
            ->with(['teacher:id,name', 'level:id,name', 'topic:id,name'])
            ->when($teacherFilter, fn ($query, $teacherId) => $query->where('teacher_id', $teacherId))
            ->whereBetween('date', [$firstDay->toDateString(), $firstDay->copy()->endOfMonth()->toDateString()])
            ->orderBy('date')
            ->get()
            ->map(fn (ClassPlan $plan) => [
                'id' => $plan->id,
                'date' => $plan->date->toDateString(),
                'title' => $plan->title,
                'teacher' => $plan->teacher->name,
                'level_id' => $plan->level_id,
                'level' => $plan->level?->name,
                'level_topic_id' => $plan->level_topic_id,
                'topic' => $plan->topic?->name,
                'objectives' => $plan->objectives,
                'activities' => $plan->activities,
                'resources' => $plan->resources,
                'notes' => $plan->notes,
                'can_edit' => $teacher !== null && $plan->teacher_id === $teacher->id,
            ]);

        $levels = $teacher
            ? $teacher->levels()->with('course:id,name')->inRouteOrder()->get(['levels.id', 'levels.name', 'levels.course_id', 'levels.class_group'])
            : Level::query()->with('course:id,name')->inRouteOrder()->get(['id', 'name', 'course_id', 'class_group']);

        return Inertia::render('ClassPlans/Index', [
            'plans' => $plans,
            'levels' => $levels->map(fn (Level $level) => [
                'id' => $level->id,
                'name' => $level->name,
                'course' => $level->course,
                'topics' => $level->topics()->map(fn (LevelTopic $topic) => ['id' => $topic->id, 'name' => $topic->name])->values(),
            ]),
            'teachers' => $isStaff ? Teacher::query()->orderBy('name')->get(['id', 'name']) : [],
            'canCreate' => ! $isStaff,
            'filters' => ['month' => $month, 'teacher_id' => $isStaff ? $teacherFilter : null],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $teacher = $this->ownTeacher($request);
        abort_unless($teacher, 403, 'Solo los teachers registran planeaciones.');

        ClassPlan::create([...$this->validatePlan($request), 'teacher_id' => $teacher->id]);

        return back()->with('success', __('Planeación guardada.'));
    }

    public function update(Request $request, ClassPlan $classPlan): RedirectResponse
    {
        $this->authorizeOwner($request, $classPlan);

        $classPlan->update($this->validatePlan($request));

        return back()->with('success', __('Planeación actualizada.'));
    }

    public function destroy(Request $request, ClassPlan $classPlan): RedirectResponse
    {
        $this->authorizeOwner($request, $classPlan);

        $classPlan->delete();

        return back()->with('success', __('Planeación eliminada.'));
    }

    /**
     * El teacher de la cuenta, o null si es del personal académico.
     */
    private function ownTeacher(Request $request): ?Teacher
    {
        return $request->user()->hasRole('profesor') ? $request->user()->teacher : null;
    }

    private function authorizeOwner(Request $request, ClassPlan $classPlan): void
    {
        abort_unless($this->ownTeacher($request)?->id === $classPlan->teacher_id, 403);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePlan(Request $request): array
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:255'],
            'level_id' => ['nullable', 'exists:levels,id'],
            'level_topic_id' => ['nullable', 'exists:level_topics,id'],
            'objectives' => ['nullable', 'string', 'max:5000'],
            'activities' => ['nullable', 'string', 'max:5000'],
            'resources' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'date' => 'fecha', 'title' => 'título', 'level_id' => 'nivel', 'level_topic_id' => 'tema',
            'objectives' => 'objetivos', 'activities' => 'actividades', 'resources' => 'recursos', 'notes' => 'observaciones',
        ]);

        if (! empty($validated['level_topic_id'])) {
            $level = isset($validated['level_id']) ? Level::find($validated['level_id']) : null;
            $topic = LevelTopic::find($validated['level_topic_id']);

            if (! $level || ! $topic->belongsToLevelGroup($level)) {
                throw ValidationException::withMessages(['level_topic_id' => __('El tema debe ser del nivel elegido.')]);
            }
        }

        return $validated;
    }
}
