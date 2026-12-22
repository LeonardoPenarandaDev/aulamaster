<?php

namespace App\Actions\Scheduling;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Teacher;
use Carbon\CarbonInterface;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Lee la programación en el formato de la institución ("ARCHIVO UNIFICADO
 * PARA PROGRAMACIÓN", hoja "PROGRAMACIÓN TEACHER") y la convierte en filas
 * de la plantilla de horarios, para validarlas con ParseClassSessionImport.
 *
 * De cada día se lee la grilla de teachers: el rótulo del día ("MONDAY 14
 * DECEMBER"), debajo los teachers y en la columna de la izquierda las horas
 * (8 a 12 y 1 a 8). Cada celda con una clase ("E1: 9(1) LISTENING") es una
 * clase de una hora. Si la celda apunta con una fórmula a la cuadrícula de
 * aulas (=N19), de ahí salen el aula, la modalidad y la habilidad.
 */
class ParseProgrammingGridImport
{
    /**
     * @var array<string, string>
     */
    private const WEEKDAYS = [
        'monday' => 'lunes', 'tuesday' => 'martes', 'wednesday' => 'miercoles', 'thursday' => 'jueves',
        'friday' => 'viernes', 'saturday' => 'sabado', 'sunday' => 'domingo',
        'lunes' => 'lunes', 'martes' => 'martes', 'miercoles' => 'miercoles', 'jueves' => 'jueves',
        'viernes' => 'viernes', 'sabado' => 'sabado', 'domingo' => 'domingo',
    ];

    private const CLASS_PATTERN = '/^\s*([A-Za-z0-9 \-]+?)\s*:\s*(\d+)?\s*(?:\((\d+)\))?\s*(.*)$/s';

    public function __construct(protected ParseClassSessionImport $parse) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function handle(string $path, CarbonInterface $weekStart): array
    {
        $book = IOFactory::load($path);
        $sheet = collect($book->getWorksheetIterator())
            ->first(fn (Worksheet $candidate) => Str::contains(Str::lower(Str::ascii($candidate->getTitle())), 'programacion'))
            ?? $book->getSheet(0);

        $classes = $this->classes($sheet);

        if ($classes === []) {
            return [];
        }

        $rows = $this->toTemplateRows($classes);
        $parsed = $this->parse->handle(collect($rows)->map(fn (array $row) => collect($row)), $weekStart, 1);

        foreach ($parsed as $index => $row) {
            $parsed[$index]['cell'] = $classes[$index]['cell'];

            // "I1 - I2": dos niveles en la misma clase. En la plataforma cada clase es de un nivel.
            if (str_contains($rows[$index]['nivel'], '-')) {
                $parsed[$index]['status'] = 'error';
                $parsed[$index]['data'] = null;
                $parsed[$index]['errors'] = ["Clase combinada «{$rows[$index]['nivel']}»: en la plataforma cada clase es de un solo nivel. Prográmala por nivel."];
            }
            if ($parsed[$index]['data']) {
                $parsed[$index]['data']['notes'] = null;
            }
        }

        return $parsed;
    }

    /**
     * Clases de las grillas de teachers de cada día.
     *
     * @return list<array{cell: string, day: string, hour: int, teacher: string, text: string, skill_text: string, modality: string|null, room_index: int|null}>
     */
    private function classes(Worksheet $sheet): array
    {
        $classes = [];

        foreach ($this->dayLabels($sheet) as $label) {
            $headerRow = $label['row'] + 1;
            $hourColumn = $label['column'] - 1;
            $teachers = $this->teacherColumns($sheet, $headerRow, $label['column'], $label['last_column']);
            $previousHour = null;

            for ($row = $headerRow + 1; $row <= $sheet->getHighestDataRow(); $row++) {
                $hourValue = $hourColumn >= 1 ? $sheet->getCell([$hourColumn, $row])->getCalculatedValue() : null;
                if (! is_numeric($hourValue)) {
                    break;
                }

                // 8, 9, 10, 11, 12, 1, 2… 8: después del mediodía se suman 12.
                $hour = (int) $hourValue;
                while ($previousHour !== null && $hour <= $previousHour) {
                    $hour += 12;
                }
                $previousHour = $hour;

                foreach ($teachers as $teacher) {
                    foreach ($teacher['columns'] as $column) {
                        $cell = $sheet->getCell([$column, $row]);
                        $text = $this->text($cell->getCalculatedValue());

                        if ($text === '' || $text === '0' || ! preg_match(self::CLASS_PATTERN, $text)) {
                            continue;
                        }

                        $classes[] = [
                            'cell' => $cell->getCoordinate(),
                            'day' => $label['day'],
                            'hour' => $hour,
                            'teacher' => $teacher['name'],
                            'text' => $text,
                            ...$this->gridDetails($sheet, (string) $cell->getValue()),
                        ];
                    }
                }
            }
        }

        return $classes;
    }

    /**
     * Rótulos de los días ("MONDAY 14 DECEMBER"), con las columnas que
     * abarca la grilla de cada uno (hasta el rótulo siguiente de la fila).
     *
     * @return list<array{row: int, column: int, last_column: int, day: string}>
     */
    private function dayLabels(Worksheet $sheet): array
    {
        $labels = [];

        foreach ($sheet->getRowIterator() as $row) {
            $cells = $row->getCellIterator();
            $cells->setIterateOnlyExistingCells(true);

            foreach ($cells as $cell) {
                $text = Str::lower(Str::ascii($this->text($cell->getValue())));
                $word = Str::before($text, ' ');

                if (isset(self::WEEKDAYS[$word]) && preg_match('/^[a-z]+\s+\d{1,2}\b/', $text)) {
                    $labels[] = [
                        'row' => $row->getRowIndex(),
                        'column' => Coordinate::columnIndexFromString($cell->getColumn()),
                        'day' => self::WEEKDAYS[$word],
                    ];
                }
            }
        }

        $lastColumn = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        return collect($labels)->map(function (array $label) use ($labels, $lastColumn) {
            $next = collect($labels)->where('row', $label['row'])->where('column', '>', $label['column'])->min('column');

            return [...$label, 'last_column' => $next ? $next - 2 : $lastColumn];
        })->all();
    }

    /**
     * Teachers del encabezado, cada uno con las columnas que ocupa (las
     * celdas combinadas).
     *
     * @return list<array{name: string, columns: list<int>}>
     */
    private function teacherColumns(Worksheet $sheet, int $row, int $fromColumn, int $toColumn): array
    {
        $teachers = [];

        for ($column = $fromColumn; $column <= $toColumn; $column++) {
            $name = $this->text($sheet->getCell([$column, $row])->getCalculatedValue());

            if ($name === '') {
                if ($teachers !== []) {
                    $teachers[array_key_last($teachers)]['columns'][] = $column;
                }

                continue;
            }

            $teachers[] = ['name' => $name, 'columns' => [$column]];
        }

        return $teachers;
    }

    /**
     * Si la celda es una fórmula que apunta a la cuadrícula de aulas
     * (=N19), de esa cuadrícula salen la modalidad (PRESENCIAL o VIRTUAL),
     * el número de aula y la habilidad (la fila de abajo).
     *
     * @return array{skill_text: string, modality: string|null, room_index: int|null}
     */
    private function gridDetails(Worksheet $sheet, string $formula): array
    {
        $details = ['skill_text' => '', 'modality' => null, 'room_index' => null];

        if (! preg_match('/^=\$?([A-Z]{1,3})\$?(\d+)$/', trim($formula), $match)) {
            return $details;
        }

        $column = Coordinate::columnIndexFromString($match[1]);
        $row = (int) $match[2];
        $below = $this->text($sheet->getCell([$column, $row + 1])->getCalculatedValue());
        $details['skill_text'] = preg_match(self::CLASS_PATTERN, $below, $parts) ? trim($parts[4]) : $below;

        for ($headerRow = $row - 1; $headerRow >= 1; $headerRow--) {
            $range = $this->mergeRangeAt($sheet, $column, $headerRow);
            $header = Str::lower(Str::ascii($this->text($sheet->getCell($range ? Str::before($range, ':') : [$column, $headerRow])->getValue())));

            if (in_array($header, ['presencial', 'virtual'], true)) {
                $start = $range ? Coordinate::columnIndexFromString(preg_replace('/\d+/', '', Str::before($range, ':'))) : $column;
                $details['modality'] = $header;
                $details['room_index'] = intdiv($column - $start, 2);
                break;
            }
        }

        return $details;
    }

    private function mergeRangeAt(Worksheet $sheet, int $column, int $row): ?string
    {
        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = Coordinate::rangeBoundaries($range);
            if ($column >= $start[0] && $column <= $end[0] && $row >= $start[1] && $row <= $end[1]) {
                return $range;
            }
        }

        return null;
    }

    /**
     * Filas en el formato de la plantilla de horarios.
     *
     * @param  list<array<string, mixed>>  $classes
     * @return list<array<string, string>>
     */
    private function toTemplateRows(array $classes): array
    {
        $levels = Level::query()->get(['id', 'course_id', 'class_group', 'code'])->keyBy(fn (Level $level) => $this->normalizeCode((string) $level->code));
        $teachers = Teacher::query()->get(['id', 'name', 'email', 'document']);
        $classrooms = Classroom::query()->orderBy('name')->get(['id', 'name']);
        $presencialRooms = $classrooms->reject(fn (Classroom $room) => Str::contains(Str::lower($room->name), 'virtual'))->values();
        $virtualRoom = $classrooms->first(fn (Classroom $room) => Str::contains(Str::lower($room->name), 'virtual')) ?? $classrooms->first();
        $usedRooms = [];

        return collect($classes)->map(function (array $class) use ($levels, $teachers, $presencialRooms, $virtualRoom, &$usedRooms) {
            preg_match(self::CLASS_PATTERN, $class['text'], $parts);
            $code = trim($parts[1]);
            $topicNumber = (int) ($parts[2] ?? 0);
            $skillText = trim($parts[4] ?? '') ?: $class['skill_text'];
            $level = $levels->get($this->normalizeCode($code));

            // Sin fórmula hacia la cuadrícula, los códigos terminados en V (E1V) son virtuales.
            $modality = $class['modality'] ?? (Str::endsWith(Str::upper(str_replace(' ', '', $code)), 'V') ? 'virtual' : 'presencial');

            $slot = $class['day'].'|'.$class['hour'];
            $room = $modality === 'virtual'
                ? $virtualRoom
                : ($class['room_index'] !== null ? $presencialRooms->get($class['room_index']) : null)
                    ?? $presencialRooms->first(fn (Classroom $candidate) => ! in_array($candidate->id, $usedRooms[$slot] ?? [], true));

            if ($modality === 'presencial' && $room) {
                $usedRooms[$slot][] = $room->id;
            }

            $teacher = $teachers->first(fn (Teacher $candidate) => Str::lower(Str::ascii($candidate->name)) === Str::lower(Str::ascii($class['teacher']))
                || Str::lower((string) $candidate->email) === Str::lower($class['teacher']));

            return [
                'dia' => $class['day'],
                'hora_inicio' => sprintf('%02d:00', $class['hour']),
                'hora_fin' => sprintf('%02d:00', $class['hour'] + 1),
                'nivel' => $level?->code ?? $code,
                'aula' => $room?->name ?? '',
                'modalidad' => $modality,
                'docente' => $teacher ? ($teacher->email ?: (string) $teacher->document) : '',
                'enlace_virtual' => '',
                'notas' => '',
                'tema' => $level && $topicNumber > 0 ? ($this->topicName($level, $topicNumber) ?? "#{$topicNumber}") : '',
                'habilidad' => ClassSession::skillFromText(Str::before(trim($skillText), ' ')) ? Str::before(trim($skillText), ' ') : '',
            ];
        })->all();
    }

    private function topicName(Level $level, int $number): ?string
    {
        return LevelTopic::query()->forLevel($level)->skip($number - 1)->value('name');
    }

    private function normalizeCode(string $code): string
    {
        return Str::lower(str_replace([' ', '-'], '', $code));
    }

    private function text(mixed $value): string
    {
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }

        return trim(preg_replace('/\s+/', ' ', (string) ($value ?? '')));
    }
}
