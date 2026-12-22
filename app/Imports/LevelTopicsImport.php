<?php

namespace App\Imports;

use App\Models\LevelTopic;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Parrilla de temas de un nivel global desde CSV/Excel (parte 14.2 del plan
 * de mejoras). Los temas se agregan al final, en el orden del archivo. Todo
 * o nada: si alguna fila es inválida no se crea ningún tema.
 *
 * También acepta la hoja "MALLA" del formato de programación de la
 * institución (Unit N°, Topic, Unit goals, Vocabulary, Grammar, Listening,
 * Speaking, Reading, Writing): las filas de una misma unidad ("1(1)" a
 * "1(4)") son un solo tema con sus cuatro clases.
 */
class LevelTopicsImport implements ToCollection, WithHeadingRow
{
    public const MAX_ROWS = 300;

    /**
     * Columnas de la plantilla, en el orden en que se descargan.
     *
     * @var list<string>
     */
    public const COLUMNS = ['tema', 'habilidades', 'observaciones', 'objetivos', 'vocabulario', 'gramatica', 'listening', 'speaking', 'reading', 'writing'];

    /**
     * Encabezados que se aceptan para cada campo (en minúsculas, sin tildes
     * y con "_" en vez de espacios, como los deja el lector de Excel).
     *
     * @var array<string, list<string>>
     */
    private const HEADINGS = [
        'name' => ['tema', 'topic'],
        'skills' => ['habilidades', 'skills'],
        'teacher_notes' => ['observaciones', 'notes'],
        'unit_goals' => ['objetivos', 'unit_goals', 'objetivos_de_la_unidad', 'goals'],
        'vocabulary' => ['vocabulario', 'vocabulary'],
        'grammar' => ['gramatica', 'grammar'],
        'listening_activities' => ['listening'],
        'speaking_activities' => ['speaking'],
        'reading_activities' => ['reading'],
        'writing_activities' => ['writing'],
    ];

    /**
     * Nombres de habilidades que se aceptan en el archivo, también en español.
     *
     * @var array<string, string>
     */
    private const SKILL_ALIASES = [
        'listening' => 'listening',
        'escucha' => 'listening',
        'speaking' => 'speaking',
        'habla' => 'speaking',
        'reading' => 'reading',
        'lectura' => 'reading',
        'writing' => 'writing',
        'escritura' => 'writing',
    ];

    public int $createdCount = 0;

    public function __construct(private int $courseId, private string $classGroup) {}

