<?php

namespace Tests\Feature;

use App\Models\ClassSession;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Fase 14 del plan de mejoras (parte 20): el portal de estudiantes,
 * teachers y titulares en inglés, con opción de pasarlo a español; el
 * personal administrativo sigue en español.
 */
class PortalLocaleTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_portal_users_see_the_platform_in_english_by_default(): void
    {
        $this->actingAs($this->teacherUser())
            ->get(route('profile.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('locale', 'en')
                ->where('locales', ['en' => 'English', 'es' => 'Español'])
                ->where('translations.Mi perfil', 'My profile'));
    }

    public function test_staff_keeps_working_in_spanish(): void
    {
        $this->actingAs($this->secretariaUser())
            ->get(route('profile.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('locale', 'es')
                ->where('locales', null)
                ->where('translations', []));

        $this->actingAs($this->secretariaUser())
            ->patch(route('locale.update'), ['locale' => 'en'])
            ->assertForbidden();
    }

    public function test_a_portal_user_can_switch_to_spanish(): void
    {
        $student = $this->studentUser();

        $this->actingAs($student)
            ->patch(route('locale.update'), ['locale' => 'es'])
            ->assertRedirect();

        $this->assertSame('es', $student->refresh()->locale);
        $this->assertSame('es', $student->preferredLocale());

        $this->actingAs($student)
            ->get(route('profile.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('locale', 'es')
                ->where('translations', []));

        $this->actingAs($student)
            ->patch(route('locale.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
    }

    public function test_server_messages_follow_the_portal_language(): void
    {
        $user = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $user->id]);
        $enrollment = Enrollment::factory()->create(['student_id' => $student->id, 'status' => 'activa']);
        $session = ClassSession::factory()->create(['date' => now()->subDay()->toDateString()]);

        $this->actingAs($user)
            ->post(route('class-bookings.store', $session))
            ->assertSessionHasErrors(['booking' => 'You can only book classes for your level.']);

        $user->forceFill(['locale' => 'es'])->save();

        $this->actingAs($user)
            ->post(route('class-bookings.store', $session))
            ->assertSessionHasErrors(['booking' => 'Solo puedes programarte en clases de tu nivel.']);

        $this->assertNotSame($enrollment->level_id, $session->level_id);
    }

    public function test_the_translation_file_is_valid_and_complete_for_dynamic_labels(): void
    {
        $translations = json_decode((string) file_get_contents(lang_path('en.json')), true);

        $this->assertIsArray($translations);
        foreach (['Inicio', 'Calendario', 'Horarios', 'Material', 'Temas', 'Documentos', 'Planeación', 'Presente', 'Ausente', 'Excusado', 'Constancia de estudio', 'Listo para descargar'] as $key) {
            $this->assertArrayHasKey($key, $translations, "Falta la traducción de \"{$key}\".");
        }
    }
}
