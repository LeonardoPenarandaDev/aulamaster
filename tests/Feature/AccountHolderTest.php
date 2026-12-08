<?php

namespace Tests\Feature;

use App\Actions\Payments\ProcessMonthlyFees;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Notifications\AccountHolderPaymentNotification;
use App\Notifications\MonthlyFeeGeneratedNotification;
use App\Notifications\PortalCredentialsNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Fase 13 del plan de mejoras (parte 19): el titular tiene su propio
 * usuario y consulta la cartera y el informe académico de sus estudiantes.
 */
class AccountHolderTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function holderOf(Student ...$students): User
    {
        $this->ensureRolesExist();
        $holder = User::factory()->create();
        $holder->assignRole('titular');
        $holder->heldStudents()->attach(collect($students)->pluck('id'));

        return $holder;
    }

    public function test_secretary_grants_access_to_the_guardian_and_reuses_it_for_siblings(): void
    {
        Notification::fake();
        $secretaria = $this->secretariaUser();
        $first = Student::factory()->create(['guardian_name' => 'Marta Gómez', 'guardian_email' => 'marta@correo.test']);
        $sibling = Student::factory()->create();

        $this->actingAs($secretaria)
            ->post(route('students.account-holders.store', $first), ['name' => 'Marta Gómez', 'email' => 'marta@correo.test'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('credentials');

        $holder = User::query()->where('email', 'marta@correo.test')->sole();
        $this->assertTrue($holder->hasRole('titular'));
        Notification::assertSentOnDemand(PortalCredentialsNotification::class);

        $this->actingAs($secretaria)
            ->post(route('students.account-holders.store', $sibling), ['name' => 'Marta', 'email' => 'marta@correo.test'])
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('credentials');

        $this->assertSame(1, User::query()->where('email', 'marta@correo.test')->count());
        $this->assertEqualsCanonicalizing([$first->id, $sibling->id], $holder->heldStudents()->pluck('students.id')->all());

        $this->actingAs($secretaria)->delete(route('students.account-holders.destroy', [$first, $holder]));
        $this->assertTrue($holder->refresh()->is_active);
        $this->actingAs($secretaria)->delete(route('students.account-holders.destroy', [$sibling, $holder]));
        $this->assertFalse($holder->refresh()->is_active);
    }

    public function test_an_email_of_another_account_cannot_become_a_holder(): void
    {
        $student = Student::factory()->create();
        $staff = $this->cajeroUser();

        $this->actingAs($this->adminUser())
            ->post(route('students.account-holders.store', $student), ['name' => 'X', 'email' => $staff->email])
            ->assertSessionHasErrors('email');

        $this->assertFalse($staff->refresh()->hasRole('titular'));
        $this->actingAs($this->cajeroUser())
            ->post(route('students.account-holders.store', $student), ['name' => 'X', 'email' => 'x@correo.test'])
            ->assertForbidden();
    }

    public function test_holder_sees_only_their_students_in_read_only_mode(): void
    {
        $student = Student::factory()->create();
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'status' => 'activa']);
        Payment::factory()->create(['student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'status' => 'vencido', 'final_amount' => 120000, 'concept' => 'Mensualidad noviembre']);
        Payment::factory()->create(['student_id' => $student->id, 'enrollment_id' => $enrollment->id, 'status' => 'pagado', 'final_amount' => 300000, 'paid_at' => '2026-10-01']);
        $other = Student::factory()->create();
        $holder = $this->holderOf($student);

        $this->actingAs($holder)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Portal/HolderDashboard')
                ->has('students', 1)
                ->where('students.0.id', $student->id)
                ->where('students.0.account.status', 'vencido')
                ->where('students.0.next_payment.concept', 'Mensualidad noviembre'));

        $this->actingAs($holder)
            ->get(route('holder-students.show', $student))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Portal/HolderStudent')
                ->where('account.balance', 120000)
                ->has('pendingPayments', 1)
                ->has('paidPayments', 1)
                ->has('enrollments', 1));

        $this->actingAs($holder)->get(route('holder-students.show', $other))->assertForbidden();
        $this->actingAs($holder)->get(route('students.index'))->assertForbidden();
        $this->actingAs($holder)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($this->studentUser())->get(route('holder-students.show', $student))->assertForbidden();
    }

    public function test_holder_receives_a_friendly_reminder_and_the_guardian_mail_is_not_duplicated(): void
    {
        Notification::fake();
        $this->adminUser();
        $student = Student::factory()->create(['birth_date' => now()->subYears(12), 'guardian_email' => 'papa@correo.test']);
        Enrollment::factory()->create([
            'student_id' => $student->id,
            'level_id' => Level::factory()->create(['monthly_fee' => 250000])->id,
            'status' => 'activa',
            'start_date' => '2026-09-01',
        ]);
        $holder = $this->holderOf($student);
        $holder->update(['email' => 'papa@correo.test']);

        Carbon::setTestNow('2026-10-01 06:00');
        app(ProcessMonthlyFees::class)->handle();

        Notification::assertSentTo($holder, AccountHolderPaymentNotification::class, function (AccountHolderPaymentNotification $notification) use ($student) {
            return str_contains($notification->title(), $student->name);
        });
        Notification::assertSentOnDemandTimes(MonthlyFeeGeneratedNotification::class, 1);
    }

    public function test_inactive_holders_are_not_notified(): void
    {
        Notification::fake();
        $this->adminUser();
        $enrollment = Enrollment::factory()->create([
            'level_id' => Level::factory()->create(['monthly_fee' => 250000])->id,
            'status' => 'activa',
            'start_date' => '2026-09-01',
        ]);
        $holder = $this->holderOf($enrollment->student);
        $holder->update(['is_active' => false]);

        Carbon::setTestNow('2026-10-01 06:00');
        app(ProcessMonthlyFees::class)->handle();

        Notification::assertNotSentTo($holder, AccountHolderPaymentNotification::class);
    }
}
