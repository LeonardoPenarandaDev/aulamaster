<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassPlan;
use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\LevelTopic;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\TeacherDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Fase 11 del plan de mejoras (partes 17.2, 17.3 y 17.4): seguimiento
 * académico, temas vistos, documentos académicos y planeación de clases.
 */
class AcademicTrackingTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_coordinator_lists_ongoing_students_sorted_by_next_exam(): void
    {
        $later = Enrollment::factory()->create(['status' => 'activa', 'next_exam_date' => '2026-12-20']);
        $sooner = Enrollment::factory()->create(['status' => 'activa', 'next_exam_date' => '2026-12-10']);
        $withoutDate = Enrollment::factory()->create(['status' => 'activa']);
        Enrollment::factory()->create(['status' => 'cancelada']);

        $this->actingAs($this->coordinadorUser())
            ->get(route('academic-tracking.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('AcademicTracking/Index')
                ->has('enrollments.data', 3)
                ->where('enrollments.data.0.id', $sooner->id)
                ->where('enrollments.data.1.id', $later->id)
                ->where('enrollments.data.2.id', $withoutDate->id));
    }

    public function test_only_admin_and_coordinator_access_academic_tracking(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($this->teacherUser())->get(route('academic-tracking.index'))->assertForbidden();
        $this->actingAs($this->cajeroUser())->get(route('academic-tracking.show', $student))->assertForbidden();
        $this->actingAs($this->adminUser())->get(route('academic-tracking.show', $student))->assertOk();
    }

    public function test_coordinator_records_the_diagnostic_and_the_next_exam(): void
    {
        $student = Student::factory()->create();
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'status' => 'activa']);
        $coordinator = $this->coordinadorUser();

        $this->actingAs($coordinator)
            ->patch(route('academic-tracking.students.update', $student), [
                'diagnostic_grade' => 72.5,
                'diagnostic_date' => '2026-11-02',
                'academic_notes' => 'Le cuesta el listening.',
            ])
            ->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertEquals(72.5, $student->diagnostic_grade);
        $this->assertSame('2026-11-02', $student->diagnostic_date->toDateString());
        $this->assertSame('Le cuesta el listening.', $student->academic_notes);

        $this->actingAs($coordinator)
            ->patch(route('academic-tracking.enrollments.update', $enrollment), ['next_exam_date' => '2026-12-15'])
            ->assertSessionHasNoErrors();
        $this->assertSame('2026-12-15', $enrollment->refresh()->next_exam_date->toDateString());

        $this->actingAs($coordinator)
            ->patch(route('academic-tracking.students.update', $student), ['diagnostic_grade' => 150])
            ->assertSessionHasErrors('diagnostic_grade');
    }

    public function test_certificate_delivery_is_only_recorded_for_approved_levels(): void
    {
        $active = Enrollment::factory()->create(['status' => 'activa']);
        $approved = Enrollment::factory()->create(['status' => 'aprobada']);
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->patch(route('academic-tracking.enrollments.update', $active), ['certificate_delivered' => true])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->patch(route('academic-tracking.enrollments.update', $approved), ['certificate_delivered' => true])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($approved->refresh()->certificate_delivered_at);

        $this->actingAs($admin)
            ->get(route('academic-tracking.show', $approved->student_id))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('enrollments.0.certificate.delivered_at', now()->toDateString()));

        $this->actingAs($admin)
            ->patch(route('academic-tracking.enrollments.update', $approved), ['certificate_delivered' => false]);
        $this->assertNull($approved->refresh()->certificate_delivered_at);
    }

    public function test_student_sees_which_topics_of_the_level_were_seen(): void
    {
        $studentUser = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $level = Level::factory()->create(['class_group' => 'Elementary 1']);
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'level_id' => $level->id, 'status' => 'activa']);
        $seen = LevelTopic::factory()->create(['course_id' => $level->course_id, 'class_group' => 'Elementary 1', 'name' => 'Verb to be', 'position' => 1]);
        $missed = LevelTopic::factory()->create(['course_id' => $level->course_id, 'class_group' => 'Elementary 1', 'name' => 'Past simple', 'position' => 2]);

        foreach ([['2026-11-03', 'presente', $seen], ['2026-11-10', 'presente', $seen], ['2026-11-17', 'ausente', $missed]] as [$date, $status, $topic]) {
            $session = ClassSession::factory()->create(['level_id' => $level->id, 'level_topic_id' => $topic->id, 'date' => $date]);
            Attendance::factory()->create([
                'class_session_id' => $session->id,
                'enrollment_id' => $enrollment->id,
                'class_date' => $date,
                'status' => $status,
            ]);
        }

        $this->actingAs($studentUser)
            ->get(route('student-topics.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('StudentTopics/Index')
                ->has('topics', 2)
                ->where('topics.0.name', 'Verb to be')
                ->where('topics.0.times', 2)
                ->where('topics.0.last_date', '2026-11-10')
                ->where('topics.1.name', 'Past simple')
                ->where('topics.1.times', 0)
                ->has('history', 1));

        $this->actingAs($this->coordinadorUser())
            ->get(route('academic-tracking.show', ['student' => $student, 'from' => '2026-11-05']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('history.summary.present', 1)
                ->where('history.summary.absent', 1)
                ->where('history.topics.0.dates', ['2026-11-10']));
    }

    public function test_teachers_share_academic_documents_that_students_cannot_see(): void
    {
        Storage::fake('local');
        $teacherUser = $this->teacherUser();

        $this->actingAs($teacherUser)
            ->post(route('teacher-documents.store'), [
                'title' => 'Rúbrica de speaking',
                'file' => UploadedFile::fake()->create('rubrica.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $document = TeacherDocument::query()->sole();
        Storage::disk('local')->assertExists($document->file_path);

        $this->actingAs($this->coordinadorUser())->get(route('teacher-documents.download', $document))->assertOk();
        $this->actingAs($this->studentUser())->get(route('teacher-documents.index'))->assertForbidden();

        $this->actingAs($this->teacherUser())->delete(route('teacher-documents.destroy', $document))->assertForbidden();
        $this->actingAs($teacherUser)->delete(route('teacher-documents.destroy', $document))->assertRedirect();
        $this->assertModelMissing($document);
        Storage::disk('local')->assertMissing($document->file_path);
    }

    public function test_large_or_unsupported_documents_are_rejected(): void
    {
        Storage::fake('local');

        $this->actingAs($this->teacherUser())
            ->post(route('teacher-documents.store'), [
                'title' => 'Video',
                'file' => UploadedFile::fake()->create('clase.pdf', TeacherDocument::MAX_KB + 1, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->teacherUser())
            ->post(route('teacher-documents.store'), [
                'title' => 'Script',
                'file' => UploadedFile::fake()->create('script.exe', 10),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('teacher_documents', 0);
    }

    public function test_teacher_plans_classes_and_staff_reviews_them(): void
    {
        $teacherUser = $this->teacherUser();
        $teacher = Teacher::factory()->create(['user_id' => $teacherUser->id]);
        $level = Level::factory()->create(['class_group' => 'Elementary 1']);
        $topic = LevelTopic::factory()->create(['course_id' => $level->course_id, 'class_group' => 'Elementary 1']);
        $otherTopic = LevelTopic::factory()->create(['class_group' => 'Advanced 1']);

        $this->actingAs($teacherUser)
            ->post(route('class-plans.store'), [
                'date' => '2026-12-10',
                'title' => 'Introducción al pasado',
                'level_id' => $level->id,
                'level_topic_id' => $otherTopic->id,
            ])
            ->assertSessionHasErrors('level_topic_id');

        $this->actingAs($teacherUser)
            ->post(route('class-plans.store'), [
                'date' => '2026-12-10',
                'title' => 'Introducción al pasado',
                'level_id' => $level->id,
                'level_topic_id' => $topic->id,
                'activities' => 'Juego de roles',
            ])
            ->assertSessionHasNoErrors();

        $plan = ClassPlan::query()->sole();
        $this->assertSame($teacher->id, $plan->teacher_id);

        $otherTeacherPlan = ClassPlan::factory()->create(['date' => '2026-12-11']);

        $this->actingAs($teacherUser)
            ->get(route('class-plans.index', ['month' => '2026-12']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('ClassPlans/Index')
                ->has('plans', 1)
                ->where('plans.0.can_edit', true)
                ->where('canCreate', true));

        $this->actingAs($teacherUser)->delete(route('class-plans.destroy', $otherTeacherPlan))->assertForbidden();

        $coordinator = $this->coordinadorUser();
        $this->actingAs($coordinator)
            ->get(route('class-plans.index', ['month' => '2026-12']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('plans', 2)
                ->where('plans.0.can_edit', false)
                ->where('canCreate', false));

        $this->actingAs($coordinator)
            ->get(route('class-plans.index', ['month' => '2026-12', 'teacher_id' => $teacher->id]))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('plans', 1));

        $this->actingAs($coordinator)->post(route('class-plans.store'), ['date' => '2026-12-10', 'title' => 'X'])->assertForbidden();

        $this->actingAs($teacherUser)
            ->put(route('class-plans.update', $plan), ['date' => '2026-12-12', 'title' => 'Pasado simple'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Pasado simple', $plan->refresh()->title);
    }
}
