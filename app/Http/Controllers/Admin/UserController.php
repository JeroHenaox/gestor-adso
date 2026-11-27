<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Roles permitidos en el sistema.
     */
    private const ROLES = ['admin', 'instructor', 'aprendiz'];

    /**
     * Listado con búsqueda por nombre o correo, filtro por rol y paginación.
     */
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(
                in_array($role, self::ROLES, true),
                fn ($query) => $query->where('role', $role)
            )
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'q' => $q,
            'role' => $role,
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Formulario de creación.
     */
    public function create(): View
    {
        return view('admin.users.create', [
            'user' => new User(),
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Guardar un usuario nuevo.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                'unique:users,email',
            ],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'password' => Hash::make($data['password']),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('ok', 'Usuario creado correctamente.');
    }

    /**
     * Formulario de edición.
     */
    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => self::ROLES,
        ]);
    }

    /**
     * Actualizar datos y rol.
     * La contraseña solo cambia si se escribe una nueva.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(self::ROLES)],
            'password' => ['nullable', 'string', Password::defaults()],
        ]);

        // El administrador activo no puede quitarse a sí mismo el rol de admin
        if ($request->user()->is($user) && $data['role'] !== 'admin') {
            return redirect()
                ->route('admin.users.edit', $user)
                ->withInput()
                ->withErrors([
                    'role' => 'No puedes quitarte a ti mismo el rol de administrador.',
                ]);
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()
            ->route('admin.users.index')
            ->with('ok', 'Usuario actualizado correctamente.');
    }

    /**
     * Eliminar un usuario.
     * El administrador activo no puede eliminarse a sí mismo.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()->is($user)) {
            return redirect()
                ->route('admin.users.index')
                ->with('error', 'No puedes eliminar tu propia cuenta de administrador.');
        }

        $user->delete();

        return redirect()
            ->route('admin.users.index')
            ->with('ok', 'Usuario eliminado correctamente.');
    }
}
