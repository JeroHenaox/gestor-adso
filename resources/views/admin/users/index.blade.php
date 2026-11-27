@extends('layouts.app')

@section('title', 'Usuarios | Gestor ADSO')

@section('content')
    <div class="page-heading">
        <h1>Administración de usuarios</h1>
        <p>Crea cuentas, asigna roles y controla quién accede al sistema.</p>
    </div>

    <div class="card">
        <div class="list-header">
            <div>
                <h2>Listado de usuarios</h2>
                <p class="list-description">
                    Solo el administrador puede ver y gestionar esta sección.
                </p>
            </div>

            <a class="button" href="{{ route('admin.users.create') }}">
                + Crear usuario
            </a>
        </div>

        {{-- Búsqueda por nombre o correo y filtro por rol (se usan juntos) --}}
        <form action="{{ route('admin.users.index') }}" method="GET" class="search-form">
            <input
                type="search"
                name="q"
                value="{{ $q }}"
                placeholder="Buscar por nombre o correo..."
                aria-label="Buscar usuarios"
            >

            <select name="role" aria-label="Filtrar por rol">
                <option value="">Todos los roles</option>
                @foreach ($roles as $r)
                    <option value="{{ $r }}" @selected($role === $r)>
                        {{ ucfirst($r) }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="button">Aplicar</button>

            @if ($q !== '' || $role !== '')
                <a class="button button-secondary" href="{{ route('admin.users.index') }}">
                    Limpiar
                </a>
            @endif
        </form>

        @if ($q !== '' || $role !== '')
            <p class="search-results">
                {{ $users->total() }} usuario(s) encontrado(s) con los filtros aplicados.
            </p>
        @endif

        @if ($users->count() > 0)
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo electrónico</th>
                            <th>Rol</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($users as $u)
                            <tr>
                                <td>
                                    {{ $u->name }}
                                    @if (auth()->id() === $u->id)
                                        <strong>(tú)</strong>
                                    @endif
                                </td>
                                <td>{{ $u->email }}</td>
                                <td>
                                    <span class="role-badge">{{ ucfirst($u->role) }}</span>
                                </td>
                                <td>
                                    <a
                                        class="button button-secondary"
                                        href="{{ route('admin.users.edit', $u) }}"
                                    >
                                        Editar
                                    </a>

                                    {{-- El botón no aparece en la cuenta propia.
                                         El bloqueo real está en el controlador. --}}
                                    @if (auth()->id() !== $u->id)
                                        <form
                                            action="{{ route('admin.users.destroy', $u) }}"
                                            method="POST"
                                            style="display: inline;"
                                            onsubmit="return confirm('¿Estás seguro de eliminar este usuario?');"
                                        >
                                            @csrf
                                            @method('DELETE')

                                            <button class="button button-danger" type="submit">
                                                Eliminar
                                            </button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pagination-container">
                {{ $users->links() }}
            </div>
        @else
            <div class="empty-state">
                <h3>No se encontraron usuarios</h3>
                <p>Prueba con otro nombre, correo o rol.</p>

                <a class="button button-secondary" href="{{ route('admin.users.index') }}">
                    Ver todos los usuarios
                </a>
            </div>
        @endif
    </div>
@endsection
