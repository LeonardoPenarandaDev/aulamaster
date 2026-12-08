<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Cada nivel global (p. ej. "Elementary 1") tiene sus temas, compartidos
 * por sus intensidades, y cada clase programada puede llevar uno.
 */
class LevelTopicTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private Course $course;

    private Level $standard;

    private Level $intensive;

    protected function setUp(): void
    {
        parent::setUp();

        $this->course = Course::factory()->create();
        $this->standard = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 1 Standard', 'code' => 'E1-STD']);
        $this->intensive = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 1 Intensivo', 'code' => 'E1-INT']);
    }

    private function topic(string $name, int $position = 1, ?Level $level = null): LevelTopic
    {
        $level ??= $this->standard;

        return LevelTopic::factory()->create([
            'course_id' => $level->course_id,
            'class_group' => $level->class_group,
            'name' => $name,
            'position' => $position,
        ]);
    }

    private function groupKey(Level $level): string
    {
        return $level->course_id.'|'.$level->class_group;
    }

    public function test_topics_module_lists_each_global_level_with_the_intensities_that_see_it(): void
    {
        $this->topic('Verb to be');

        $this->actingAs($this->coordinadorUser())
            ->get(route('level-topics.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('LevelTopics/Index')
                ->has('groups', 1)
                ->where('groups.0.key', $this->groupKey($this->standard))
                ->where('groups.0.group', 'Elementary 1')
                ->where('groups.0.levels', ['Elementary 1 Intensivo', 'Elementary 1 Standard'])
                ->where('topics.0.name', 'Verb to be')
                ->where('topics.0.group_key', $this->groupKey($this->standard))
            );
    }

    public function test_admin_picks_the_global_level_and_the_topic_is_shared_by_its_intensities(): void
    {
        $coordinador = $this->coordinadorUser();

        $this->actingAs($coordinador)->post(route('level-topics.store'), ['name' => 'Verb to be', 'group_key' => $this->groupKey($this->intensive)])->assertSessionHasNoErrors();
        $this->actingAs($coordinador)->post(route('level-topics.store'), ['name' => 'Present simple', 'group_key' => $this->groupKey($this->standard)]);
        $this->actingAs($coordinador)->post(route('level-topics.store'), ['name' => 'Nada', 'group_key' => '999|Inventado'])->assertSessionHasErrors('group_key');

        $this->actingAs($coordinador)
            ->get(route('levels.edit', $this->standard))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('topics', 2)
                ->where('topics.0.name', 'Verb to be')
                ->where('topics.1.name', 'Present simple')
            );
    }

    public function test_topic_can_change_level_only_while_it_has_no_classes(): void
    {
        $elementary2 = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 2 Standard']);
        $free = $this->topic('Colors');
        $used = $this->topic('Verb to be', 2);
        ClassSession::factory()->create(['level_id' => $this->standard->id, 'level_topic_id' => $used->id]);
        $coordinador = $this->coordinadorUser();

        $this->actingAs($coordinador)
            ->put(route('level-topics.update', $free), ['name' => 'Colors', 'group_key' => $this->groupKey($elementary2)])
            ->assertSessionHasNoErrors();
        $this->assertSame('Elementary 2', $free->fresh()->class_group);

        $this->actingAs($coordinador)
            ->put(route('level-topics.update', $used), ['name' => 'Verb to be', 'group_key' => $this->groupKey($elementary2)])
            ->assertSessionHasErrors('group_key');
        $this->assertSame('Elementary 1', $used->fresh()->class_group);
    }

    public function test_topics_can_be_reordered_renamed_and_deleted(): void
    {
        $coordinador = $this->coordinadorUser();
        $first = $this->topic('Verb to be', 1);
        $second = $this->topic('Present simple', 2);
        $session = ClassSession::factory()->create(['level_id' => $this->standard->id, 'level_topic_id' => $first->id]);

        $this->actingAs($coordinador)->post(route('level-topics.move', $second), ['direction' => 'up']);
        $this->assertSame(1, $second->fresh()->position);
        $this->assertSame(2, $first->fresh()->position);

        $this->actingAs($coordinador)->put(route('level-topics.update', $first), ['name' => 'To be', 'group_key' => $this->groupKey($this->standard)]);
        $this->assertSame('To be', $first->fresh()->name);

        $this->actingAs($coordinador)->delete(route('level-topics.destroy', $first));
        $this->assertModelMissing($first);
        $this->assertNull($session->fresh()->level_topic_id);
    }

    public function test_only_admin_and_coordinator_manage_topics(): void
    {
        $this->actingAs($this->teacherUser())->get(route('level-topics.index'))->assertForbidden();
        $this->actingAs($this->studentUser())->post(route('level-topics.store'), ['name' => 'X', 'group_key' => $this->groupKey($this->standard)])->assertForbidden();
        $this->actingAs($this->adminUser())->get(route('level-topics.index'))->assertOk();
    }

    public function test_class_can_be_scheduled_with_a_topic_of_its_level_group_only(): void
    {
        $topic = $this->topic('Verb to be');
        $foreignTopic = $this->topic('Past simple', 1, Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Elementary 2 Standard']));
        $data = [
            'level_id' => $this->intensive->id,
            'teacher_id' => Teacher::factory()->create()->id,
            'classroom_id' => Classroom::factory()->create()->id,
            'date' => '2026-12-01',
            'start_time' => '08:00',
            'end_time' => '10:00',
            'status' => 'programada',
        ];

        $this->actingAs($this->coordinadorUser())
            ->post(route('class-sessions.store'), [...$data, 'level_topic_id' => $foreignTopic->id])
            ->assertSessionHasErrors('level_topic_id');

        $this->actingAs($this->coordinadorUser())
            ->post(route('class-sessions.store'), [...$data, 'level_topic_id' => $topic->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($topic->id, ClassSession::query()->sole()->level_topic_id);
    }

    public function test_student_sees_the_topic_of_each_class_and_which_ones_they_already_saw(): void
    {
        $this->travelTo('2026-09-30 12:00:00');

        $user = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'level_id' => $this->standard->id, 'start_date' => '2026-09-28']);
        $seen = $this->topic('Verb to be', 1);
        $pending = $this->topic('Present simple', 2);

        $past = ClassSession::factory()->create(['level_id' => $this->intensive->id, 'level_topic_id' => $seen->id, 'date' => '2026-09-29', 'status' => 'dictada']);
        Attendance::factory()->create(['class_session_id' => $past->id, 'enrollment_id' => $enrollment->id, 'class_date' => '2026-09-29', 'status' => 'presente']);
        ClassSession::factory()->create(['level_id' => $this->intensive->id, 'level_topic_id' => $seen->id, 'date' => '2026-10-01']);
        ClassSession::factory()->create(['level_id' => $this->standard->id, 'level_topic_id' => $pending->id, 'date' => '2026-10-02']);

        $this->actingAs($user)
            ->get(route('student-schedule.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('sessions', 2)
                ->where('sessions.0.topic', 'Verb to be')
                ->where('sessions.0.topic_seen', true)
                ->where('sessions.1.topic', 'Present simple')
                ->where('sessions.1.topic_seen', false)
            );
    }

    public function test_import_assigns_the_topic_by_name(): void
    {
        $topic = $this->topic('Verb to be');
        Classroom::factory()->create(['name' => 'Aula 1']);
        $file = UploadedFile::fake()->createWithContent('horarios.csv', "dia,hora_inicio,hora_fin,nivel,aula,modalidad,docente,enlace_virtual,notas,tema\n"
            ."lunes,08:00,10:00,E1-INT,Aula 1,presencial,,,,verb to be\n"
            ."martes,08:00,10:00,E1-INT,Aula 1,presencial,,,,Tema inventado\n");

        $this->actingAs($this->coordinadorUser())
            ->post(route('class-sessions.import.preview'), ['file' => $file, 'week' => '2026-10-12', 'repeat_weeks' => 1])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('rows.0.data.level_topic_id', $topic->id)
                ->where('rows.0.data.topic', 'Verb to be')
                ->where('rows.1.status', 'error')
            );
    }

    public function test_topics_follow_the_level_when_its_group_is_renamed(): void
    {
        $level = Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Kids 1', 'code' => 'K1']);
        $topic = $this->topic('Colors', 1, $level);

        $this->actingAs($this->adminUser())
            ->put(route('levels.update', $level), [
                ...$level->only(['course_id', 'name', 'code', 'required_hours', 'minimum_grade', 'price', 'status']),
                'class_group' => 'Kids Uno',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Kids Uno', $topic->fresh()->class_group);
    }

    public function test_topic_stores_how_it_is_taught_and_the_teacher_instructions(): void
    {
        $coordinador = $this->coordinadorUser();

        $this->actingAs($coordinador)
            ->post(route('level-topics.store'), [
                'name' => 'Verb to be',
                'group_key' => $this->groupKey($this->standard),
                'skills' => ['speaking', 'listening'],
                'teacher_notes' => 'Trabajar el diálogo de la página 12 en parejas.',
            ])
            ->assertSessionHasNoErrors();

        $topic = LevelTopic::query()->sole();
        $this->assertSame(['speaking', 'listening'], $topic->skills);
        $this->assertSame(['Listening', 'Speaking'], $topic->skillLabels());
        $this->assertSame('Trabajar el diálogo de la página 12 en parejas.', $topic->teacher_notes);

        $this->actingAs($coordinador)
            ->put(route('level-topics.update', $topic), [
                'name' => 'Verb to be',
                'group_key' => $this->groupKey($this->standard),
                'skills' => ['reading', 'writing'],
                'teacher_notes' => null,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['reading', 'writing'], $topic->fresh()->skills);
        $this->assertNull($topic->fresh()->teacher_notes);

        $this->actingAs($coordinador)
            ->post(route('level-topics.store'), ['name' => 'X', 'group_key' => $this->groupKey($this->standard), 'skills' => ['dancing']])
            ->assertSessionHasErrors('skills.0');

        $this->actingAs($coordinador)
            ->get(route('level-topics.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('topics.0.skills', ['reading', 'writing'])
                ->where('skills.listening', 'Listening')
            );
    }

    public function test_teacher_sees_the_instructions_and_the_student_only_the_skills(): void
    {
        $this->travelTo('2026-09-30 12:00:00');

        $topic = $this->topic('Verb to be');
        $topic->update(['skills' => ['speaking'], 'teacher_notes' => 'Usar el video de la unidad 1.']);

        $teacherUser = $this->teacherUser();
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
        $session = ClassSession::factory()->create([
            'level_id' => $this->standard->id,
            'level_topic_id' => $topic->id,
            'teacher_id' => $teacher->id,
            'date' => '2026-09-30',
            'start_time' => '14:00',
            'end_time' => '16:00',
        ]);

        $this->actingAs($teacherUser)
            ->get(route('calendar.index', ['date' => '2026-09-30']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('sessions.0.topic_skills', ['Speaking'])
                ->where('sessions.0.topic_teacher_notes', 'Usar el video de la unidad 1.')
            );

        $this->actingAs($teacherUser)
            ->get(route('attendance.create', $session))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('classSession.topic.teacher_notes', 'Usar el video de la unidad 1.')
                ->where('classSession.topic_skills', ['Speaking'])
            );

        $this->actingAs($teacherUser)
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('teacherData.today_sessions.0.topic', 'Verb to be')
                ->where('teacherData.today_sessions.0.topic_teacher_notes', 'Usar el video de la unidad 1.')
            );

        $studentUser = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        Enrollment::factory()->create(['student_id' => $student->id, 'level_id' => $this->intensive->id, 'start_date' => '2026-09-28']);

        $this->actingAs($studentUser)
            ->get(route('student-schedule.index'))
            ->assertDontSee('Usar el video de la unidad 1.')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('sessions.0.topic_skills', ['Speaking'])
                ->missing('sessions.0.topic_teacher_notes')
            );

        $this->actingAs($studentUser)
            ->get(route('calendar.index', ['date' => '2026-09-30']))
            ->assertDontSee('Usar el video de la unidad 1.')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('sessions.0.topic_skills', ['Speaking'])
                ->where('sessions.0.topic_teacher_notes', null)
            );
    }

    public function test_levels_are_listed_by_course_and_route_order_not_alphabetically(): void
    {
        $this->standard->forceFill(['position' => 1])->save();
        $this->intensive->forceFill(['position' => 1])->save();
        Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Advanced Standard', 'position' => 3]);
        Level::factory()->create(['course_id' => $this->course->id, 'name' => 'Basic Standard', 'position' => 2]);
        $kids = Course::factory()->create(['name' => 'Kids']);
        Level::factory()->create(['course_id' => $kids->id, 'name' => 'Kids 1', 'position' => 1]);

        $this->actingAs($this->coordinadorUser())
            ->get(route('level-topics.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('groups', 4)
                ->where('groups', fn ($groups) => collect($groups)
                    ->where('course_id', $this->course->id)
                    ->pluck('group')
                    ->values()
                    ->all() === ['Elementary 1', 'Basic', 'Advanced'])
                ->where('groups', fn ($groups) => collect($groups)->where('course_id', $kids->id)->pluck('group')->values()->all() === ['Kids 1'])
            );
    }

    public function test_topics_grid_is_loaded_from_a_file_after_the_existing_topics(): void
    {
        $this->topic('Greetings');
        $file = UploadedFile::fake()->createWithContent('parrilla.csv', "tema,habilidades,observaciones\n"
            ."Verb to be,\"Listening, Speaking\",Empezar con un video\n"
            ."\n"
            ."Present simple,lectura; escritura,\n");

        $this->actingAs($this->coordinadorUser())
            ->post(route('level-topics.import'), ['group_key' => $this->groupKey($this->standard), 'file' => $file])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('level-topics.index', ['group' => $this->groupKey($this->standard)]));

        $topics = $this->standard->topics();
        $this->assertSame(['Greetings', 'Verb to be', 'Present simple'], $topics->pluck('name')->all());
        $this->assertSame(['listening', 'speaking'], $topics[1]->skills);
        $this->assertSame('Empezar con un video', $topics[1]->teacher_notes);
        $this->assertSame(['reading', 'writing'], $topics[2]->skills);
        $this->assertSame([1, 2, 3], $topics->pluck('position')->all());
    }

    public function test_topics_grid_with_invalid_rows_is_rejected_entirely(): void
    {
        $file = UploadedFile::fake()->createWithContent('parrilla.csv', "tema,habilidades,observaciones\n"
            ."Verb to be,Listening,\n"
            .",Speaking,\n"
            ."Colors,Dancing,\n");

        $this->actingAs($this->coordinadorUser())
            ->post(route('level-topics.import'), ['group_key' => $this->groupKey($this->standard), 'file' => $file])
            ->assertSessionHasErrors(['row_3', 'row_4']);

        $this->assertSame(0, LevelTopic::query()->count());

        $this->actingAs($this->teacherUser())
            ->post(route('level-topics.import'), ['group_key' => $this->groupKey($this->standard), 'file' => $file])
            ->assertForbidden();
        $this->actingAs($this->coordinadorUser())->get(route('level-topics.template'))->assertOk();
    }
}
