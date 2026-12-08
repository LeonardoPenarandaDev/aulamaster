<?php

namespace App\Actions\Dashboard;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Teacher;

class GetAdminDashboardStats
{
    /**
     * Indicadores del dashboard administrativo (sección 35 del plan).
     *
     * @return array<string, int|float|list<array{key: string, label: string, count: int}>>
     */
    public function handle(): array
    {
        return [
            'active_students' => Student::where('status', 'activo')->count(),
            'active_courses' => Course::where('status', 'activo')->count(),
            'teachers' => Teacher::where('status', 'activo')->count(),
            'classrooms' => Classroom::count(),
            'classes_today' => ClassSession::whereDate('date', today())->count(),
            'attendances_today' => Attendance::whereDate('class_date', today())->count(),
            'pending_evaluations' => $this->countPendingEvaluations(),
            'students_in_recovery' => Enrollment::where('status', 'en_recuperacion')->distinct('student_id')->count('student_id'),
            'students_with_overdue_payments' => Payment::where('status', 'vencido')->distinct('student_id')->count('student_id'),
            'income_this_month' => (float) Payment::where('status', 'pagado')
                ->whereBetween('paid_at', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('final_amount'),
            'students_by_program' => $this->countActiveStudentsByProgram(),
        ];
    }

    /**
     * Estudiantes activos por programa (parte 18.3 del plan de mejoras),
     * según el curso de su matrícula en curso. Un estudiante con niveles en
     * dos programas cuenta en ambos.
     *
     * @return list<array{key: string, label: string, count: int}>
     */
    protected function countActiveStudentsByProgram(): array
    {
        $programsByStudent = Enrollment::query()
            ->whereIn('enrollments.status', ['pendiente', 'activa', 'en_recuperacion', 'extendida'])
            ->whereHas('student', fn ($query) => $query->where('students.status', 'activo'))
            ->join('levels', 'levels.id', '=', 'enrollments.level_id')
            ->join('courses', 'courses.id', '=', 'levels.course_id')
            ->get(['enrollments.student_id', 'courses.program'])
            ->groupBy('student_id')
            ->map(fn ($rows) => $rows->pluck('program')->filter()->unique());

        $rows = collect(Course::PROGRAMS)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'count' => $programsByStudent->filter(fn ($programs) => $programs->contains($key))->count(),
            ])
            ->values();

        $withoutProgram = Student::where('status', 'activo')->count()
            - $programsByStudent->filter(fn ($programs) => $programs->isNotEmpty())->count();

        return $rows->push(['key' => 'sin_programa', 'label' => 'Sin programa', 'count' => max(0, $withoutProgram)])->all();
    }

    /**
     * Evaluaciones activas de un nivel que un estudiante apto todavía no ha presentado.
     */
    protected function countPendingEvaluations(): int
    {
        $enrollments = Enrollment::query()
            ->whereIn('status', ['activa', 'en_recuperacion', 'extendida'])
            ->whereColumn('accumulated_hours', '>=', 'required_hours')
            ->with('level.evaluations')
            ->get();

        $pending = 0;

        foreach ($enrollments as $enrollment) {
            $presentedEvaluationIds = $enrollment->evaluationResults()->pluck('evaluation_id')->unique();

            $pending += $enrollment->level->evaluations
                ->where('status', 'activo')
                ->whereNotIn('id', $presentedEvaluationIds)
                ->count();
        }

        return $pending;
    }
}
