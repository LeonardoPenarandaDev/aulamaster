<?php

namespace App\Actions\Scheduling;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\LevelTopic;
use App\Models\Teacher;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Programación de un día en el formato de la institución ("ARCHIVO
 * UNIFICADO PARA PROGRAMACIÓN"): cada clase se muestra como
 * "E1: 9(1)" —código del nivel, número del tema y cuántas veces se ha
 * dictado ese tema en el nivel— con la habilidad que se trabaja, por aula
 * (presencial y virtual, mañana, tarde y noche) y por teacher y hora.
 */
class GetDailyProgramming
{
    /**
     * @return array{sessions: list<array<string, mixed>>, classrooms: array{presencial: list<array{id: int, name: string}>, virtual: list<array{id: int, name: string}>}, teachers: list<array{id: int, name: string}>, hours: list<int>}
     */
    public function handle(CarbonInterface $date): array
    {
        $sessions = ClassSession::query()
            ->with(['level:id,name,code,course_id,class_group', 'topic:id,course_id,class_group,name,position', 'teacher:id,name', 'classroom:id,name'])
            ->withCount('bookings')
            ->whereDate('date', $date->toDateString())
            ->where('status', '!=', 'cancelada')
            ->orderBy('start_time')
            ->get();

        $topicNumbers = $this->topicNumbers($sessions);

        $rows = $sessions->map(function (ClassSession $session) use ($topicNumbers) {
            $code = $session->level->code ?: $session->level->name;
            $topicNumber = $session->level_topic_id ? ($topicNumbers[$session->level_topic_id] ?? null) : null;
            $timesSeen = $session->level_topic_id ? $this->timesSeen($session) : null;
            $startHour = (int) substr($session->start_time, 0, 2);

            return [
                'id' => $session->id,
                'label' => $topicNumber !== null ? "{$code}: {$topicNumber}({$timesSeen})" : $code,
                'level' => $session->level->name,
                'topic' => $session->topic?->name,
                'skill' => $session->skill,
                'skill_label' => $session->skill ? ClassSession::SKILLS[$session->skill]['label'] : null,
                'color' => $session->skill ? ClassSession::SKILLS[$session->skill]['color'] : null,
                'modality' => $session->modality,
                'classroom_id' => $session->classroom_id,
                'classroom' => $session->classroom?->name,
                'teacher_id' => $session->teacher_id,
                'teacher' => $session->teacher?->name,
                'start_time' => substr($session->start_time, 0, 5),
                'end_time' => substr($session->end_time, 0, 5),
                'start_hour' => $startHour,
                'end_hour' => (int) ceil(((int) substr($session->end_time, 0, 2) * 60 + (int) substr($session->end_time, 3, 2)) / 60),
                'shift' => $startHour < 12 ? 'manana' : ($startHour < 18 ? 'tarde' : 'noche'),
                'booked_count' => $session->bookings_count,
                'status' => $session->status,
            ];
        });

        $presencialRooms = Classroom::query()
            ->where('status', 'disponible')
            ->orWhereIn('id', $rows->where('modality', 'presencial')->pluck('classroom_id'))
            ->orderBy('name')
            ->get(['id', 'name']);

        $teachers = Teacher::query()
            ->where('status', 'activo')
            ->orWhereIn('id', $rows->pluck('teacher_id')->filter())
            ->orderBy('name')
            ->get(['id', 'name']);

        $firstHour = min(7, $rows->min('start_hour') ?? 7);
        $lastHour = max(20, ($rows->max('end_hour') ?? 21) - 1);

        return [
            'sessions' => $rows->values()->all(),
            'classrooms' => [
                'presencial' => $presencialRooms->map(fn (Classroom $room) => ['id' => $room->id, 'name' => $room->name])->values()->all(),
                'virtual' => $rows->where('modality', 'virtual')->unique('classroom_id')->sortBy('classroom')
                    ->map(fn (array $row) => ['id' => $row['classroom_id'], 'name' => $row['classroom']])->values()->all(),
            ],
            'teachers' => $teachers->map(fn (Teacher $teacher) => ['id' => $teacher->id, 'name' => $teacher->name])->values()->all(),
            'hours' => range($firstHour, $lastHour),
        ];
    }

    /**
     * Número de cada tema dentro de su nivel (1 = el primero de la malla).
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, int>
     */
    private function topicNumbers(Collection $sessions): array
    {
        $numbers = [];

        $sessions->pluck('topic')->filter()->unique(fn (LevelTopic $topic) => $topic->course_id.'|'.$topic->class_group)
            ->each(function (LevelTopic $topic) use (&$numbers) {
                LevelTopic::query()->inGroup($topic->course_id, $topic->class_group)
                    ->orderBy('position')->orderBy('id')->pluck('id')
                    ->each(function (int $id, int $index) use (&$numbers) {
                        $numbers[$id] = $index + 1;
                    });
            });

        return $numbers;
    }

    /**
     * Cuántas veces se ha dictado el tema en el nivel, contando esta clase.
     */
    private function timesSeen(ClassSession $session): int
    {
        $date = $session->date->toDateString();

        return ClassSession::query()
            ->where('level_id', $session->level_id)
            ->where('level_topic_id', $session->level_topic_id)
            ->where('status', '!=', 'cancelada')
            ->where(fn ($query) => $query->whereDate('date', '<', $date)
                ->orWhere(fn ($sameDay) => $sameDay->whereDate('date', $date)->where('start_time', '<', $session->start_time)))
            ->count() + 1;
    }
}
