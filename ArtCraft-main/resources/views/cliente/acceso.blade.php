@extends('layouts.app')

@section('titulo', 'Acceder como cliente')

@push('estilos')
<link rel="stylesheet" href="{{ asset('css/acceso-cliente.css') }}?v={{ filemtime(public_path('css/acceso-cliente.css')) }}">
@endpush

@section('contenido')

<main class="acceso-cliente-pagina">
    <section class="acceso-cliente-card">
        <div class="acceso-cliente-grid">

            {{-- PANEL IZQUIERDO --}}
            <div class="acceso-panel">
                <h1 class="acceso-titulo">Acceder como cliente</h1>
                <p class="acceso-texto">
                    Inicia sesión para comprar tus artesanías favoritas,
                    revisar tus pedidos y gestionar tu perfil.
                </p>

                @if (session('mensaje'))
                    <div class="acceso-alerta">
                        <i class="fa-solid fa-circle-check"></i>
                        <span>{{ session('mensaje') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="acceso-alerta" style="background:#fff1ef;color:#8a2f2f;">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form class="acceso-form" method="POST" action="{{ route('cliente.login') }}" data-turbo="false">
                    @csrf

                    <label for="usuario">Correo electrónico</label>

<input
    type="email"
    id="usuario"
    name="usuario"
    value="{{ old('usuario') }}"
    placeholder="Ingresa tu correo electrónico"
    autocomplete="username"
    maxlength="255"
    required
>

                    <label for="password">Contraseña</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Ingresa tu contraseña"
                        required
                    >

                    <button type="submit" class="acceso-boton">
                        Ingresar
                    </button>

                    <div class="acceso-enlaces">
                        <a href="{{ route('cliente.clave.solicitud') }}">
                            ¿Olvidaste tu contraseña?
                        </a>

                        <a href="{{ route('acceso', ['tipo' => 'artesano']) }}">
                            Ingresar como artesano
                        </a>
                    </div>
                </form>
            </div>

            {{-- PANEL DERECHO --}}
            <div class="acceso-panel">
                <h2 class="acceso-titulo">Registro</h2>
                <p class="acceso-texto">
                    Crea tu cuenta para guardar tus productos favoritos,
                    realizar compras y acceder a tu perfil de cliente.
                </p>

                <a href="{{ route('registro') }}" class="acceso-registro-boton">
                    Registrarse
                </a>
            </div>

        </div>
    </section>
</main>

@endsection