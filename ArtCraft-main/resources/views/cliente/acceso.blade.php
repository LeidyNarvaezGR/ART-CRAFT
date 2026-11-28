@extends('layouts.app')

@section('titulo', 'Acceso de clientes')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/acceso.css') }}?v={{ filemtime(public_path('css/acceso.css')) }}">
@endpush

@section('contenido')
<div class="container">
    <section class="login">
        <h2>Acceder como cliente</h2>

        @include('cliente.mensajes')

        <form action="{{ route('cliente.login') }}" method="POST" data-turbo="false">
            @csrf

            <label for="usuario">Correo electrónico</label>
            <input type="email" id="usuario" name="usuario" value="{{ old('usuario') }}"
                autocomplete="username" maxlength="255" required>

            <label for="password">Contraseña</label>
            <div class="password-field">
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn-ingresar">Ingresar</button>
            <p><a href="{{ route('cliente.clave.solicitud') }}">Olvidé mi contraseña</a></p>
        </form>

        <p><a href="{{ route('acceso', ['tipo' => 'artesano']) }}">Ingresar como artesano</a></p>
    </section>

    <section class="registro">
        <h2>Registro</h2>
        <p>Crea tu cuenta para acceder a tu perfil de cliente.</p>
        <a href="{{ route('cliente.registro') }}" class="btn-registrarse">Registrarse</a>
    </section>
</div>
@endsection
