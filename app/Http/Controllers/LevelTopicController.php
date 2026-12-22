<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportLevelTopicsRequest;
use App\Imports\LevelTopicsImport;
use App\Models\ClassSession;
use App\Models\Level;
use App\Models\LevelTopic;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Concerns\Import;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Módulo de temas: cada tema se asigna a un nivel global (curso + grupo de
 * clases, p. ej. "Elementary 1") y lo comparten todas sus intensidades
 * (Standard, Semi-Intensivo, Intensivo). Se eligen al programar las clases.
 */
class LevelTopicController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Level::class);

        $groups = $this->globalLevels()->map(fn (array $group) => collect($group)->except('level_ids')->all());
        $sessionCounts = ClassSession::query()
            ->whereNotNull('level_topic_id')
            ->selectRaw('level_topic_id, count(*) as total')
            ->groupBy('level_topic_id')
            ->pluck('total', 'level_topic_id');

        $topics = LevelTopic::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'course_id', 'class_group', 'name', 'skills', 'teacher_notes', 'position', ...array_keys(LevelTopic::SYLLABUS_FIELDS)])
            ->map(fn (LevelTopic $topic) => [
                'id' => $topic->id,
                'name' => $topic->name,
                'skills' => $topic->skills ?? [],
                'teacher_notes' => $topic->teacher_notes,
                'syllabus' => $topic->syllabus(),
                'group_key' => $this->groupKey($topic->course_id, $topic->class_group),
                'sessions_count' => (int) ($sessionCounts[$topic->id] ?? 0),
            ]);

        return Inertia::render('LevelTopics/Index', [
            'groups' => $groups->values(),
            'skills' => LevelTopic::SKILLS,
            'syllabusFields' => LevelTopic::SYLLABUS_FIELDS,
            'topics' => $topics->values(),
            'importColumns' => LevelTopicsImport::COLUMNS,
            'filters' => ['group' => $request->query('group')],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Level::class);

        $validated = $this->validateTopic($request);
        [$courseId, $classGroup] = $this->resolveGroup($validated['group_key']);

        LevelTopic::create([
            'course_id' => $courseId,
            'class_group' => $classGroup,
            'name' => trim($validated['name']),
            'skills' => $validated['skills'] ?? [],
            'teacher_notes' => $validated['teacher_notes'] ?? null,
            ...$this->syllabusData($validated),
            'position' => $this->nextPosition($courseId, $classGroup),
        ]);

        return back()->with('success', 'Tema agregado.');
    }

    /**
     * Download a CSV template for the topics grid ("parrilla"). Se incluye el
     * BOM UTF-8 para que Excel muestre bien las tildes.
     */
    public function template(): StreamedResponse
    {
        Gate::authorize('create', Level::class);

        return response()->streamDownload(function () {
            $output = fopen('php://output', 'w');
            fwrite($output, 'ï»¿');
            fputcsv($output, LevelTopicsImport::COLUMNS);
            fputcsv($output, ['Verb to be', 'Listening, Speaking', 'Empezar con un video corto', 'Introduce yourself and other people', 'Countries and nationalities', 'Verb to be: affirmative, negative, questions', '- Dialogue: meeting new people', '- Roleplay: introduce a classmate', '', '']);
            fputcsv($output, ['Present simple', 'Reading, Writing', '', 'Express daily activities', 'Action verbs', 'Auxiliaries do - does', '', '', '- Story: a day in my life', '- Write your daily routine']);
            fclose($output);
        }, 'parrilla_temas.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Load the topics grid of a level from CSV/Excel. Se agregan al final de
     * los temas que ya tiene el nivel.
     */
    public function import(ImportLevelTopicsRequest $request): RedirectResponse
    {
        [$courseId, $classGroup] = $this->resolveGroup($request->validated('group_key'));
        $import = new LevelTopicsImport($courseId, $classGroup);

        $file = $request->file('file');
        $sheet = $this->syllabusSheetName($file->getRealPath(), $file->getClientOriginalExtension());

        DB::transaction(fn () => Excel::import($sheet === null ? $import : new class($sheet, $import) implements Import, WithMultipleSheets
        {
            public function __construct(private string $sheet, private LevelTopicsImport $import) {}

            public function sheets(): array
            {
                return [$this->sheet => $this->import];
            }
        }, $file));

        return to_route('level-topics.index', ['group' => $request->validated('group_key')])
            ->with('success', "Se cargaron {$import->createdCount} temas.");
    }

    /**
     * En un libro de Excel con varias hojas (como el formato de programación
     * de la institución) se lee la hoja de la malla; si no hay, la primera.
     */
    private function syllabusSheetName(string $path, string $extension): ?string
    {
        if (! in_array(Str::lower($extension), ['xlsx', 'xls'], true)) {
            return null;
        }

        $names = IOFactory::createReaderForFile($path)->listWorksheetNames($path);

        if (count($names) < 2) {
            return null;
        }

        return collect($names)->first(fn (string $name) => Str::contains(Str::lower($name), 'malla')) ?? $names[0];
    }

    /**
     * Cambia el nombre o el nivel del tema. No se puede pasar a otro nivel
     * si ya hay clases programadas con él.
     */
    public function update(Request $request, LevelTopic $levelTopic): RedirectResponse
    {
        Gate::authorize('create', Level::class);

        $validated = $this->validateTopic($request);
        [$courseId, $classGroup] = $this->resolveGroup($validated['group_key']);
        $changesGroup = (int) $levelTopic->course_id !== $courseId || $levelTopic->class_group !== $classGroup;

        if ($changesGroup && $levelTopic->classSessions()->exists()) {
            throw ValidationException::withMessages([
                'group_key' => 'Este tema ya tiene clases programadas: no se puede pasar a otro nivel.',
            ]);
        }

        $levelTopic->update([
            'name' => trim($validated['name']),
            'skills' => $validated['skills'] ?? [],
            'teacher_notes' => $validated['teacher_notes'] ?? null,
            ...$this->syllabusData($validated),
            ...($changesGroup ? [
                'course_id' => $courseId,
                'class_group' => $classGroup,
                'position' => $this->nextPosition($courseId, $classGroup),
            ] : []),
        ]);

        return back()->with('success', 'Tema actualizado.');
    }

    /**
     * Sube o baja el tema una posición dentro de su nivel.
     */
    public function move(Request $request, LevelTopic $levelTopic): RedirectResponse
    {
        Gate::authorize('create', Level::class);

        $direction = $request->validate(['direction' => ['required', 'in:up,down']])['direction'];

        DB::transaction(function () use ($levelTopic, $direction) {
            $topics = LevelTopic::query()->inGroup($levelTopic->course_id, $levelTopic->class_group)->orderBy('position')->orderBy('id')->get()->values();
            $index = $topics->search(fn (LevelTopic $topic) => $topic->id === $levelTopic->id);
            $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || ! $topics->has($swapIndex)) {
                return;
            }

            $ordered = $topics->all();
            [$ordered[$index], $ordered[$swapIndex]] = [$ordered[$swapIndex], $ordered[$index]];

            foreach (array_values($ordered) as $position => $topic) {
                $topic->update(['position' => $position + 1]);
            }
        });

        return back();
    }

    /**
     * Las clases que tenían este tema quedan sin tema.
     */
    public function destroy(LevelTopic $levelTopic): RedirectResponse
    {
        Gate::authorize('create', Level::class);

        $levelTopic->delete();

        return back()->with('success', 'Tema eliminado.');
    }

    /**
     * @return Collection<string, array{key: string, course: string|null, group: string, levels: list<string>, level_ids: list<int>}>
     */
    private function globalLevels(): Collection
    {
        return Level::globalLevelOptions();
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTopic(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'group_key' => ['required', 'string'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['string', 'distinct', Rule::in(array_keys(LevelTopic::SKILLS))],
            'teacher_notes' => ['nullable', 'string', 'max:2000'],
            ...collect(LevelTopic::SYLLABUS_FIELDS)->mapWithKeys(fn (string $label, string $field) => [$field => ['nullable', 'string', 'max:5000']])->all(),
        ], [], [
            'name' => 'tema',
            'group_key' => 'nivel',
            'skills' => 'habilidades',
            'teacher_notes' => 'observaciones',
            ...array_map(fn (string $label) => Str::lower($label), LevelTopic::SYLLABUS_FIELDS),
        ]);
    }

    /**
     * Campos de la malla del tema, vacíos como null.
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, string|null>
     */
    private function syllabusData(array $validated): array
    {
        return collect(LevelTopic::SYLLABUS_FIELDS)
            ->mapWithKeys(fn (string $label, string $field) => [$field => filled($validated[$field] ?? null) ? trim($validated[$field]) : null])
            ->all();
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function resolveGroup(string $key): array
    {
        $group = $this->globalLevels()->get($key);

        if (! $group) {
            throw ValidationException::withMessages(['group_key' => 'Elige un nivel válido.']);
        }

        return [(int) strtok($key, '|'), $group['group']];
    }

    private function groupKey(int|string $courseId, ?string $classGroup): string
    {
        return $courseId.'|'.$classGroup;
    }

    private function nextPosition(int $courseId, string $classGroup): int
    {
        return (int) LevelTopic::query()->inGroup($courseId, $classGroup)->max('position') + 1;
    }
}
