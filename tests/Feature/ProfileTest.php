<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRoles;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use InteractsWithRoles, RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_student_changes_name_and_email_and_the_student_record_follows(): void
    {
        $user = $this->studentUser();
        $student = Student::factory()->create(['user_id' => $user->id, 'name' => $user->name, 'email' => $user->email]);

        $this->actingAs($user)
            ->patch('/profile', ['name' => 'Laura Gómez', 'email' => 'laura.nueva@example.com'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertSame('Laura Gómez', $user->fresh()->name);
        $this->assertSame('laura.nueva@example.com', $user->fresh()->email);
        $this->assertSame('Laura Gómez', $student->fresh()->name);
        $this->assertSame('laura.nueva@example.com', $student->fresh()->email);
        $this->assertDatabaseHas('audit_logs', [
            'auditable_type' => Student::class,
            'auditable_id' => $student->id,
            'description' => 'Laura Gómez actualizó su nombre y correo desde su perfil',
        ]);
    }

    public function test_student_cannot_take_an_email_already_in_use(): void
    {
        $user = $this->studentUser();
        Student::factory()->create(['user_id' => $user->id]);
        $other = User::factory()->create();

        $this->actingAs($user)
            ->patch('/profile', ['name' => $user->name, 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
