<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Acceso al módulo de administración de usuarios (Gate manage-users).
 */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $user = User::factory()->create();

        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/users/create')->assertRedirect('/login');
        $this->post('/admin/users', [])->assertRedirect('/login');
        $this->get("/admin/users/{$user->id}/edit")->assertRedirect('/login');
        $this->put("/admin/users/{$user->id}", [])->assertRedirect('/login');
        $this->delete("/admin/users/{$user->id}")->assertRedirect('/login');
    }

    public function test_admin_can_access_users_module(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->create();

        $this->actingAs($admin)->get('/admin/users')
            ->assertOk()
            ->assertViewIs('admin.users.index');

        $this->actingAs($admin)->get('/admin/users/create')->assertOk();
        $this->actingAs($admin)->get("/admin/users/{$target->id}/edit")->assertOk();
    }

    public function test_instructor_is_blocked_with_403(): void
    {
        $this->assertAdminRoutesForbiddenFor(User::factory()->instructor()->create());
    }

    public function test_aprendiz_is_blocked_with_403(): void
    {
        $this->assertAdminRoutesForbiddenFor(User::factory()->aprendiz()->create());
    }

    public function test_blocked_requests_do_not_change_any_data(): void
    {
        $instructor = User::factory()->instructor()->create();
        $target = User::factory()->aprendiz()->create();
        $total = User::count();

        $this->actingAs($instructor)->post('/admin/users', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
            'role' => 'admin',
            'password' => 'ClaveSegura123',
        ])->assertForbidden();

        $this->actingAs($instructor)
            ->put("/admin/users/{$target->id}", [
                'name' => 'Cambiado',
                'email' => $target->email,
                'role' => 'admin',
            ])->assertForbidden();

        $this->actingAs($instructor)
            ->delete("/admin/users/{$target->id}")->assertForbidden();

        $this->assertSame($total, User::count());
        $this->assertSame('aprendiz', $target->fresh()->role);
    }

    public function test_users_menu_is_visible_only_for_admin(): void
    {
        $url = route('admin.users.index');

        $this->actingAs(User::factory()->admin()->create())
            ->get('/aprendices')
            ->assertOk()
            ->assertSee($url, false);

        $this->actingAs(User::factory()->instructor()->create())
            ->get('/aprendices')
            ->assertOk()
            ->assertDontSee($url, false);

        $this->actingAs(User::factory()->aprendiz()->create())
            ->get('/aprendices')
            ->assertOk()
            ->assertDontSee($url, false);
    }

    public function test_profile_link_is_visible_for_every_role(): void
    {
        $profile = route('profile.edit');

        foreach (['admin', 'instructor', 'aprendiz'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/aprendices')
                ->assertOk()
                ->assertSee($profile, false);
        }
    }

    public function test_manage_users_gate_only_allows_admin(): void
    {
        $this->assertTrue(User::factory()->admin()->make()->can('manage-users'));
        $this->assertFalse(User::factory()->instructor()->make()->can('manage-users'));
        $this->assertFalse(User::factory()->aprendiz()->make()->can('manage-users'));
    }

    public function test_role_helpers_work(): void
    {
        $admin = User::factory()->admin()->make();
        $instructor = User::factory()->instructor()->make();
        $aprendiz = User::factory()->aprendiz()->make();

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isInstructor());
        $this->assertTrue($instructor->isInstructor());
        $this->assertFalse($instructor->isAprendiz());
        $this->assertTrue($aprendiz->isAprendiz());
        $this->assertFalse($aprendiz->isAdmin());
    }

    public function test_new_users_get_the_restrictive_default_role(): void
    {
        $user = User::create([
            'name' => 'Sin rol',
            'email' => 'sinrol@example.com',
            'password' => 'ClaveSegura123',
        ]);

        $this->assertSame('aprendiz', $user->fresh()->role);
    }

    public function test_public_registration_never_assigns_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'Nuevo Registro',
            'email' => 'nuevo@example.com',
            'password' => 'ClaveSegura123',
            'password_confirmation' => 'ClaveSegura123',
            'role' => 'admin',
        ]);

        $this->assertSame(
            'aprendiz',
            User::where('email', 'nuevo@example.com')->firstOrFail()->role
        );
    }

    private function assertAdminRoutesForbiddenFor(User $user): void
    {
        $target = User::factory()->create();

        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/users/create')->assertForbidden();
        $this->actingAs($user)->post('/admin/users', [])->assertForbidden();
        $this->actingAs($user)->get("/admin/users/{$target->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/admin/users/{$target->id}", [])->assertForbidden();
        $this->actingAs($user)->delete("/admin/users/{$target->id}")->assertForbidden();
    }
}
