@extends('layouts.app')

@section('title', 'Crear usuario | Gestor ADSO')

@section('content')
    <div class="page-heading">
        <h1>Crear usuario</h1>
        <p>Registra una cuenta nueva y asígnale un rol.</p>
    </div>

    <div class="card">
        <h2>Datos de la cuenta</h2>

        @include('admin.users._form')
    </div>
@endsection
