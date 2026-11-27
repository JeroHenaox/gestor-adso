<?php

namespace Tests\Feature;

use App\Models\Aprendiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Comprueba que la matriz de permisos de la Semana 6 sigue funcionando
 * después de agregar el módulo de usuarios.
 */
class AprendizPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $extra = []): array
    {
        return array_merge([
            'nombre' => 'Ana Prueba',
            'documento' => '1234567890',
            'correo' => 'ana.prueba@example.com',
            'ficha_id' => 3412768,
        ], $extra);
    }

    public function test_every_role_can_list_aprendices(): void
    {
        foreach (['admin', 'instructor', 'aprendiz'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/aprendices')->assertOk();
        }
    }

    public function test_admin_can_create_edit_and_delete_aprendices(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/aprendices', $this->datos())
            ->assertRedirect(route('aprendices.index'));
        $aprendiz = Aprendiz::where('documento', '1234567890')->firstOrFail();

        $this->actingAs($admin)->put("/aprendices/{$aprendiz->id}", $this->datos(['nombre' => 'Ana Editada']))
            ->assertRedirect(route('aprendices.index'));
        $this->assertSame('Ana Editada', $aprendiz->fresh()->nombre);

        $this->actingAs($admin)->delete("/aprendices/{$aprendiz->id}")
            ->assertRedirect(route('aprendices.index'));
        $this->assertDatabaseMissing('aprendices', ['id' => $aprendiz->id]);
    }

    public function test_instructor_can_create_and_edit_but_not_delete(): void
    {
        $instructor = User::factory()->instructor()->create();

        $this->actingAs($instructor)->post('/aprendices', $this->datos())
            ->assertRedirect(route('aprendices.index'));
        $aprendiz = Aprendiz::where('documento', '1234567890')->firstOrFail();

        $this->actingAs($instructor)->get("/aprendices/{$aprendiz->id}/edit")->assertOk();
        $this->actingAs($instructor)->put("/aprendices/{$aprendiz->id}", $this->datos(['nombre' => 'Ana Editada']))
            ->assertRedirect(route('aprendices.index'));

        $this->actingAs($instructor)->delete("/aprendices/{$aprendiz->id}")->assertForbidden();
        $this->assertDatabaseHas('aprendices', ['id' => $aprendiz->id]);
    }

    public function test_aprendiz_can_only_read(): void
    {
        $user = User::factory()->aprendiz()->create();
        $aprendiz = Aprendiz::factory()->create();

        $this->actingAs($user)->get('/aprendices/create')->assertForbidden();
        $this->actingAs($user)->post('/aprendices', $this->datos())->assertForbidden();
        $this->actingAs($user)->get("/aprendices/{$aprendiz->id}/edit")->assertForbidden();
        $this->actingAs($user)->put("/aprendices/{$aprendiz->id}", $this->datos())->assertForbidden();
        $this->actingAs($user)->delete("/aprendices/{$aprendiz->id}")->assertForbidden();

        $this->assertDatabaseHas('aprendices', ['id' => $aprendiz->id]);
        $this->assertDatabaseMissing('aprendices', ['documento' => '1234567890']);
    }

    public function test_aprendices_search_still_works(): void
    {
        Aprendiz::factory()->create(['nombre' => 'Zoila Buscada', 'documento' => '111111']);
        Aprendiz::factory()->create(['nombre' => 'Mario Oculto', 'documento' => '222222']);

        $this->actingAs(User::factory()->aprendiz()->create())
            ->get('/aprendices?buscar=Zoila')
            ->assertOk()
            ->assertSee('Zoila Buscada')
            ->assertDontSee('Mario Oculto');
    }
}
