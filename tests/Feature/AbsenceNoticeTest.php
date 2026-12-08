<?php

namespace Tests\Feature;

use App\Models\AbsenceCallTask;
use App\Models\AbsenceNotice;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use App\Notifications\AbsenceCallTaskNotification;
use App\Notifications\AbsenceNoticeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Parte 16.3 del plan de mejoras: aviso semanal de inasistencia al
 * estudiante y al acudiente, y llamada pendiente después de dos avisos.
 */
class AbsenceNoticeTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private User $studentUser;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-07 07:30'));
        $this->studentUser = $this->studentUser();
        $student = Student::factory()->create([
            'user_id' => $this->studentUser->id,
            'code' => 'EST-077',
            'guardian_email' => 'acudiente@example.com',
        ]);
        $this->enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'status' => 'activa']);
    }

    private function absentOn(string $date, string $status = 'ausente'): void
    {
        Attendance::factory()->create(['enrollment_id' => $this->enrollment->id, 'class_date' => $date, 'status' => $status]);
    }

    public function test_student_and_guardian_receive_the_weekly_notice(): void
    {
        Notification::fake();
        $this->absentOn('2026-12-01');
        $this->absentOn('2026-12-03');

        $this->artisan('app:send-absence-notices')->assertSuccessful();

        Notification::assertSentTo($this->studentUser, AbsenceNoticeNotification::class, fn (AbsenceNoticeNotification $notification) => str_contains($notification->lines()[0], 'faltó a 2 clases entre el 30/11/2026 y el 06/12/2026'));
        Notification::assertSentOnDemand(AbsenceNoticeNotification::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'acudiente@example.com');
        $notice = AbsenceNotice::query()->sole();
        $this->assertSame('2026-11-30', $notice->week_start->toDateString());
        $this->assertSame(2, $notice->absences_count);

        $this->artisan('app:send-absence-notices')->assertSuccessful();
        $this->assertSame(1, AbsenceNotice::query()->count());
    }

    public function test_excused_absences_and_finished_enrollments_do_not_get_a_notice(): void
    {
        Notification::fake();
        $this->absentOn('2026-12-01', 'excusado');
        $finished = Enrollment::factory()->create(['status' => 'aprobada']);
        Attendance::factory()->create(['enrollment_id' => $finished->id, 'class_date' => '2026-12-02', 'status' => 'ausente']);

        $this->artisan('app:send-absence-notices')->assertSuccessful();

        Notification::assertNothingSent();
        $this->assertSame(0, AbsenceNotice::query()->count());
    }

    public function test_after_two_consecutive_notices_the_staff_gets_a_call_task(): void
    {
        Notification::fake();
        $secretaria = $this->secretariaUser();
        AbsenceNotice::factory()->create(['student_id' => $this->enrollment->student_id, 'week_start' => '2026-11-16']);
        AbsenceNotice::factory()->create(['student_id' => $this->enrollment->student_id, 'week_start' => '2026-11-23']);
        $this->absentOn('2026-12-02');

        $this->artisan('app:send-absence-notices')->assertSuccessful();

        $task = AbsenceCallTask::query()->sole();
        $this->assertSame('pendiente', $task->status);
        $this->assertSame(2, $task->notices_count);
        Notification::assertSentTo($secretaria, AbsenceCallTaskNotification::class, fn (AbsenceCallTaskNotification $notification) => $notification->title() === 'Llamar estudiante código EST-077');
    }

    public function test_a_week_without_notice_restarts_the_count(): void
    {
        Notification::fake();
        AbsenceNotice::factory()->create(['student_id' => $this->enrollment->student_id, 'week_start' => '2026-11-09']);
        AbsenceNotice::factory()->create(['student_id' => $this->enrollment->student_id, 'week_start' => '2026-11-23']);
        $this->absentOn('2026-12-02');

        $this->artisan('app:send-absence-notices')->assertSuccessful();

        $this->assertSame(0, AbsenceCallTask::query()->count());
    }

    public function test_staff_registers_the_call(): void
    {
        $task = AbsenceCallTask::factory()->create(['student_id' => $this->enrollment->student_id]);
        $secretaria = $this->secretariaUser();

        $this->actingAs($secretaria)
            ->get(route('absence-call-tasks.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('tasks.data', 1)->where('tasks.data.0.student.code', 'EST-077'));

        $this->actingAs($secretaria)
            ->post(route('absence-call-tasks.complete', $task), ['outcome' => 'contactado', 'notes' => 'Vuelve el lunes'])
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('hecha', $task->status);
        $this->assertSame($secretaria->id, $task->completed_by_id);

        $this->actingAs($secretaria)->post(route('absence-call-tasks.complete', $task), ['outcome' => 'otro'])->assertSessionHasErrors('outcome');
        $this->actingAs($this->teacherUser())->get(route('absence-call-tasks.index'))->assertForbidden();
    }
}
