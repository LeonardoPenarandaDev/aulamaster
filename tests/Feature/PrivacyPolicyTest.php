<?php

namespace Tests\Feature;

use App\Models\InstitutionSetting;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

/**
 * Parte 15.1 del plan de mejoras: con la política de datos publicada, cada
 * usuario la acepta con una casilla; las políticas son públicas. Parte
 * 15.2: el manual del estudiante en PDF.
 */
class PrivacyPolicyTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    private function publishPolicies(string $privacy = "Tratamos tus datos según la Ley 1581.\n\nPuedes consultarlos cuando quieras."): void
    {
        $admin = $this->adminUser();
        $admin->forceFill(['privacy_policy_accepted_at' => now()->addYear()])->save();

        $this->actingAs($admin)
            ->post(route('institution-settings.update'), [
                'name' => 'Instituto Horizonte',
                'privacy_policy' => $privacy,
                'cookies_policy' => 'Solo usamos cookies necesarias.',
            ])
            ->assertSessionHasNoErrors();

        auth()->logout();
    }

    public function test_nothing_is_asked_while_the_institution_has_not_published_the_policy(): void
    {
        $this->actingAs($this->studentUser())->get(route('profile.edit'))->assertOk();
        $this->get(route('policies.show', 'datos-personales'))->assertNotFound();
    }

    public function test_user_must_accept_the_published_policy_with_the_checkbox(): void
    {
        $this->publishPolicies();
        $user = $this->studentUser();

        $this->actingAs($user)->get(route('profile.edit'))->assertRedirect(route('privacy-consent.show'));
        $this->actingAs($user)->get(route('privacy-consent.show'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Policies/Accept')
                ->where('paragraphs', ['Tratamos tus datos según la Ley 1581.', 'Puedes consultarlos cuando quieras.'])
                ->where('isUpdate', false)
            );

        $this->actingAs($user)->post(route('privacy-consent.store'))->assertSessionHasErrors('accepted');
        $this->assertNull($user->fresh()->privacy_policy_accepted_at);

        $this->actingAs($user)->post(route('privacy-consent.store'), ['accepted' => true])->assertRedirect(route('profile.edit'));
        $this->assertNotNull($user->fresh()->privacy_policy_accepted_at);
        $this->assertDatabaseHas('audit_logs', ['module' => 'politicas', 'action' => 'aceptado', 'auditable_id' => $user->id]);

        $this->actingAs($user->fresh())->get(route('profile.edit'))->assertOk();
    }

    public function test_changing_the_policy_text_asks_everyone_to_accept_it_again(): void
    {
        $this->publishPolicies();
        $user = $this->studentUser();
        $user->forceFill(['privacy_policy_accepted_at' => now()])->save();
        $this->travel(1)->minutes();

        $this->publishPolicies('Texto nuevo de la política.');

        $this->actingAs($user->fresh())->get(route('profile.edit'))->assertRedirect(route('privacy-consent.show'));
        $this->actingAs($user->fresh())->get(route('privacy-consent.show'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('isUpdate', true));
    }

    public function test_saving_the_same_text_does_not_ask_to_accept_again(): void
    {
        $this->publishPolicies();
        $version = InstitutionSetting::current()->privacy_policy_updated_at;
        $this->travel(1)->minutes();

        $this->publishPolicies();

        $this->assertTrue($version->equalTo(InstitutionSetting::current()->privacy_policy_updated_at));
    }

    public function test_policies_are_public(): void
    {
        $this->publishPolicies();

        $this->get(route('policies.show', 'datos-personales'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Policies/Show')->where('title', 'Política de tratamiento de datos personales'));
        $this->get(route('policies.show', 'cookies'))->assertOk();
        $this->get(route('policies.show', 'otra'))->assertNotFound();
    }

    public function test_admin_uploads_the_student_manual_and_students_can_open_it(): void
    {
        Storage::fake('local');
        $admin = $this->adminUser();

        $this->actingAs($admin)
            ->post(route('institution-settings.update'), [
                'name' => 'Instituto Horizonte',
                'student_manual' => UploadedFile::fake()->create('manual.pdf', 300, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $path = InstitutionSetting::current()->student_manual_path;
        Storage::disk('local')->assertExists($path);

        $user = $this->studentUser();
        Student::factory()->create(['user_id' => $user->id]);
        $this->actingAs($user)->get(route('student-manual.show'))->assertOk();
        $this->actingAs($user)->get(route('student-documents.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('hasManual', true));

        $this->actingAs($admin)->post(route('institution-settings.update'), ['name' => 'Instituto Horizonte', 'remove_student_manual' => true]);
        Storage::disk('local')->assertMissing($path);
        $this->actingAs($user)->get(route('student-manual.show'))->assertNotFound();
    }

    public function test_manual_must_be_a_pdf(): void
    {
        $this->actingAs($this->adminUser())
            ->post(route('institution-settings.update'), [
                'name' => 'Instituto Horizonte',
                'student_manual' => UploadedFile::fake()->image('manual.png'),
            ])
            ->assertSessionHasErrors('student_manual');
    }
}
