<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Usuarios de prueba de la Semana 6 (admin, instructor y aprendiz).
 *
 * Cambios de la Semana 7:
 * - Usa firstOrCreate: si el usuario ya existe NO se toca (no se restablece su contraseña).
 * - La contraseña ya no está escrita en el código: se toma de SEED_TEST_PASSWORD en el .env.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('SEED_TEST_PASSWORD');

        if (empty($password)) {
            $this->command?->warn(
                'No se crearon los usuarios de prueba: define SEED_TEST_PASSWORD en el archivo .env.'
            );

            return;
        }

        $usuarios = [
            ['email' => 'admin@example.com', 'name' => 'Administrador', 'role' => 'admin'],
            ['email' => 'instructor@example.com', 'name' => 'Instructor', 'role' => 'instructor'],
            ['email' => 'aprendiz@example.com', 'name' => 'Aprendiz', 'role' => 'aprendiz'],
        ];

        foreach ($usuarios as $usuario) {
            User::firstOrCreate(
                ['email' => $usuario['email']],
                [
                    'name' => $usuario['name'],
                    'role' => $usuario['role'],
                    'password' => Hash::make($password),
                ]
            );
        }
    }
}
