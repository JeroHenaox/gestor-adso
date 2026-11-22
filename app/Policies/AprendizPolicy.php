<?php

namespace App\Policies;

use App\Models\Aprendiz;
use App\Models\User;

class AprendizPolicy
{
    /**
     * El administrador tiene acceso completo.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isRole('admin')) {
            return true;
        }

        return null;
    }

    /**
     * Ver listado de aprendices.
     */
    public function viewAny(User $user): bool
    {
        return in_array(
            $user->role,
            ['admin', 'instructor', 'aprendiz'],
            true
        );
    }

    /**
     * Ver un aprendiz específico.
     */
    public function view(User $user, Aprendiz $aprendiz): bool
    {
        return in_array(
            $user->role,
            ['admin', 'instructor', 'aprendiz'],
            true
        );
    }

    /**
     * Crear aprendices.
     */
    public function create(User $user): bool
    {
        return $user->isRole('instructor');
    }

    /**
     * Editar aprendices.
     */
    public function update(User $user, Aprendiz $aprendiz): bool
    {
        return $user->isRole('instructor');
    }

    /**
     * Eliminar aprendices.
     */
    public function delete(User $user, Aprendiz $aprendiz): bool
    {
        return false;
    }
}
