@extends('layouts.app')

@section('titulo', 'Registro de clientes')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/registro.css') }}?v={{ filemtime(public_path('css/registro.css')) }}">
@endpush

@section('contenido')
<h1>Crear cuenta de cliente</h1>

@include('cliente.mensajes')

<form class="formulario" action="{{ route('cliente.registrar') }}" method="POST" data-turbo="false">
    @csrf

    <label for="nombre">Nombre completo</label>
    <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" autocomplete="name" maxlength="120" required>

    <label for="email">Correo electrónico</label>
    <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required>

    <label for="password">Contraseña</label>
    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>

    <label for="password_confirmation">Confirmar contraseña</label>
    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>

    <button type="submit">Registrarse</button>

    <p><a href="{{ route('cliente.acceso') }}">Iniciar sesión</a> · <a href="{{ route('registro', ['tipo' => 'artesano']) }}">Registrarse como artesano</a></p>
</form>
@endsection
