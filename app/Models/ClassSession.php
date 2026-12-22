<?php

namespace App\Models;

use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Fillable([
    'class_schedule_id',
    'level_id',
    'level_topic_id',
    'skill',
    'teacher_id',
    'classroom_id',
    'modality',
    'meeting_url',
    'date',
    'start_time',
    'end_time',
    'status',
    'notes',
])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /**
     * Habilidad que se trabaja en la clase, con el color de la leyenda del
     * formato de programación de la institución.
     *
     * @var array<string, array{label: string, color: string}>
     */
    public const SKILLS = [
        'listening' => ['label' => 'Listening', 'color' => '#FFCCFF'],
        'speaking' => ['label' => 'Speaking', 'color' => '#FFCC99'],
        'reading' => ['label' => 'Reading', 'color' => '#33CCFF'],
        'writing' => ['label' => 'Writing', 'color' => '#92D050'],
        'conversacional' => ['label' => 'Conversacional', 'color' => '#FFFF00'],
        'vocabulario' => ['label' => 'Vocabulario', 'color' => '#FFC000'],
    ];

    /**
     * Nombres de la habilidad que se aceptan al importar (inglés o español,
     * completos o abreviados como en la programación: "W", "R", "SPEAK"…).
     *
     * @var array<string, string>
     */
    public const SKILL_ALIASES = [
        'listening' => 'listening', 'l' => 'listening', 'escucha' => 'listening',
        'speaking' => 'speaking', 'speak' => 'speaking', 's' => 'speaking', 'habla' => 'speaking',
        'reading' => 'reading', 'r' => 'reading', 'lectura' => 'reading',
        'writing' => 'writing', 'w' => 'writing', 'escritura' => 'writing',
        'conversacional' => 'conversacional', 'conversational' => 'conversacional', 'conversation' => 'conversacional', 'c' => 'conversacional',
        'vocabulario' => 'vocabulario', 'vocabulary' => 'vocabulario', 'v' => 'vocabulario',
    ];

    /**
     * @return array<string, string>
     */
    public static function skillOptions(): array
    {
        return array_map(fn (array $skill) => $skill['label'], self::SKILLS);
    }

    public static function skillFromText(?string $text): ?string
    {
        $key = strtolower(trim((string) preg_replace('/[^a-zA-Z]/', '', (string) $text)));

        return self::SKILL_ALIASES[$key] ?? null;
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function classSchedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ClassMaterial::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(LevelTopic::class, 'level_topic_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ClassBooking::class);
    }

    /**
     * Cupos de la clase: la capacidad del aula en las presenciales. Las
     * virtuales no tienen límite (null).
     */
    public function capacity(): ?int
    {
        return $this->modality === 'virtual' ? null : $this->classroom?->capacity;
    }

    /**
     * Momento en que empieza la clase (fecha + hora de inicio).
     */
    public function startsAt(): Carbon
    {
        return $this->date->copy()->setTimeFromTimeString($this->start_time);
    }

    /**
     * Duration of the session in hours, used for attendance-based hour accounting.
     */
    public function durationHours(): float
    {
        return Carbon::parse($this->start_time)->diffInMinutes(Carbon::parse($this->end_time)) / 60;
    }
}