    public function collection(Collection $rows): void
    {
        $topics = $this->groupUnits(
            $rows
                ->map(fn (Collection $row, int $index): array => ['line' => $index + 2, 'unit' => $this->unit($row), 'data' => $this->normalize($row)])
                ->reject(fn (array $row): bool => $row['data']['blank'])
                ->values()
        );

        if ($topics->isEmpty()) {
            throw ValidationException::withMessages(['file' => 'El archivo no contiene temas.']);
        }

        if ($topics->count() > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => 'El archivo supera el máximo de '.self::MAX_ROWS.' temas por importación.']);
        }

        $errors = $topics
            ->filter(fn (array $row): bool => $row['data']['errors'] !== [])
            ->mapWithKeys(fn (array $row): array => ["row_{$row['line']}" => "Fila {$row['line']}: ".implode(' ', $row['data']['errors'])]);

        if ($errors->isNotEmpty()) {
            throw ValidationException::withMessages($errors->all());
        }

        $position = (int) LevelTopic::query()->inGroup($this->courseId, $this->classGroup)->max('position');

        foreach ($topics as $row) {
            LevelTopic::create([
                'course_id' => $this->courseId,
                'class_group' => $this->classGroup,
                'name' => $row['data']['name'],
                'skills' => $row['data']['skills'],
                'teacher_notes' => $row['data']['teacher_notes'],
                ...$row['data']['syllabus'],
                'position' => ++$position,
            ]);

            $this->createdCount++;
        }
    }

    /**
     * Las filas seguidas de una misma unidad ("3(1)", "3(2)"…) se vuelven un
     * solo tema: el de su primera fila.
     *
     * @param  Collection<int, array{line: int, unit: string|null, data: array<string, mixed>}>  $rows
     * @return Collection<int, array{line: int, unit: string|null, data: array<string, mixed>}>
     */
    private function groupUnits(Collection $rows): Collection
    {
        $previousUnit = null;

        return $rows->filter(function (array $row) use (&$previousUnit): bool {
            $isRepeated = $row['unit'] !== null && $row['unit'] === $previousUnit;
            $previousUnit = $row['unit'];

            return ! $isRepeated;
        })->values();
    }

    /**
     * Número de la unidad de la malla ("1(3)" → "1"), si el archivo la trae.
     */
    private function unit(Collection $row): ?string
    {
        $key = $row->keys()->first(fn ($heading) => Str::startsWith((string) $heading, ['unit', 'unidad']));
        $value = $key !== null ? trim((string) $row->get($key)) : '';

        return $value === '' ? null : trim(Str::before($value, '('));
    }

    private function value(Collection $row, string $field): string
    {
        foreach (self::HEADINGS[$field] as $heading) {
            if ($row->has($heading)) {
                return trim((string) $row->get($heading));
            }
        }

        return '';
    }

    /**
     * @return array{name: string|null, skills: list<string>, teacher_notes: string|null, syllabus: array<string, string|null>, errors: list<string>, blank: bool}
     */
    private function normalize(Collection $row): array
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $this->value($row, 'name')));
        $notes = $this->value($row, 'teacher_notes');
        $errors = [];

        $syllabus = collect(array_keys(LevelTopic::SYLLABUS_FIELDS))
            ->mapWithKeys(fn (string $field) => [$field => $this->value($row, $field) ?: null])
            ->all();

        $skills = collect(preg_split('/[,;\/|]+/', $this->value($row, 'skills')) ?: [])
            ->map(fn (string $skill) => Str::lower(Str::ascii(trim($skill))))
            ->filter();

        $unknown = $skills->reject(fn (string $skill) => isset(self::SKILL_ALIASES[$skill]));
        if ($unknown->isNotEmpty()) {
            $errors[] = 'habilidad no válida ('.$unknown->implode(', ').'). Usa Listening, Speaking, Reading o Writing.';
        }

        if ($name === '') {
            $errors[] = 'falta el nombre del tema.';
        } elseif (mb_strlen($name) > 255) {
            $errors[] = 'el tema tiene más de 255 caracteres.';
        }

        if (mb_strlen($notes) > 2000) {
            $errors[] = 'las observaciones tienen más de 2000 caracteres.';
        }

        foreach ($syllabus as $field => $text) {
            if (mb_strlen((string) $text) > 5000) {
                $errors[] = 'la columna «'.LevelTopic::SYLLABUS_FIELDS[$field].'» tiene más de 5000 caracteres.';
            }
        }

        // Sin columna de habilidades, se toman las que tienen actividades en la malla.
        $selected = $skills->isNotEmpty()
            ? $skills->map(fn (string $skill) => self::SKILL_ALIASES[$skill] ?? null)->filter()->unique()->all()
            : collect(array_keys(LevelTopic::SKILLS))->filter(fn (string $skill) => filled($syllabus["{$skill}_activities"]))->all();

        return [
            'name' => $name === '' ? null : $name,
            'skills' => array_values(array_filter(array_keys(LevelTopic::SKILLS), fn (string $skill) => in_array($skill, $selected, true))),
            'teacher_notes' => $notes === '' ? null : $notes,
            'syllabus' => $syllabus,
            'errors' => $errors,
            'blank' => $name === '' && $notes === '' && $skills->isEmpty() && collect($syllabus)->filter()->isEmpty(),
        ];
    }
}
