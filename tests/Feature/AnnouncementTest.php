<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Evaluation;
use App\Models\Student;
use App\Models\Teacher;
use App\Notifications\AnnouncementNotification;
use App\Notifications\EvaluationFailedNotification;
use App\Notifications\EvaluationResultPublishedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Partes 16.1 y 16.2 del plan de mejoras: mensajes del administrador y
 * aviso de resultados de exámenes.
 */
class AnnouncementTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_admin_sends_a_message_to_all_students(): void
    {
        Notification::fake();
        $students = [$this->studentUser(), $this->studentUser()];
        $teacher = $this->teacherUser();
        $inactive = $this->studentUser();
        $inactive->update(['is_active' => false]);

        $this->actingAs($this->adminUser())
            ->post(route('announcements.store'), [
                'title' => 'Cierre por festivo',
                'body' => "El lunes no hay clases.\n\nNos vemos el martes.",
                'audience' => 'estudiantes',
            ])
            ->assertSessionHas('success', 'Mensaje enviado a 2 personas.');

        Notification::assertSentTo($students, AnnouncementNotification::class, function (AnnouncementNotification $notification, array $channels) {
            return $channels === ['database'] && $notification->lines() === ['El lunes no hay clases.', 'Nos vemos el martes.'];
        });
        Notification::assertNotSentTo([$teacher, $inactive], AnnouncementNotification::class);
        $this->assertDatabaseHas('announcements', ['title' => 'Cierre por festivo', 'recipients_count' => 2]);
    }

    public function test_message_to_a_level_reaches_only_its_students_and_can_go_by_email(): void
    {
        Notification::fake();
        $inLevel = $this->studentUser();
        $enrollment = Enrollment::factory()->create([
            'student_id' => Student::factory()->create(['user_id' => $inLevel->id])->id,
            'status' => 'activa',
        ]);
        $otherLevel = $this->studentUser();
        Enrollment::factory()->create(['student_id' => Student::factory()->create(['user_id' => $otherLevel->id])->id, 'status' => 'activa']);

        $this->actingAs($this->adminUser())->post(route('announcements.store'), [
            'title' => 'Examen',
            'body' => 'El examen es el viernes.',
            'audience' => 'nivel',
            'level_id' => $enrollment->level_id,
            'send_email' => true,
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($inLevel, AnnouncementNotification::class, fn ($notification, array $channels) => $channels === ['database', 'mail']);
        Notification::assertNotSentTo($otherLevel, AnnouncementNotification::class);
    }

    public function test_message_to_specific_people(): void
    {
        Notification::fake();
        $teacher = $this->teacherUser();
        $student = $this->studentUser();
        $staff = $this->cajeroUser();

        $this->actingAs($this->adminUser())->post(route('announcements.store'), [
            'title' => 'Reunión',
            'body' => 'Reunión el jueves.',
            'audience' => 'personas',
            'user_ids' => [$teacher->id, $staff->id],
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($teacher, AnnouncementNotification::class);
        Notification::assertNotSentTo([$student, $staff], AnnouncementNotification::class);

        $this->actingAs($this->adminUser())
            ->post(route('announcements.store'), ['title' => 'X', 'body' => 'Y', 'audience' => 'personas'])
            ->assertSessionHasErrors('user_ids');
    }

    public function test_only_admin_sends_messages(): void
    {
        $this->actingAs($this->coordinadorUser())->get(route('announcements.index'))->assertForbidden();
        $this->actingAs($this->teacherUser())->post(route('announcements.store'), ['title' => 'X', 'body' => 'Y', 'audience' => 'todos'])->assertForbidden();
        $this->actingAs($this->adminUser())->get(route('announcements.index'))->assertOk();
    }

    public function test_student_and_guardian_are_notified_when_an_exam_result_is_registered(): void
    {
        Notification::fake();
        $user = $this->studentUser();
        $student = Student::factory()->create([
            'user_id' => $user->id,
            'birth_date' => now()->subYears(13),
            'guardian_email' => 'acudiente@example.com',
        ]);
        $enrollment = Enrollment::factory()->create([
            'student_id' => $student->id,
            'status' => 'activa',
            'required_hours' => 100,
            'accumulated_hours' => 100,
        ]);
        $passed = Evaluation::factory()->create(['level_id' => $enrollment->level_id, 'minimum_grade' => 70, 'status' => 'activo']);
        $failed = Evaluation::factory()->create(['level_id' => $enrollment->level_id, 'minimum_grade' => 70, 'status' => 'activo']);
        $teacher = Teacher::factory()->create();
        $admin = $this->adminUser();

        $this->actingAs($admin)->post(route('enrollments.evaluation-results.store', $enrollment), [
            'evaluation_id' => $passed->id,
            'teacher_id' => $teacher->id,
            'evaluated_at' => now()->toDateString(),
            'grade' => 90,
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, EvaluationResultPublishedNotification::class);
        Notification::assertSentOnDemand(EvaluationResultPublishedNotification::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'acudiente@example.com');

        $this->actingAs($admin)->post(route('enrollments.evaluation-results.store', $enrollment), [
            'evaluation_id' => $failed->id,
            'teacher_id' => $teacher->id,
            'evaluated_at' => now()->toDateString(),
            'grade' => 40,
        ])->assertSessionHasNoErrors();

        Notification::assertSentTo($user, EvaluationFailedNotification::class);
    }
}
