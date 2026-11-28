@extends('layouts.app')

@section('titulo', 'Recuperar contraseña')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/registro.css') }}?v={{ filemtime(public_path('css/registro.css')) }}">
@endpush

@section('contenido')
<h1>Recuperar contraseña</h1>

@include('cliente.mensajes')

<form class="formulario" action="{{ route('cliente.clave.enviar') }}" method="POST" data-turbo="false">
    @csrf
    <p>Ingresa el correo de tu cuenta para solicitar un enlace de recuperación.</p>
    <label for="correo-recuperacion">Correo electrónico</label>
    <input id="correo-recuperacion" type="email" name="email" value="{{ is_string(old('email')) ? old('email') : '' }}"
        autocomplete="email" maxlength="255" required>
    <button type="submit">Solicitar enlace</button>
    <p><a href="{{ route('cliente.acceso') }}">Volver a iniciar sesión</a></p>
</form>
@endsection
