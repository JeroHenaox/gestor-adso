<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Cambio seguro de la contraseña propia desde el perfil de Breeze.
 */
class PasswordSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_shows_the_password_form(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_current_password_must_be_correct(): void
    {
        $user = User::factory()->create();
        $hashBefore = $user->password;

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'incorrecta',
            'password' => 'NuevaClave12345',
            'password_confirmation' => 'NuevaClave12345',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password')
            ->assertRedirect('/profile');

        $this->assertSame($hashBefore, $user->fresh()->password);
    }

    public function test_confirmation_must_match(): void
    {
        $user = User::factory()->create();
        $hashBefore = $user->password;

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'NuevaClave12345',
            'password_confirmation' => 'OtraClaveDistinta1',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertSame($hashBefore, $user->fresh()->password);
    }

    public function test_password_must_meet_minimum_length(): void
    {
        $user = User::factory()->create();
        $hashBefore = $user->password;

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'Ab1',
            'password_confirmation' => 'Ab1',
        ])->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertSame($hashBefore, $user->fresh()->password);
    }

    public function test_password_is_changed_hashed_and_new_password_logs_in(): void
    {
        $user = User::factory()->create(['email' => 'cambio@example.com']);

        $this->actingAs($user)->from('/profile')->put('/password', [
            'current_password' => 'password',
            'password' => 'NuevaClave12345',
            'password_confirmation' => 'NuevaClave12345',
        ])->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $stored = $user->fresh()->password;
        $this->assertNotSame('NuevaClave12345', $stored);
        $this->assertTrue(Hash::check('NuevaClave12345', $stored));

        // Cierra sesión: la clave vieja ya no sirve y la nueva sí
        $this->post('/logout');
        $this->assertGuest();

        $this->post('/login', ['email' => 'cambio@example.com', 'password' => 'password']);
        $this->assertGuest();

        $this->post('/login', ['email' => 'cambio@example.com', 'password' => 'NuevaClave12345']);
        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_every_role_can_change_their_own_password(): void
    {
        foreach (['admin', 'instructor', 'aprendiz'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)->from('/profile')->put('/password', [
                'current_password' => 'password',
                'password' => 'NuevaClave12345',
                'password_confirmation' => 'NuevaClave12345',
            ])->assertSessionHasNoErrors();

            $this->assertTrue(Hash::check('NuevaClave12345', $user->fresh()->password));
        }
    }
}
