<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Database\Seeders\InitialAdminSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Los seeders toman las credenciales del entorno
 * y no modifican cuentas existentes.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (['ADMIN_NAME', 'ADMIN_EMAIL', 'ADMIN_PASSWORD', 'SEED_TEST_PASSWORD'] as $key) {
            putenv($key);
            unset($_ENV[$key], $_SERVER[$key]);
        }

        parent::tearDown();
    }

    private function setEnv(string $key, string $value): void
    {
        putenv("{$key}={$value}");
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    public function test_initial_admin_seeder_creates_the_admin_from_env(): void
    {
        $this->setEnv('ADMIN_EMAIL', 'semilla.admin@example.com');
        $this->setEnv('ADMIN_PASSWORD', 'ClaveDePrueba123');
        $this->setEnv('ADMIN_NAME', 'Admin Semilla');

        $this->seed(InitialAdminSeeder::class);

        $admin = User::where('email', 'semilla.admin@example.com')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('Admin Semilla', $admin->name);
        $this->assertTrue(Hash::check('ClaveDePrueba123', $admin->password));
    }

    public function test_initial_admin_seeder_does_not_reset_an_existing_password(): void
    {
        $existing = User::factory()->admin()->create([
            'email' => 'semilla.admin@example.com',
            'password' => Hash::make('ClaveOriginal123'),
        ]);

        $this->setEnv('ADMIN_EMAIL', 'semilla.admin@example.com');
        $this->setEnv('ADMIN_PASSWORD', 'OtraClaveDistinta999');

        $this->seed(InitialAdminSeeder::class);

        $this->assertSame(1, User::where('email', 'semilla.admin@example.com')->count());
        $this->assertTrue(Hash::check('ClaveOriginal123', $existing->fresh()->password));
    }

    public function test_initial_admin_seeder_does_nothing_without_credentials(): void
    {
        $this->setEnv('ADMIN_EMAIL', '');
        $this->setEnv('ADMIN_PASSWORD', '');
        $this->setEnv('ADMIN_NAME', '');

        $this->seed(InitialAdminSeeder::class);

        $this->assertSame(0, User::count());
    }

    public function test_user_seeder_does_not_reset_existing_passwords(): void
    {
        $existing = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('ClaveOriginal123'),
        ]);

        $this->setEnv('SEED_TEST_PASSWORD', 'ClaveNuevaSemilla1');

        $this->seed(UserSeeder::class);

        $this->assertTrue(Hash::check('ClaveOriginal123', $existing->fresh()->password));
        $this->assertSame(1, User::where('email', 'admin@example.com')->count());
        $this->assertDatabaseHas('users', [
            'email' => 'instructor@example.com',
            'role' => 'instructor',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'aprendiz@example.com',
            'role' => 'aprendiz',
        ]);
    }

    public function test_user_seeder_does_nothing_without_password_in_env(): void
    {
        $this->setEnv('SEED_TEST_PASSWORD', '');

        $this->seed(UserSeeder::class);

        $this->assertSame(0, User::count());
    }
}