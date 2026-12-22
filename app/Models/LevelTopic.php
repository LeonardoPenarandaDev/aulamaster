<?php

namespace App\Models;

use Database\Factories\LevelTopicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tema de un nivel global (curso + grupo de clases), compartido por todas
 * sus intensidades.
 */
#[Fillable([
    'course_id',
    'class_group',
    'name',
    'skills',
    'teacher_notes',
    'unit_goals',
    'vocabulary',
    'grammar',
    'listening_activities',
    'speaking_activities',
    'reading_activities',
    'writing_activities',
    'position',
])]
class LevelTopic extends Model
{
    /** @use HasFactory<LevelTopicFactory> */
    use HasFactory;

    /**
     * Habilidades con las que se trabaja el tema.
     *
     * @var array<string, string>
     */
    public const SKILLS = [
        'listening' => 'Listening',
        'speaking' => 'Speaking',
        'reading' => 'Reading',
        'writing' => 'Writing',
    ];

    /**
     * Columnas de la malla del tema (hoja "MALLA" del formato de
     * programación), con su nombre en pantalla.
     *
     * @var array<string, string>
     */
    public const SYLLABUS_FIELDS = [
        'unit_goals' => 'Objetivos de la unidad',
        'vocabulary' => 'Vocabulario',
        'grammar' => 'Gramática',
        'listening_activities' => 'Listening',
        'speaking_activities' => 'Speaking',
        'reading_activities' => 'Reading',
        'writing_activities' => 'Writing',
    ];

    /**
     * @return array<string, string|null>
     */
    public function syllabus(): array
    {
        return collect(array_keys(self::SYLLABUS_FIELDS))->mapWithKeys(fn (string $field) => [$field => $this->{$field}])->all();
    }

    protected function casts(): array
    {
        return [
            'skills' => 'array',
        ];
    }

    /**
     * Nombres de las habilidades del tema, en el orden de SKILLS.
     *
     * @return list<string>
     */
    public function skillLabels(): array
    {
        return array_values(array_intersect_key(self::SKILLS, array_flip($this->skills ?? [])));
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * Temas del grupo de clases del nivel, en orden.
     *
     * @param  Builder<LevelTopic>  $query
     */
    public function scopeForLevel(Builder $query, Level $level): void
    {
        $query->inGroup($level->course_id, $level->class_group)
            ->orderBy('position')
            ->orderBy('id');
    }

    /**
     * Temas de un nivel global (curso + grupo de clases), sin orden.
     *
     * @param  Builder<LevelTopic>  $query
     */
    public function scopeInGroup(Builder $query, int|string $courseId, ?string $classGroup): void
    {
        $query->where('course_id', $courseId)->where('class_group', $classGroup);
    }

    public function belongsToLevelGroup(Level $level): bool
    {
        return (int) $this->course_id === (int) $level->course_id && $this->class_group === $level->class_group;
    }
}
