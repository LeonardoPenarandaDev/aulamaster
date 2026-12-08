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
 */
class LevelTopicsImport implements ToCollection, WithHeadingRow
{
    public const MAX_ROWS = 300;

    /**
     * Columnas de la plantilla, en el orden en que se descargan.
     *
     * @var list<string>
     */
    public const COLUMNS = ['tema', 'habilidades', 'observaciones'];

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
        $topics = $rows
            ->map(fn (Collection $row, int $index): array => ['line' => $index + 2, 'data' => $this->normalize($row)])
            ->reject(fn (array $row): bool => $row['data']['blank'])
            ->values();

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
                'position' => ++$position,
            ]);

            $this->createdCount++;
        }
    }

    /**
     * @return array{name: string|null, skills: list<string>, teacher_notes: string|null, errors: list<string>, blank: bool}
     */
    private function normalize(Collection $row): array
    {
        $name = trim((string) $row->get('tema'));
        $notes = trim((string) $row->get('observaciones'));
        $errors = [];

        $skills = collect(preg_split('/[,;\/|]+/', (string) $row->get('habilidades')) ?: [])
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

        $selected = $skills->map(fn (string $skill) => self::SKILL_ALIASES[$skill] ?? null)->filter()->unique()->all();

        return [
            'name' => $name === '' ? null : $name,
            'skills' => array_values(array_filter(array_keys(LevelTopic::SKILLS), fn (string $skill) => in_array($skill, $selected, true))),
            'teacher_notes' => $notes === '' ? null : $notes,
            'errors' => $errors,
            'blank' => $name === '' && $notes === '' && $skills->isEmpty(),
        ];
    }
}
