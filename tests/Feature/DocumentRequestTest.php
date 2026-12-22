<?php

namespace Tests\Feature;

use App\Models\ClassBooking;
use App\Models\ClassSession;
use App\Models\DocumentRequest;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use App\Models\Level;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use App\Notifications\DocumentRequestedNotification;
use App\Notifications\DocumentRequestReviewedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Parte 15.4 del plan de mejoras: la constancia y el certificado se generan
 * solos, pero el estudiante solo los descarga cuando se valida el pago.
 */
class DocumentRequestTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private User $studentUser;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();

        InstitutionSetting::current();
        $this->studentUser = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $this->studentUser->id]);
        $this->enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'status' => 'activa']);
    }

    public function test_student_requests_a_study_certificate_with_the_payment_receipt(): void
    {
        Notification::fake();
        Storage::fake('local');
        $cajero = $this->cajeroUser();

        $this->actingAs($this->studentUser)
            ->post(route('student-documents.store'), [
                'type' => 'constancia',
                'enrollment_id' => $this->enrollment->id,
                'receipt' => UploadedFile::fake()->image('comprobante.jpg'),
            ])
            ->assertSessionHasNoErrors();

        $documentRequest = DocumentRequest::query()->sole();
        $this->assertSame('solicitado', $documentRequest->status);
        Storage::disk('local')->assertExists($documentRequest->receipt_path);
        Notification::assertSentTo($cajero, DocumentRequestedNotification::class);

        $this->actingAs($this->studentUser)
            ->post(route('student-documents.store'), ['type' => 'constancia', 'enrollment_id' => $this->enrollment->id])
            ->assertSessionHasErrors('type');

        $this->actingAs($this->studentUser)->get(route('document-requests.download', $documentRequest))->assertForbidden();
        $this->actingAs($cajero)->get(route('document-requests.receipt', $documentRequest))->assertOk();
    }

    public function test_cashier_validates_the_payment_and_the_student_can_download(): void
    {
        Notification::fake();
        $documentRequest = DocumentRequest::factory()->create(['enrollment_id' => $this->enrollment->id]);
        $cajero = $this->cajeroUser();

        $this->actingAs($cajero)
            ->post(route('document-requests.approve', $documentRequest), ['amount' => 25000, 'payment_method' => 'Efectivo'])
            ->assertSessionHasNoErrors();

        $documentRequest->refresh();
        $this->assertSame('validado', $documentRequest->status);
        $this->assertSame($cajero->id, $documentRequest->reviewed_by_id);
        $this->assertDatabaseHas('payments', [
            'id' => $documentRequest->payment_id,
            'student_id' => $this->enrollment->student_id,
            'concept' => 'Constancia de estudio',
            'status' => 'pagado',
            'type' => 'otro',
        ]);
        Notification::assertSentTo($this->studentUser, DocumentRequestReviewedNotification::class);

        $response = $this->actingAs($this->studentUser)->get(route('document-requests.download', $documentRequest));
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertDatabaseHas('audit_logs', ['module' => 'certificados', 'action' => 'emitido', 'auditable_id' => $this->enrollment->id]);

        $this->actingAs($cajero)->post(route('document-requests.approve', $documentRequest), ['amount' => 1000])->assertForbidden();
    }

    public function test_study_certificate_follows_the_institution_letter_format(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 10:00'));
        InstitutionSetting::current()->update([
            'name' => 'Active English Institute',
            'city' => 'San José de Cúcuta',
            'academic_program_name' => 'Formación académica en inglés',
            'letterhead_text' => "Licencia 1796 del 12 de septiembre de 2013.\nInstitución para el trabajo y el desarrollo humano.",
        ]);
        $level = $this->enrollment->level;
        $advanced = Level::factory()->create(['course_id' => $level->course_id, 'name' => 'Avanzado', 'class_group' => 'Avanzado']);
        $level->update(['name' => 'Intermedio 1', 'class_group' => 'Intermedio', 'next_level_id' => $advanced->id]);
        Level::recalculatePositions($level->course_id);
        $session = ClassSession::factory()->create(['level_id' => $level->id, 'modality' => 'virtual', 'start_time' => '19:00', 'end_time' => '21:00']);
        ClassBooking::factory()->create(['class_session_id' => $session->id, 'enrollment_id' => $this->enrollment->id]);

        $this->actingAs($this->studentUser)
            ->post(route('student-documents.store'), [
                'type' => 'constancia',
                'enrollment_id' => $this->enrollment->id,
                'addressed_to' => 'Banco de Bogotá',
            ])
            ->assertSessionHasNoErrors();

        $documentRequest = DocumentRequest::query()->sole();
        $this->assertSame('Banco de Bogotá', $documentRequest->addressed_to);
        $documentRequest->update(['status' => 'validado']);

        $data = null;
        View::composer('certificates.constancia', function ($view) use (&$data) {
            $data = $view->getData();
        });

        $this->actingAs($this->studentUser)->get(route('document-requests.download', $documentRequest))->assertOk();

        $this->assertNotNull($data);
        $html = view('certificates.constancia', $data)->render();
        $this->assertStringContainsString('HACE CONSTAR QUE:', $html);
        $this->assertStringContainsString('Licencia 1796 del 12 de septiembre de 2013.', $html);
        $this->assertStringContainsString('FORMACIÓN ACADÉMICA EN INGLÉS', $html);
        $this->assertStringContainsString('Intermedio y Avanzado', $html);
        $this->assertStringContainsString('<td>Virtual</td>', $html);
        $this->assertStringContainsString('<td>Nocturna</td>', $html);
        $this->assertStringContainsString('en la ciudad de San José de Cúcuta', $html);
        $this->assertStringContainsString('a los 27 días del mes de noviembre del año 2026', $html);
        $this->assertStringContainsString('Banco de Bogotá', $html);
    }

    public function test_free_documents_are_validated_without_registering_a_payment(): void
    {
        $documentRequest = DocumentRequest::factory()->create(['enrollment_id' => $this->enrollment->id]);

        $this->actingAs($this->adminUser())->post(route('document-requests.approve', $documentRequest), ['amount' => 0]);

        $this->assertTrue($documentRequest->fresh()->isReady());
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_rejected_request_tells_the_student_why(): void
    {
        Notification::fake();
        $documentRequest = DocumentRequest::factory()->create(['enrollment_id' => $this->enrollment->id]);

        $this->actingAs($this->cajeroUser())
            ->post(route('document-requests.reject', $documentRequest), ['notes' => 'El comprobante no corresponde.'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rechazado', $documentRequest->fresh()->status);
        Notification::assertSentTo($this->studentUser, DocumentRequestReviewedNotification::class);
        $this->actingAs($this->studentUser)->get(route('student-documents.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('requests.0.status', 'rechazado')
                ->where('requests.0.notes', 'El comprobante no corresponde.')
            );
    }

    public function test_certificate_can_only_be_requested_for_an_approved_level(): void
    {
        $this->actingAs($this->studentUser)
            ->post(route('student-documents.store'), ['type' => 'certificado', 'enrollment_id' => $this->enrollment->id])
            ->assertSessionHasErrors('enrollment_id');

        $someoneElses = Enrollment::factory()->create(['status' => 'aprobada']);
        $this->actingAs($this->studentUser)
            ->post(route('student-documents.store'), ['type' => 'certificado', 'enrollment_id' => $someoneElses->id])
            ->assertSessionHasErrors('enrollment_id');

        $this->assertSame(0, DocumentRequest::query()->count());
    }

    public function test_approved_certificate_is_downloaded_only_after_validating_the_payment(): void
    {
        $this->enrollment->update(['status' => 'aprobada', 'actual_end_date' => now()]);

        $this->actingAs($this->studentUser)
            ->get(route('student-certificates.download', $this->enrollment))
            ->assertRedirect(route('student-documents.index'));

        DocumentRequest::factory()->certificate()->validated()->create(['enrollment_id' => $this->enrollment->id]);

        $this->actingAs($this->studentUser)->get(route('student-certificates.download', $this->enrollment))->assertOk();
    }

    public function test_secretary_sees_requests_but_cannot_validate_payments(): void
    {
        $documentRequest = DocumentRequest::factory()->create(['enrollment_id' => $this->enrollment->id]);
        $secretaria = $this->secretariaUser();

        $this->actingAs($secretaria)->get(route('document-requests.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('requests.data', 1)->where('requests.data.0.can_review', false));
        $this->actingAs($secretaria)->post(route('document-requests.approve', $documentRequest), ['amount' => 0])->assertForbidden();
        $this->actingAs($this->teacherUser())->get(route('document-requests.index'))->assertForbidden();
        $this->actingAs($this->studentUser)->get(route('document-requests.index'))->assertForbidden();
    }
}
