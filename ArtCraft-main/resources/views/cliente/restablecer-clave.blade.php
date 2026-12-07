@extends('layouts.app')

@section('titulo', 'Restablecer contraseña')

@push('estilos')
<meta name="turbo-cache-control" content="no-cache">

<link rel="stylesheet"
      href="{{ asset('css/recuperacion.css') }}?v={{ filemtime(public_path('css/recuperacion.css')) }}">
@endpush

@section('contenido')

<main class="recuperacion-pagina">

    <section class="recuperacion-tarjeta">

        <div class="recuperacion-icono">
            <i class="fa-solid fa-key"></i>
        </div>

        <h1>Nueva contraseña</h1>

        <p class="recuperacion-rol">
            Cuenta de {{ $prefijo === 'admin' ? 'administrador' : $prefijo }}
        </p>

        <p class="recuperacion-descripcion">
            Crea una nueva contraseña segura
            para recuperar el acceso a tu cuenta.
        </p>

        @include('cliente.mensajes')

        <form class="recuperacion-form"
              action="{{ route($prefijo.'.clave.guardar', ['token' => $token]) }}"
              method="POST"
              data-turbo="false">

            @csrf

            <label for="correo-restablecer">
                Correo electrónico
            </label>

            <input
                id="correo-restablecer"
                type="email"
                name="email"
                value="{{ old('email', $email) }}"
                autocomplete="username"
                maxlength="255"
                required
            >

            <label for="clave-nueva">
                Nueva contraseña
            </label>

            <input
                id="clave-nueva"
                type="password"
                name="password"
                placeholder="Mínimo 8 caracteres"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
            >

            <label for="clave-confirmacion">
                Confirmar contraseña
            </label>

            <input
                id="clave-confirmacion"
                type="password"
                name="password_confirmation"
                placeholder="Repite tu contraseña"
                autocomplete="new-password"
                minlength="8"
                maxlength="72"
                required
            >

            <button type="submit">
                <i class="fa-solid fa-shield-halved"></i>
                Guardar nueva contraseña
            </button>

        </form>

        <div class="recuperacion-volver">
            <a href="{{ route($prefijo.'.clave.solicitud') }}">
                <i class="fa-solid fa-arrow-left"></i>
                Solicitar otro enlace
            </a>
        </div>

    </section>

</main>

@endsection