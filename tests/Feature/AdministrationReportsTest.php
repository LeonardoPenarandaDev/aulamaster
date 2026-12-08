<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Level;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudentObservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Fase 12 del plan de mejoras (parte 18): permisos, observaciones por área,
 * dashboards de estudiantes por programa y de cartera, y uso de la
 * plataforma.
 */
class AdministrationReportsTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_admin_sees_what_each_role_can_do(): void
    {
        $this->actingAs($this->adminUser())
            ->get(route('role-permissions.index'))
            ->assertOk()
            ->assertInertia(function (AssertableInertia $page) {
                $page->component('RolePermissions/Index');
                $modules = collect($page->toArray()['props']['areas'])->flatMap(fn (array $area) => $area['modules'])->keyBy('label');

                $this->assertSame('completo', $modules['Pagos']['access']['cajero']);
                $this->assertNull($modules['Pagos']['access']['profesor']);
                $this->assertSame('consulta', $modules['Calendario de clases']['access']['estudiante']);
                $this->assertSame('completo', $modules['Seguimiento académico']['access']['coordinador']);
                $this->assertNull($modules['Permisos']['access']['secretaria']);
            });

        $this->actingAs($this->secretariaUser())->get(route('role-permissions.index'))->assertForbidden();
    }

    public function test_staff_records_observations_by_area(): void
    {
        $student = Student::factory()->create();
        $cajero = $this->cajeroUser();
        $secretaria = $this->secretariaUser();

        $this->actingAs($cajero)
            ->post(route('student-observations.store'), ['student_id' => $student->id, 'area' => 'cartera', 'body' => 'Promete pagar el viernes.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($secretaria)
            ->post(route('student-observations.store'), ['student_id' => $student->id, 'area' => 'programacion', 'body' => 'Prefiere clases en la tarde.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($secretaria)
            ->post(route('student-observations.store'), ['student_id' => $student->id, 'area' => 'otra', 'body' => 'X'])
            ->assertSessionHasErrors('area');

        $this->actingAs($this->coordinadorUser())
            ->get(route('student-observations.index', ['area' => 'cartera']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('StudentObservations/Index')
                ->has('observations.data', 1)
                ->where('observations.data.0.body', 'Promete pagar el viernes.')
                ->where('observations.data.0.can_delete', false));

        $observation = StudentObservation::query()->where('area', 'cartera')->sole();
        $this->actingAs($secretaria)->delete(route('student-observations.destroy', $observation))->assertForbidden();
        $this->actingAs($cajero)->delete(route('student-observations.destroy', $observation))->assertRedirect();
        $this->assertModelMissing($observation);

        $this->actingAs($this->teacherUser())->get(route('student-observations.index'))->assertForbidden();
    }

    public function test_dashboard_counts_active_students_by_program(): void
    {
        $kids = Level::factory()->create(['course_id' => Course::factory()->create(['program' => 'kids'])->id]);
        $online = Level::factory()->create(['course_id' => Course::factory()->create(['program' => 'online'])->id]);
        $unassigned = Level::factory()->create(['course_id' => Course::factory()->create(['program' => null])->id]);

        Enrollment::factory()->count(2)->create(['level_id' => $kids->id, 'status' => 'activa']);
        Enrollment::factory()->create(['level_id' => $online->id, 'status' => 'activa']);
        Enrollment::factory()->create(['level_id' => $unassigned->id, 'status' => 'activa']);
        Enrollment::factory()->create(['level_id' => $kids->id, 'status' => 'aprobada']);
        $inactive = Student::factory()->create(['status' => 'inactivo']);
        Enrollment::factory()->create(['level_id' => $kids->id, 'status' => 'activa', 'student_id' => $inactive->id]);

        $this->actingAs($this->adminUser())
            ->get(route('dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('stats.students_by_program', [
                    ['key' => 'kids', 'label' => 'Kids', 'count' => 2],
                    ['key' => 'online', 'label' => 'Online', 'count' => 1],
                    ['key' => 'joven_adulto', 'label' => 'Joven y Adulto', 'count' => 0],
                    // El de la matrícula sin programa y el que ya aprobó (sin matrícula en curso).
                    ['key' => 'sin_programa', 'label' => 'Sin programa', 'count' => 2],
                ]));
    }

    public function test_course_program_is_saved_from_the_form(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('courses.store'), ['name' => 'Kids English', 'program' => 'kids', 'status' => 'activo'])
            ->assertSessionHasNoErrors();

        $this->assertSame('kids', Course::query()->where('name', 'Kids English')->value('program'));

        $this->actingAs($this->adminUser())
            ->post(route('courses.store'), ['name' => 'Otro', 'program' => 'adultos', 'status' => 'activo'])
            ->assertSessionHasErrors('program');
    }

    public function test_portfolio_dashboard_splits_overdue_and_upcoming_balances(): void
    {
        $this->travelTo('2026-12-08');
        $kids = Level::factory()->create(['course_id' => Course::factory()->create(['program' => 'kids'])->id]);
        $enrollment = Enrollment::factory()->create(['level_id' => $kids->id, 'status' => 'activa']);

        Payment::factory()->create(['enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'type' => 'mensualidad', 'status' => 'vencido', 'final_amount' => 100000, 'due_date' => '2026-11-28']);
        Payment::factory()->create(['enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'type' => 'mensualidad', 'status' => 'vencido', 'final_amount' => 50000, 'due_date' => '2026-08-01']);
        Payment::factory()->create(['enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'type' => 'mensualidad', 'status' => 'pendiente', 'final_amount' => 80000, 'due_date' => '2027-01-05']);
        Payment::factory()->create(['enrollment_id' => $enrollment->id, 'student_id' => $enrollment->student_id, 'type' => 'matricula', 'status' => 'pagado', 'final_amount' => 999999]);

        $this->actingAs($this->cajeroUser())
            ->get(route('portfolio.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Portfolio/Index')
                ->where('summary.totals.total', 230000)
                ->where('summary.totals.overdue', 150000)
                ->where('summary.totals.upcoming', 80000)
                ->where('summary.totals.overdue_students', 1)
                ->where('summary.aging.0.amount', 100000)
                ->where('summary.aging.3.amount', 50000)
                ->where('summary.by_program.0', ['label' => 'Kids', 'overdue' => 150000, 'upcoming' => 80000])
                ->where('summary.upcoming_by_month.0', ['month' => '2027-01', 'amount' => 80000]));

        $this->actingAs($this->secretariaUser())->get(route('portfolio.index'))->assertForbidden();
    }

    public function test_login_records_the_last_login_and_usage_is_counted(): void
    {
        $user = User::factory()->create(['password' => 'secreto-123']);
        $user->assignRole($this->studentUser()->roles->first());
        Student::factory()->create(['user_id' => $user->id]);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'secreto-123']);
        $this->assertNotNull($user->refresh()->last_login_at);
        auth()->logout();

        $stale = User::factory()->create(['last_login_at' => now()->subDays(45)]);
        Student::factory()->create(['user_id' => $stale->id]);
        $never = User::factory()->create();
        Student::factory()->create(['user_id' => $never->id]);
        Student::factory()->create(['user_id' => null]);
        Student::factory()->create(['user_id' => null, 'status' => 'inactivo']);

        $this->actingAs($this->adminUser())
            ->get(route('platform-usage.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('PlatformUsage/Index')
                ->where('counts', ['activo' => 1, 'inactivo' => 1, 'nunca' => 1, 'sin_cuenta' => 1])
                ->has('students.data', 4));

        $this->actingAs($this->adminUser())
            ->get(route('platform-usage.index', ['usage' => 'nunca']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('students.data', 1)
                ->where('students.data.0.last_login_at', null));
    }
}
