<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Formato de programación de la institución ("ARCHIVO UNIFICADO PARA
 * PROGRAMACIÓN"): habilidad de cada clase, vista del día por aula y por
 * teacher con la notación "E1: 9(1)", malla de los temas e importación de
 * la grilla de teachers.
 */
class ProgrammingFormatTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private Course $course;

    private Level $level;

    private Level $virtualLevel;

    private Teacher $teacher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->create(['name' => 'Inglés']);
        $this->level = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 1', 'class_group' => 'Elementary 1', 'code' => 'E1']);
        $this->virtualLevel = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 1 Virtual', 'class_group' => 'Elementary 1', 'code' => 'E1V']);
        LevelTopic::factory()->create(['course_id' => $this->course->id, 'class_group' => 'Elementary 1', 'name' => 'Greetings', 'position' => 1]);
        LevelTopic::factory()->create(['course_id' => $this->course->id, 'class_group' => 'Elementary 1', 'name' => 'Verb to be', 'position' => 2]);
        Classroom::factory()->create(['name' => 'Aula 101']);
        Classroom::factory()->create(['name' => 'Aula 102']);
        Classroom::factory()->create(['name' => 'Aula Virtual']);
        $this->teacher = Teacher::factory()->create(['name' => 'Ana Pérez', 'email' => 'ana@instituto.test']);
    }

    public function test_programming_grid_is_imported_with_classroom_modality_topic_and_skill(): void
    {
        Notification::fake();
        $coordinator = $this->coordinadorUser();

        $response = $this->actingAs($coordinator)->post(route('class-sessions.import.preview'), [
            'format' => 'programacion',
            'file' => $this->programmingFile(),
            'week' => '2026-12-14',
            'repeat_weeks' => 1,
        ])->assertOk();

        $response->assertInertia(fn (AssertableInertia $page) => $page
            ->component('ClassSessions/ImportPreview')
            ->has('rows', 3)
            ->where('rows.0.cell', 'C42')
            ->where('rows.0.status', 'ok')
            ->where('rows.0.data.classroom', 'Aula 102')
            ->where('rows.0.data.modality', 'presencial')
            ->where('rows.0.data.topic', 'Verb to be')
            ->where('rows.0.data.skill', 'writing')
            ->where('rows.0.data.teacher', 'Ana Pérez')
            ->where('rows.0.data.start_time', '09:00')
            ->where('rows.1.cell', 'E52')
            ->where('rows.1.status', 'sin_docente')
            ->where('rows.1.data.classroom', 'Aula Virtual')
            ->where('rows.1.data.modality', 'virtual')
            ->where('rows.1.data.topic', 'Greetings')
            ->where('rows.1.data.skill', 'conversacional')
            ->where('rows.1.data.start_time', '19:00')
            ->where('rows.2.status', 'error')
            ->where('rows.2.errors.0', fn ($error) => str_contains($error, 'Clase combinada'))
        );

        $token = $response->viewData('page')['props']['token'];
        $this->actingAs($coordinator)->post(route('class-sessions.import.store'), ['token' => $token])->assertRedirect();

        $this->assertDatabaseHas('class_sessions', ['level_id' => $this->level->id, 'date' => '2026-12-14 00:00:00', 'start_time' => '09:00:00', 'skill' => 'writing', 'teacher_id' => $this->teacher->id]);
        $this->assertDatabaseHas('class_sessions', ['level_id' => $this->virtualLevel->id, 'modality' => 'virtual', 'skill' => 'conversacional', 'teacher_id' => null]);
    }

    public function test_daily_programming_shows_each_class_in_the_institution_notation(): void
    {
        $verbToBe = LevelTopic::query()->where('name', 'Verb to be')->sole();
        $room = Classroom::query()->where('name', 'Aula 101')->sole();
        ClassSession::factory()->create(['level_id' => $this->level->id, 'level_topic_id' => $verbToBe->id, 'classroom_id' => $room->id, 'teacher_id' => $this->teacher->id, 'date' => '2026-12-14', 'start_time' => '08:00', 'end_time' => '09:00']);
        $session = ClassSession::factory()->create(['level_id' => $this->level->id, 'level_topic_id' => $verbToBe->id, 'skill' => 'listening', 'classroom_id' => $room->id, 'teacher_id' => $this->teacher->id, 'date' => '2026-12-15', 'start_time' => '18:00', 'end_time' => '20:00']);

        $this->actingAs($this->coordinadorUser())
            ->get(route('programming.index', ['date' => '2026-12-15']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Programming/Index')
                ->has('sessions', 1)
                ->where('sessions.0.id', $session->id)
                ->where('sessions.0.label', 'E1: 2(2)')
                ->where('sessions.0.skill_label', 'Listening')
                ->where('sessions.0.color', '#FFCCFF')
                ->where('sessions.0.shift', 'noche')
                ->where('sessions.0.end_hour', 20)
                ->where('classrooms.presencial', fn ($rooms) => collect($rooms)->pluck('name')->contains('Aula 101'))
                ->where('teachers', fn ($teachers) => collect($teachers)->pluck('name')->contains('Ana Pérez'))
            );

        $this->actingAs($this->cajeroUser())->get(route('programming.index'))->assertForbidden();
    }

    public function test_topics_are_loaded_from_the_syllabus_sheet_one_per_unit(): void
    {
        $book = new Spreadsheet;
        $book->getActiveSheet()->setTitle('PROGRAMACIÓN TEACHER')->setCellValue('A1', 'No es la malla');
        $malla = $book->createSheet()->setTitle('MALLA INDUCTION');
        $malla->fromArray([
            ['Unit N°', 'Topic', 'Unit goals', 'Vocabulary', 'Grammar', 'Listening', 'Speaking', 'Reading', 'Writing'],
            ['1(1)', "\nABC\nThe Alphabet & Greetings", 'Learn greetings', 'The alphabet', 'Asking for names', '- Dialogue', '- Roleplay', '', ''],
            ['1(2)', "\nABC\nThe Alphabet & Greetings", 'Learn greetings', 'The alphabet', 'Asking for names', '- Dialogue', '- Roleplay', '', ''],
            ['2(1)', 'Pronouns', 'Identify pronouns', 'Nouns', 'Plural rules', '', '', '- Story', '- Crossword'],
            ['2(2)', 'Pronouns', 'Identify pronouns', 'Nouns', 'Plural rules', '', '', '- Story', '- Crossword'],
        ]);

        $this->actingAs($this->coordinadorUser())
            ->post(route('level-topics.import'), ['group_key' => $this->course->id.'|Elementary 1', 'file' => $this->upload($book, 'malla.xlsx')])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $topics = LevelTopic::query()->forLevel($this->level)->get();
        $this->assertSame(['Greetings', 'Verb to be', 'ABC The Alphabet & Greetings', 'Pronouns'], $topics->pluck('name')->all());
        $this->assertSame('Learn greetings', $topics[2]->unit_goals);
        $this->assertSame('Asking for names', $topics[2]->grammar);
        $this->assertSame('- Dialogue', $topics[2]->listening_activities);
        $this->assertSame(['listening', 'speaking'], $topics[2]->skills);
        $this->assertSame(['reading', 'writing'], $topics[3]->skills);
        $this->assertSame('- Crossword', $topics[3]->writing_activities);
    }

    /**
     * Libro con la forma del formato de la institución: cuadrícula de aulas
     * (PRESENCIAL D:I y VIRTUAL L:Q, dos columnas por aula) y debajo del
     * rótulo del día la grilla de teachers con las horas a la izquierda.
     */
    private function programmingFile(): UploadedFile
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle('PROGRAMACIÓN TEACHER');
        $sheet->setCellValue('D2', 'PRESENCIAL')->mergeCells('D2:I2');
        $sheet->setCellValue('L2', 'VIRTUAL')->mergeCells('L2:Q2');
        $sheet->setCellValue('C11', 'TARDE');
        $sheet->setCellValue('F11', 'E1: 2(1)')->mergeCells('F11:G11');
        $sheet->setCellValue('F12', 'E1: 2(1)       WRITING')->mergeCells('F12:G12');

        $sheet->setCellValue('C39', 'MONDAY 14 DECEMBER');
        $sheet->setCellValue('C40', 'Ana Pérez')->mergeCells('C40:D40');
        $sheet->setCellValue('E40', 'TEACHER 2')->mergeCells('E40:F40');

        foreach ([8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8] as $index => $hour) {
            $row = 41 + $index;
            $sheet->setCellValue("B{$row}", $hour);
            foreach (['C', 'D', 'E', 'F'] as $column) {
                $sheet->setCellValue("{$column}{$row}", 0);
            }
        }

        $sheet->setCellValue('C42', '=F11');
        $sheet->setCellValue('E52', 'E1V: 1(1) CONVERSACIONAL');
        $sheet->setCellValue('E53', 'I1 - I2: 3(1)');

        return $this->upload($book, 'programacion.xlsx');
    }

    private function upload(Spreadsheet $book, string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx').'.xlsx';
        (new Xlsx($book))->save($path);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }
}
