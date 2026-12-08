<?php

namespace Tests\Feature;

use App\Models\ContractSignature;
use App\Models\Enrollment;
use App\Models\Student;
use App\Notifications\EnrollmentDocumentsNotification;
use App\Notifications\PortalCredentialsNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Parte 15.3 del plan de mejoras: la contraseña y los documentos de la
 * matrícula le llegan al estudiante por correo, y quedan listos para
 * enviarlos por WhatsApp.
 */
class PortalCredentialsDeliveryTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_creating_portal_access_emails_the_password_and_prepares_whatsapp(): void
    {
        Notification::fake();
        $student = Student::factory()->create(['email' => 'ana@example.com', 'phone' => '3001234567', 'birth_date' => now()->subYears(25)]);

        $response = $this->actingAs($this->adminUser())->post(route('students.portal-access.store', $student));

        $credentials = $response->getSession()->get('credentials');
        $this->assertSame('ana@example.com', $credentials['email']);
        $this->assertTrue($credentials['emailed']);
        $this->assertSame('3001234567', $credentials['phone']);
        $this->assertStringContainsString("Contraseña: {$credentials['password']}", $credentials['message']);

        Notification::assertSentOnDemand(
            PortalCredentialsNotification::class,
            fn (PortalCredentialsNotification $notification, array $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'ana@example.com'
                && str_contains(implode(' ', $notification->toMail($notifiable)->introLines), $credentials['password']),
        );
    }

    public function test_whatsapp_goes_to_the_guardian_when_the_student_is_a_minor(): void
    {
        Notification::fake();
        $student = Student::factory()->create([
            'email' => 'luis@example.com',
            'phone' => '3001111111',
            'birth_date' => now()->subYears(12),
            'guardian_name' => 'Marta Pérez',
            'guardian_phone' => '3002222222',
        ]);

        $response = $this->actingAs($this->adminUser())->post(route('students.portal-access.store', $student));

        $credentials = $response->getSession()->get('credentials');
        $this->assertSame('3002222222', $credentials['phone']);
        $this->assertStringStartsWith('Hola Marta Pérez', $credentials['message']);
    }

    public function test_resetting_a_student_password_emails_the_new_one(): void
    {
        Notification::fake();
        $user = $this->studentUser();
        Student::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($this->adminUser())->post(route('password-resets.store', $user));

        $this->assertNotNull($response->getSession()->get('credentials'));
        Notification::assertSentOnDemand(PortalCredentialsNotification::class);
    }

    public function test_staff_password_reset_does_not_email_the_password(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->adminUser())->post(route('password-resets.store', $this->cajeroUser()));

        $this->assertNull($response->getSession()->get('credentials'));
        Notification::assertNothingSent();
    }

    public function test_enrollment_documents_are_emailed_to_the_student_and_the_guardian(): void
    {
        Notification::fake();
        $student = Student::factory()->create([
            'email' => 'luis@example.com',
            'birth_date' => now()->subYears(12),
            'guardian_email' => 'marta@example.com',
        ]);
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id]);
        ContractSignature::factory()->create(['enrollment_id' => $enrollment->id, 'status' => 'firmado']);

        $this->actingAs($this->secretariaUser())
            ->post(route('enrollments.documents.send', $enrollment))
            ->assertSessionHas('success', 'Documentos enviados por correo a luis@example.com y marta@example.com.');

        Notification::assertSentOnDemand(EnrollmentDocumentsNotification::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'luis@example.com');
        Notification::assertSentOnDemand(EnrollmentDocumentsNotification::class, fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'marta@example.com');
    }

    public function test_documents_cannot_be_emailed_without_an_email(): void
    {
        Notification::fake();
        $student = Student::factory()->create(['email' => null, 'birth_date' => now()->subYears(25)]);
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id]);

        $this->actingAs($this->secretariaUser())
            ->post(route('enrollments.documents.send', $enrollment))
            ->assertSessionHas('error');

        Notification::assertNothingSent();
    }
}
