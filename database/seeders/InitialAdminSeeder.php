<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Crea el administrador inicial usando credenciales del archivo .env
 * (ADMIN_EMAIL, ADMIN_PASSWORD y, opcionalmente, ADMIN_NAME).
 *
 * - No trae contraseñas escritas en el código.
 * - Si el usuario ya existe, no lo modifica (no restablece su contraseña).
 */
class InitialAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');
        $name = env('ADMIN_NAME') ?: 'Administrador';

        if (empty($email) || empty($password)) {
            $this->command?->warn(
                'No se creó el administrador: define ADMIN_EMAIL y ADMIN_PASSWORD en el archivo .env.'
            );

            return;
        }

        if (User::where('email', $email)->exists()) {
            $this->command?->info(
                'El usuario administrador ya existe. No se modificó.'
            );

            return;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'role' => 'admin',
            'password' => Hash::make($password),
        ]);

        $this->command?->info('Administrador inicial creado correctamente.');
    }
}
