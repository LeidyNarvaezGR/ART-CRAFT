@extends('layouts.app')

@section('titulo', 'Recuperar contraseña')

@push('estilos')
<link rel="stylesheet"
      href="{{ asset('css/recuperacion.css') }}?v={{ filemtime(public_path('css/recuperacion.css')) }}">
@endpush

@section('contenido')

<main class="recuperacion-pagina">

    <section class="recuperacion-tarjeta">

        <div class="recuperacion-icono">
            <i class="fa-solid fa-lock"></i>
        </div>

        <h1>Recuperar contraseña</h1>

        <p class="recuperacion-rol">
            Cuenta de {{ $prefijo === 'admin' ? 'administrador' : $prefijo }}
        </p>

        <p class="recuperacion-descripcion">
            Ingresa tu correo electrónico y te enviaremos
            un enlace para restablecer tu contraseña.
        </p>

        @include('cliente.mensajes')

        <form class="recuperacion-form"
              action="{{ route($prefijo.'.clave.enviar') }}"
              method="POST"
              data-turbo="false">

            @csrf

            <label for="correo-recuperacion">
                Correo electrónico
            </label>

            <input
                id="correo-recuperacion"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="Ingresa tu correo electrónico"
                autocomplete="email"
                maxlength="255"
                required
            >

            <button type="submit">
                <i class="fa-solid fa-paper-plane"></i>
                Enviar enlace de recuperación
            </button>

        </form>

        <div class="recuperacion-volver">
            <a href="{{ $acceso }}">
                <i class="fa-solid fa-arrow-left"></i>
                Volver a iniciar sesión
            </a>
        </div>

    </section>

</main>

@endsection