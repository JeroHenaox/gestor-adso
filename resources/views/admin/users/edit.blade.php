@extends('layouts.app')

@section('title', 'Editar usuario | Gestor ADSO')

@section('content')
    <div class="page-heading">
        <h1>Editar usuario</h1>
        <p>Actualiza los datos o el rol de la cuenta.</p>
    </div>

    <div class="card">
        <h2>{{ $user->name }}</h2>

        @include('admin.users._form')
    </div>
@endsection
