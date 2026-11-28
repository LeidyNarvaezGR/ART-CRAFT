@extends('layouts.app')

@section('titulo', 'Crear una contraseña nueva')

@push('estilos')
<meta name="turbo-cache-control" content="no-cache">
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/registro.css') }}?v={{ filemtime(public_path('css/registro.css')) }}">
@endpush

@section('contenido')
<h1>Crear una contraseña nueva</h1>

@include('cliente.mensajes')

@php($correo = old('email', $email))
<form class="formulario" action="{{ route('cliente.clave.guardar', ['token' => $token]) }}" method="POST" data-turbo="false">
    @csrf
    <label for="correo-restablecer">Correo electrónico</label>
    <input id="correo-restablecer" type="email" name="email" value="{{ is_string($correo) ? $correo : '' }}"
        autocomplete="username" maxlength="255" required>

    <label for="clave-nueva">Nueva contraseña</label>
    <input id="clave-nueva" type="password" name="password" autocomplete="new-password" minlength="8" required>

    <label for="clave-confirmacion">Confirmar nueva contraseña</label>
    <input id="clave-confirmacion" type="password" name="password_confirmation" autocomplete="new-password" required>

    <button type="submit">Guardar contraseña</button>
    <p><a href="{{ route('cliente.clave.solicitud') }}">Solicitar otro enlace</a></p>
</form>
@endsection
