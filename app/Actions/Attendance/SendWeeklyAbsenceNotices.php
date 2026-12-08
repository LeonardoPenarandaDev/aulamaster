<?php

namespace App\Actions\Attendance;

use App\Actions\Notifications\NotifyStaff;
use App\Models\AbsenceCallTask;
use App\Models\AbsenceNotice;
use App\Models\Student;
use App\Notifications\AbsenceCallTaskNotification;
use App\Notifications\AbsenceNoticeNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

/**
 * Aviso semanal de inasistencia (parte 16.3 del plan de mejoras): a quien
 * faltó a clase la semana anterior le llega un aviso, a él y a su
 * acudiente. Si ya recibió dos avisos seguidos y vuelve a faltar, el
 * personal recibe la tarea "Llamar estudiante código…". Las faltas
 * excusadas no cuentan.
 */
class SendWeeklyAbsenceNotices
{
    /**
     * Avisos seguidos que se envían antes de pedir que alguien llame.
     */
    public const NOTICES_BEFORE_CALL = 2;

    /**
     * Matrículas en curso: solo se avisa a quien está estudiando.
     *
     * @var list<string>
     */
    private const ONGOING_STATUSES = ['activa', 'en_recuperacion', 'extendida'];

    /**
     * Roles que ven y atienden las llamadas pendientes.
     *
     * @var list<string>
     */
    public const CALL_ROLES = ['admin', 'coordinador', 'secretaria'];

    public function __construct(
        private GetStudentsWithAbsences $getStudentsWithAbsences,
        private NotifyStaff $notifyStaff,
    ) {}

    /**
     * @return array{notices: int, call_tasks: int}
     */
    public function handle(Carbon $weekStart): array
    {
        $from = $weekStart->copy()->startOfWeek();
        $to = $from->copy()->endOfWeek();
        $result = ['notices' => 0, 'call_tasks' => 0];

        $rows = $this->getStudentsWithAbsences->handle($from, $to, ['ausente'])
            ->filter(fn (array $row) => $row['absent_count'] > 0);

        $students = Student::query()
            ->whereIn('id', $rows->pluck('student.id'))
            ->whereHas('enrollments', fn ($query) => $query->whereIn('status', self::ONGOING_STATUSES))
            ->with('user')
            ->get()
            ->keyBy('id');

        foreach ($rows as $row) {
            $student = $students->get($row['student']['id']);

            if (! $student || AbsenceNotice::query()->where('student_id', $student->id)->whereDate('week_start', $from)->exists()) {
                continue;
            }

            $previousNotices = $this->consecutivePreviousNotices($student, $from);

            AbsenceNotice::create([
                'student_id' => $student->id,
                'week_start' => $from->toDateString(),
                'absences_count' => $row['absent_count'],
                'recipients' => $this->notify($student, new AbsenceNoticeNotification($student, $from, $to, $row['absent_count'])),
            ]);
            $result['notices']++;

            if ($previousNotices >= self::NOTICES_BEFORE_CALL && $this->createCallTask($student, $previousNotices)) {
                $result['call_tasks']++;
            }
        }

        return $result;
    }

    /**
     * Semanas seguidas, justo antes de esta, en las que ya se le avisó.
     */
    private function consecutivePreviousNotices(Student $student, Carbon $weekStart): int
    {
        $weeks = AbsenceNotice::query()
            ->where('student_id', $student->id)
            ->whereDate('week_start', '<', $weekStart)
            ->orderByDesc('week_start')
            ->pluck('week_start');

        $count = 0;
        $expected = $weekStart->copy()->subWeek();

        foreach ($weeks as $week) {
            if (! $week->isSameDay($expected)) {
                break;
            }

            $count++;
            $expected->subWeek();
        }

        return $count;
    }

    /**
     * Al estudiante (a su cuenta o a su correo) y al acudiente, si tiene
     * correo distinto.
     *
     * @return list<string>
     */
    private function notify(Student $student, AbsenceNoticeNotification $notification): array
    {
        $recipients = [];

        if ($student->user) {
            $student->user->notify($notification);
            $recipients[] = $student->user->email;
        } elseif ($student->email) {
            Notification::route('mail', $student->email)->notify($notification);
            $recipients[] = $student->email;
        }

        if ($student->guardian_email && ! in_array($student->guardian_email, $recipients, true)) {
            Notification::route('mail', $student->guardian_email)->notify($notification);
            $recipients[] = $student->guardian_email;
        }

        return $recipients;
    }

    private function createCallTask(Student $student, int $previousNotices): bool
    {
        if (AbsenceCallTask::query()->where('student_id', $student->id)->where('status', 'pendiente')->exists()) {
            return false;
        }

        $task = AbsenceCallTask::create([
            'student_id' => $student->id,
            'notices_count' => $previousNotices,
            'status' => 'pendiente',
        ]);

        $this->notifyStaff->handle(self::CALL_ROLES, new AbsenceCallTaskNotification($task));

        return true;
    }
}
