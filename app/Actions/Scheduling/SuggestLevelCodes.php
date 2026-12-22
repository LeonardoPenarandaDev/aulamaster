<?php

namespace App\Actions\Scheduling;

use App\Models\Level;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Propone para cada nivel el código que usa el «ARCHIVO UNIFICADO PARA
 * PROGRAMACIÓN» (E1, E1B, I2V, A…), para que la importación de la
 * programación encuentre los niveles.
 *
 * Base: Elementary 1 → E1, Elementary 2 → E2, Intermediate 1 → I1,
 * Intermediate 2 → I2, Advanced → A. Sufijo: V si es virtual (programa
 * Online o "virtual" en el nombre), K si es Kids, y si no, la intensidad:
 * Standard sin letra, Semi-Intensivo B, Intensivo C.
 */
class SuggestLevelCodes
{
    /**
     * Códigos que aparecen en la programación de la institución.
     *
     * @var list<string>
     */
    public const PROGRAMMING_CODES = [
        'E1', 'E1B', 'E1C', 'E1K', 'E1V',
        'E2', 'E2B', 'E2K', 'E2V',
        'I1', 'I1B', 'I1K', 'I1V',
        'I2', 'I2B', 'I2V',
        'A', 'AV',
    ];

    /**
     * @var array<string, string>
     */
    private const BASES = [
        '/\b(elementary|elemental)\s*1\b/' => 'E1',
        '/\b(elementary|elemental)\s*2\b/' => 'E2',
        '/\b(intermediate|intermedio)\s*1\b/' => 'I1',
        '/\b(intermediate|intermedio)\s*2\b/' => 'I2',
        '/\b(advanced|avanzado)\b/' => 'A',
    ];

    /**
     * Cada nivel con su código actual, el propuesto y qué pasará:
     * "asignar", "sin_cambio", "repetido" (otro nivel daría el mismo código
     * o ya lo tiene) o "sin_codigo" (no se reconoce el nombre).
     *
     * @return Collection<int, array{level_id: int, course: string|null, level: string, current: string|null, suggested: string|null, status: string, in_programming: bool}>
     */
    public function handle(): Collection
    {
        $levels = Level::query()->with('course:id,name,program')->orderBy('course_id')->orderBy('position')->orderBy('name')->get();

        $proposals = $levels->map(fn (Level $level) => [
            'level_id' => $level->id,
            'course' => $level->course?->name,
            'level' => $level->name,
            'current' => $level->code,
            'suggested' => $this->codeFor($level),
        ]);

        $suggestedCounts = $proposals->pluck('suggested')->filter()->countBy();

        $proposals = $proposals->map(fn (array $proposal) => [...$proposal, 'status' => match (true) {
            $proposal['suggested'] === null => 'sin_codigo',
            Str::upper((string) $proposal['current']) === $proposal['suggested'] => 'sin_cambio',
            $suggestedCounts[$proposal['suggested']] > 1 => 'repetido',
            default => 'asignar',
        }]);

        // El código ya lo tiene otro nivel que no lo va a soltar (no se le asigna otro).
        return $proposals->map(function (array $proposal) use ($proposals) {
            $code = $proposal['suggested'];
            $heldByOther = $proposal['status'] === 'asignar' && $proposals->contains(fn (array $other) => $other['level_id'] !== $proposal['level_id']
                && Str::upper((string) $other['current']) === $code
                && $other['status'] !== 'asignar');

            return [
                ...$proposal,
                'status' => $heldByOther ? 'repetido' : $proposal['status'],
                'in_programming' => $code !== null && in_array($code, self::PROGRAMMING_CODES, true),
            ];
        });
    }

    public function codeFor(Level $level): ?string
    {
        $text = Str::lower(Str::ascii($level->class_group.' '.$level->name));
        $base = collect(self::BASES)->first(fn (string $code, string $pattern) => preg_match($pattern, $text) === 1);

        if ($base === null) {
            return null;
        }

        $course = Str::lower(Str::ascii((string) $level->course?->name));
        $name = Str::lower(Str::ascii($level->name));

        if ($level->course?->program === 'online' || Str::contains("{$course} {$name}", ['virtual', 'online'])) {
            return $base.'V';
        }

        if ($level->course?->program === 'kids' || Str::contains("{$course} {$name}", 'kids')) {
            return $base.'K';
        }

        return match (true) {
            (bool) preg_match('/semi[\s\-]*intensivo/', $name) => $base.'B',
            Str::contains($name, 'intensivo') => $base.'C',
            default => $base,
        };
    }
}
