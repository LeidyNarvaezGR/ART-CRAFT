@extends('layouts.app')

@section('titulo', 'Mi perfil')

@push('estilos')
<meta name="turbo-cache-control" content="no-cache">
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/mi-perfil.css') }}?v={{ filemtime(public_path('css/mi-perfil.css')) }}">
@endpush

@section('contenido')
<main class="perfil-contenido perfil-cuenta">
    @include('cliente.mensajes')

    <header class="perfil-card perfil-cuenta__cabecera">
        <div class="perfil-cuenta__avatar">
            <div class="perfil-hero__avatar">
                @if ($tieneFoto)
                    <img src="{{ route('mi-perfil.foto') }}" alt="Foto de perfil" width="88" height="88">
                @else
                    <span aria-hidden="true">{{ $inicial }}</span>
                @endif
            </div>

            <details class="perfil-cuenta__foto" @if ($errors->has('foto')) open @endif>
                <summary aria-label="{{ $tieneFoto ? 'Cambiar foto' : 'Subir foto' }}"
                    title="{{ $tieneFoto ? 'Cambiar foto' : 'Subir foto' }}">
                    <i class="fa-solid fa-pencil" aria-hidden="true"></i>
                </summary>
                <form class="perfil-formulario" action="{{ route('mi-perfil.foto.actualizar') }}" method="POST" enctype="multipart/form-data" data-turbo="false">
                    @csrf
                    <label for="perfil-foto">Elige una imagen</label>
                    <input id="perfil-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" aria-describedby="perfil-foto-ayuda" required>
                    <small id="perfil-foto-ayuda">JPG, PNG o WebP. Hasta 2 MB.</small>
                    <button type="submit" class="perfil-btn">Guardar foto</button>
                </form>
            </details>
        </div>

        <div class="perfil-cuenta__identidad">
            <h1>{{ $usuario->name }}</h1>
            <p>{{ $usuario->email }}</p>
        </div>
    </header>

    <div class="perfil-cuenta__columnas">
        <div class="perfil-cuenta__secciones">
            <section class="perfil-card">
                <h2><i class="fa-solid fa-id-card" aria-hidden="true"></i> Datos personales</h2>
                <form class="perfil-formulario" action="{{ route('mi-perfil.actualizar') }}" method="POST" data-turbo="false">
                    @csrf
                    @method('PATCH')

                    <label for="perfil-nombre">Nombre completo</label>
                    <input id="perfil-nombre" name="nombre" value="{{ old('nombre', $usuario->name) }}" maxlength="120" autocomplete="name" required>

                    <label for="perfil-correo">Correo electrónico</label>
                    <input id="perfil-correo" type="email" name="email" value="{{ old('email', $usuario->email) }}" maxlength="255" autocomplete="email" required>

                    <label for="perfil-clave-correo">Contraseña actual para cambiar el correo</label>
                    <input id="perfil-clave-correo" type="password" name="current_password" autocomplete="current-password">

                    <button type="submit" class="perfil-btn">Guardar mis datos</button>
                </form>
            </section>

            <section class="perfil-card">
                <h2><i class="fa-solid fa-lock" aria-hidden="true"></i> Seguridad</h2>
                <details class="perfil-seguridad" @if ($errors->clave->any()) open @endif>
                    <summary class="perfil-btn perfil-btn--claro">
                        Cambiar contraseña <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </summary>
                    <form class="perfil-formulario" action="{{ route('mi-perfil.clave') }}" method="POST" data-turbo="false">
                        @csrf
                        @method('PUT')

                        @if ($errors->clave->any())
                            <ul class="errores" role="alert">
                                @foreach ($errors->clave->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <label for="perfil-clave-actual">Contraseña actual</label>
                        <input id="perfil-clave-actual" type="password" name="current_password" autocomplete="current-password" required>

                        <label for="perfil-clave-nueva">Nueva contraseña</label>
                        <input id="perfil-clave-nueva" type="password" name="password" autocomplete="new-password" minlength="8" required>

                        <label for="perfil-clave-confirmacion">Confirmar nueva contraseña</label>
                        <input id="perfil-clave-confirmacion" type="password" name="password_confirmation" autocomplete="new-password" required>

                        <button type="submit" class="perfil-btn">Guardar contraseña</button>
                    </form>
                </details>
            </section>
        </div>

        <aside class="perfil-card perfil-cuenta__accesos">
            <h2>Mi actividad</h2>
            <nav class="perfil-enlaces" aria-label="Actividad de mi cuenta">
                <a href="{{ route('mis.ordenes') }}">
                    <i class="fa-solid fa-box-open" aria-hidden="true"></i> Mis pedidos
                </a>
                <a href="{{ route('carrito') }}">
                    <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i> Mi carrito
                    <span class="perfil-cuenta__contador">{{ $unidades }}</span>
                </a>
                <a href="{{ route('notificaciones') }}">
                    <i class="fa-solid fa-bell" aria-hidden="true"></i> Notificaciones
                    @if ($pendientes)
                        <span class="perfil-cuenta__contador">{{ $pendientes }}</span>
                    @endif
                </a>
            </nav>
            <form action="{{ route('cliente.salir') }}" method="POST" class="perfil-salir" data-turbo="false">
                @csrf
                <button type="submit">
                    <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión
                </button>
            </form>
        </aside>
    </div>
</main>
@endsection
