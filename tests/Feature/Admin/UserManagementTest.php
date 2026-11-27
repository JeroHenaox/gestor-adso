<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * CRUD administrativo de usuarios, validaciones, búsqueda, filtro y protecciones.
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create([
            'name' => 'Admin Prueba',
            'email' => 'admin.prueba@example.com',
        ]);
    }

    // ---------- Crear ----------

    public function test_admin_can_create_a_user(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Usuario Nuevo',
            'email' => 'nuevo.usuario@example.com',
            'role' => 'instructor',
            'password' => 'ClaveSegura123',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('ok');

        $created = User::where('email', 'nuevo.usuario@example.com')->firstOrFail();

        $this->assertSame('instructor', $created->role);
        $this->assertNotSame('ClaveSegura123', $created->password);
        $this->assertTrue(Hash::check('ClaveSegura123', $created->password));
    }

    public function test_create_rejects_invalid_role(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Rol Invalido',
            'email' => 'invalido@example.com',
            'role' => 'superadmin',
            'password' => 'ClaveSegura123',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'invalido@example.com']);
    }

    public function test_create_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'repetido@example.com']);

        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Otro',
            'email' => 'repetido@example.com',
            'role' => 'aprendiz',
            'password' => 'ClaveSegura123',
        ])->assertSessionHasErrors('email');

        $this->assertSame(1, User::where('email', 'repetido@example.com')->count());
    }

    public function test_create_rejects_short_or_missing_password(): void
    {
        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Clave Corta',
            'email' => 'corta@example.com',
            'role' => 'aprendiz',
            'password' => 'Ab1',
        ])->assertSessionHasErrors('password');

        $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Sin Clave',
            'email' => 'sinclave@example.com',
            'role' => 'aprendiz',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'corta@example.com']);
        $this->assertDatabaseMissing('users', ['email' => 'sinclave@example.com']);
    }

    // ---------- Editar y asignar roles ----------

    public function test_admin_can_edit_a_user_and_change_the_role(): void
    {
        $user = User::factory()->aprendiz()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => 'Nombre Editado',
            'email' => 'editado@example.com',
            'role' => 'instructor',
        ])->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('ok');

        $user->refresh();

        $this->assertSame('Nombre Editado', $user->name);
        $this->assertSame('editado@example.com', $user->email);
        $this->assertSame('instructor', $user->role);
    }

    public function test_admin_can_promote_and_demote_other_users(): void
    {
        $user = User::factory()->aprendiz()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'admin',
        ]);
        $this->assertSame('admin', $user->fresh()->role);

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'aprendiz',
        ]);
        $this->assertSame('aprendiz', $user->fresh()->role);
    }

    public function test_update_without_password_keeps_the_current_password(): void
    {
        $user = User::factory()->create();
        $hashBefore = $user->password;

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => 'Sin Cambio De Clave',
            'email' => $user->email,
            'role' => $user->role,
            'password' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame($hashBefore, $user->fresh()->password);
    }

    public function test_update_with_password_stores_a_new_hash(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'password' => 'NuevaClave12345',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('NuevaClave12345', $user->fresh()->password));
    }

    public function test_update_can_keep_its_own_email_but_not_take_another_one(): void
    {
        $user = User::factory()->create(['email' => 'propio@example.com']);
        $other = User::factory()->create(['email' => 'ajeno@example.com']);

        // Conserva su propio correo: no debe marcar "correo ya registrado"
        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => 'Mismo Correo',
            'email' => 'propio@example.com',
            'role' => $user->role,
        ])->assertSessionHasNoErrors();

        // Intenta usar el correo de otro usuario
        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => 'Correo Ajeno',
            'email' => $other->email,
            'role' => $user->role,
        ])->assertSessionHasErrors('email');

        $this->assertSame('propio@example.com', $user->fresh()->email);
    }

    public function test_update_rejects_invalid_role(): void
    {
        $user = User::factory()->aprendiz()->create();

        $this->actingAs($this->admin)->put("/admin/users/{$user->id}", [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'dios',
        ])->assertSessionHasErrors('role');

        $this->assertSame('aprendiz', $user->fresh()->role);
    }

    // ---------- Eliminar y protecciones ----------

    public function test_admin_can_delete_another_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->delete("/admin/users/{$user->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('ok');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $this->actingAs($this->admin)->delete("/admin/users/{$this->admin->id}")
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', 'No puedes eliminar tu propia cuenta de administrador.');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_cannot_remove_their_own_admin_role(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'instructor',
        ])->assertSessionHasErrors('role');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_admin_can_edit_their_own_name_keeping_the_admin_role(): void
    {
        $this->actingAs($this->admin)->put("/admin/users/{$this->admin->id}", [
            'name' => 'Admin Renombrado',
            'email' => $this->admin->email,
            'role' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Admin Renombrado', $this->admin->fresh()->name);
        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_admin_cannot_delete_their_account_from_the_breeze_profile(): void
    {
        $this->actingAs($this->admin)->delete('/profile', [
            'password' => 'password',
        ])->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrorsIn('userDeletion', 'password');

        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
        $this->assertAuthenticatedAs($this->admin);
    }

    // ---------- Listado, búsqueda, filtro y paginación ----------

    public function test_search_by_name(): void
    {
        User::factory()->create(['name' => 'Camila Zapata', 'email' => 'camila@example.com']);
        User::factory()->create(['name' => 'Otro Usuario', 'email' => 'otro@example.com']);

        $this->actingAs($this->admin)->get('/admin/users?q=Zapata')
            ->assertOk()
            ->assertSee('Camila Zapata')
            ->assertDontSee('Otro Usuario');
    }

    public function test_search_by_email(): void
    {
        User::factory()->create(['name' => 'Persona Uno', 'email' => 'buscame@example.com']);
        User::factory()->create(['name' => 'Persona Dos', 'email' => 'otro@example.com']);

        $this->actingAs($this->admin)->get('/admin/users?q=buscame@')
            ->assertOk()
            ->assertSee('Persona Uno')
            ->assertDontSee('Persona Dos');
    }

    public function test_filter_by_role(): void
    {
        User::factory()->instructor()->create(['name' => 'Ines Instructora']);
        User::factory()->aprendiz()->create(['name' => 'Andres Aprendiz']);

        $this->actingAs($this->admin)->get('/admin/users?role=instructor')
            ->assertOk()
            ->assertSee('Ines Instructora')
            ->assertDontSee('Andres Aprendiz');
    }

    public function test_search_and_role_filter_work_together(): void
    {
        User::factory()->instructor()->create(['name' => 'Laura Instructora']);
        User::factory()->aprendiz()->create(['name' => 'Laura Aprendiz']);
        User::factory()->instructor()->create(['name' => 'Pedro Instructor']);

        $this->actingAs($this->admin)->get('/admin/users?q=Laura&role=instructor')
            ->assertOk()
            ->assertSee('Laura Instructora')
            ->assertDontSee('Laura Aprendiz')
            ->assertDontSee('Pedro Instructor');
    }

    public function test_unknown_role_filter_is_ignored(): void
    {
        User::factory()->instructor()->create(['name' => 'Ines Instructora']);
        User::factory()->aprendiz()->create(['name' => 'Andres Aprendiz']);

        $this->actingAs($this->admin)->get('/admin/users?role=hacker')
            ->assertOk()
            ->assertSee('Ines Instructora')
            ->assertSee('Andres Aprendiz');
    }

    public function test_pagination_keeps_search_and_filter(): void
    {
        for ($i = 1; $i <= 12; $i++) {
            User::factory()->instructor()->create([
                'name' => sprintf('Instructor Paginado %02d', $i),
            ]);
        }

        $page1 = $this->actingAs($this->admin)
            ->get('/admin/users?q=Paginado&role=instructor')
            ->assertOk()
            ->assertSee('Instructor Paginado 01')
            ->assertDontSee('Instructor Paginado 11');

        preg_match_all('/href="([^"]*page=2[^"]*)"/', $page1->getContent(), $m);
        $this->assertNotEmpty($m[1], 'No apareció el enlace a la página 2.');

        $link = html_entity_decode($m[1][0]);
        $this->assertStringContainsString('q=Paginado', $link);
        $this->assertStringContainsString('role=instructor', $link);

        $this->actingAs($this->admin)
            ->get('/admin/users?q=Paginado&role=instructor&page=2')
            ->assertOk()
            ->assertSee('Instructor Paginado 11')
            ->assertSee('Instructor Paginado 12')
            ->assertDontSee('Instructor Paginado 01');
    }

    public function test_list_never_shows_password_hashes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($this->admin)->get('/admin/users')
            ->assertOk()
            ->assertDontSee($user->password, false);
    }
}
