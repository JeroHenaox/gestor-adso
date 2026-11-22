<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_redirects_to_aprendices(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/aprendices');
    }

    public function test_guests_cannot_access_aprendices(): void
    {
        $response = $this->get('/aprendices');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_users_can_access_aprendices(): void
    {
        $user = User::factory()->create([
            'role' => 'aprendiz',
        ]);

        $response = $this->actingAs($user)->get('/aprendices');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_aprendices(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get('/aprendices');

        $response->assertStatus(200);
    }

    public function test_instructor_can_access_aprendices(): void
    {
        $user = User::factory()->create([
            'role' => 'instructor',
        ]);

        $response = $this->actingAs($user)->get('/aprendices');

        $response->assertStatus(200);
    }

    public function test_aprendiz_cannot_access_create_form(): void
    {
        $user = User::factory()->create([
            'role' => 'aprendiz',
        ]);

        $response = $this->actingAs($user)->get('/aprendices/create');

        $response->assertForbidden();
    }

    public function test_instructor_can_access_create_form(): void
    {
        $user = User::factory()->create([
            'role' => 'instructor',
        ]);

        $response = $this->actingAs($user)->get('/aprendices/create');

        $response->assertOk();
    }

    public function test_admin_can_access_create_form(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
        ]);

        $response = $this->actingAs($user)->get('/aprendices/create');

        $response->assertOk();
    }
}
