<?php

namespace App\Actions\Academic;

use App\Models\Attendance;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Student;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Asistencias de un estudiante y los temas que ha visto: en qué fechas y
 * cuántas veces vio cada uno (parte 17.2 del plan de mejoras). Un tema
 * cuenta como visto cuando el estudiante asistió (estado efectivo
 * "presente") a una clase con ese tema.
 */
class GetStudentTopicHistory
{
    /**
     * @return array{
     *     attendances: list<array{date: string, status: string, level: string, topic: string|null}>,
     *     topics: list<array{id: int, name: string, level: string, times: int, dates: list<string>}>,
     *     summary: array{present: int, absent: int, excused: int}
     * }
     */
    public function handle(Student $student, ?Carbon $from = null, ?Carbon $to = null, ?int $levelId = null, ?int $topicId = null): array
    {
        $attendances = $this->attendances($student, $from, $to, $levelId);
        $present = $attendances->filter(fn (Attendance $attendance) => $attendance->effective_status === 'presente');

        $topics = $present
            ->filter(fn (Attendance $attendance) => $attendance->classSession?->topic)
            ->when($topicId, fn (Collection $items) => $items->filter(fn (Attendance $attendance) => $attendance->classSession->level_topic_id === $topicId))
            ->groupBy(fn (Attendance $attendance) => $attendance->classSession->level_topic_id)
            ->map(function (Collection $items) {
                $topic = $items->first()->classSession->topic;

                return [
                    'id' => $topic->id,
                    'name' => $topic->name,
                    'level' => $topic->class_group,
                    'times' => $items->count(),
                    'dates' => $items->map(fn (Attendance $attendance) => $attendance->class_date->toDateString())->sort()->values()->all(),
                ];
            })
            ->sortBy([['level', 'asc'], ['name', 'asc']])
            ->values()
            ->all();

        return [
            'attendances' => $attendances
                ->when($topicId, fn (Collection $items) => $items->filter(fn (Attendance $attendance) => $attendance->classSession?->level_topic_id === $topicId))
                ->map(fn (Attendance $attendance) => [
                    'date' => $attendance->class_date->toDateString(),
                    'status' => $attendance->effective_status,
                    'level' => $attendance->classSession?->level?->name ?? '',
                    'topic' => $attendance->classSession?->topic?->name,
                ])
                ->values()
                ->all(),
            'topics' => $topics,
            'summary' => [
                'present' => $present->count(),
                'absent' => $attendances->where('effective_status', 'ausente')->count(),
                'excused' => $attendances->where('effective_status', 'excusado')->count(),
            ],
        ];
    }

    /**
     * Temas del nivel con cuántas veces los vio el estudiante, para que sepa
     * cuáles le faltan.
     *
     * @return list<array{id: int, name: string, skills: list<string>, times: int, last_date: string|null}>
     */
    public function topicsOfLevel(Student $student, Level $level): array
    {
        $seen = $this->attendances($student)
            ->filter(fn (Attendance $attendance) => $attendance->effective_status === 'presente' && $attendance->classSession?->level_topic_id)
            ->groupBy(fn (Attendance $attendance) => $attendance->classSession->level_topic_id);

        return $level->topics()
            ->map(fn (LevelTopic $topic) => [
                'id' => $topic->id,
                'name' => $topic->name,
                'skills' => $topic->skillLabels(),
                'times' => $seen->get($topic->id)?->count() ?? 0,
                'last_date' => $seen->get($topic->id)?->max(fn (Attendance $attendance) => $attendance->class_date->toDateString()),
            ])
            ->values()
            ->all();
    }

    /**
     * @return Collection<int, Attendance>
     */
    private function attendances(Student $student, ?Carbon $from = null, ?Carbon $to = null, ?int $levelId = null): Collection
    {
        return Attendance::query()
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->id))
            ->when($from, fn ($query) => $query->whereDate('class_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('class_date', '<=', $to))
            ->when($levelId, fn ($query) => $query->whereHas('classSession', fn ($sessions) => $sessions->where('level_id', $levelId)))
            ->with(['classSession.topic:id,name,class_group', 'classSession.level:id,name', 'corrections'])
            ->orderByDesc('class_date')
            ->get();
    }
}
