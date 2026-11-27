@php
    $editando = $user->exists;
    $esPropio = $editando && auth()->id() === $user->id;
@endphp

<form
    action="{{ $editando ? route('admin.users.update', $user) : route('admin.users.store') }}"
    method="POST"
>
    @csrf

    @if ($editando)
        @method('PUT')
    @endif

    <div class="field">
        <label for="name">Nombre completo</label>
        <input
            id="name"
            type="text"
            name="name"
            value="{{ old('name', $user->name) }}"
            maxlength="255"
            required
        >
    </div>

    <div class="field">
        <label for="email">Correo electrónico</label>
        <input
            id="email"
            type="email"
            name="email"
            value="{{ old('email', $user->email) }}"
            maxlength="255"
            required
        >
    </div>

    <div class="field">
        <label for="role">Rol</label>

        @if ($esPropio)
            {{-- Cuenta propia: el rol no se puede cambiar (también se valida en el backend) --}}
            <select id="role" disabled>
                <option>{{ ucfirst($user->role) }}</option>
            </select>
            <input type="hidden" name="role" value="{{ $user->role }}">
            <p class="help-text">
                No puedes cambiar tu propio rol de administrador.
            </p>
        @else
            <select id="role" name="role" required>
                @foreach ($roles as $r)
                    <option
                        value="{{ $r }}"
                        @selected(old('role', $user->role ?? 'aprendiz') === $r)
                    >
                        {{ ucfirst($r) }}
                    </option>
                @endforeach
            </select>
        @endif
    </div>

    <div class="field">
        <label for="password">
            {{ $editando ? 'Nueva contraseña (opcional)' : 'Contraseña' }}
        </label>
        <input
            id="password"
            type="password"
            name="password"
            autocomplete="new-password"
            {{ $editando ? '' : 'required' }}
        >
        <p class="help-text">
            @if ($editando)
                Déjala vacía si no quieres cambiar la contraseña actual.
            @else
                Mínimo 8 caracteres.
            @endif
        </p>
    </div>

    <div class="actions">
        <button class="button" type="submit">
            {{ $editando ? 'Actualizar usuario' : 'Crear usuario' }}
        </button>

        <a class="button button-secondary" href="{{ route('admin.users.index') }}">
            Cancelar
        </a>
    </div>
</form>
