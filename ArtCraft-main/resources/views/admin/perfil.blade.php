
@extends('layouts.app')

@section('titulo', 'Mi Perfil - Administrador')

@push('estilos')

<link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">

<style>

    .admin-perfil-formulario .admin-password-campo {
        position: relative !important;
        display: block !important;
        width: 100%;
        margin-bottom: 20px;
    }

    .admin-perfil-formulario .admin-password-campo input {
        display: block;
        width: 100% !important;
        height: 56px;
        padding-right: 55px !important;
        margin: 0 !important;
        box-sizing: border-box !important;
    }

    .admin-perfil-formulario .admin-password-campo .admin-password-ojo {
        position: absolute !important;
        top: 50% !important;
        right: 12px !important;
        left: auto !important;
        bottom: auto !important;
        transform: translateY(-50%) !important;

        width: 36px !important;
        height: 36px !important;
        min-height: 0 !important;

        display: flex !important;
        align-items: center;
        justify-content: center;

        background: transparent !important;
        border: none !important;
        box-shadow: none !important;

        color: #80592b !important;
        font-size: 18px !important;

        padding: 0 !important;
        margin: 0 !important;

        cursor: pointer;
        border-radius: 50%;
        z-index: 10;
    }

    .admin-password-ojo i {
        font-size: 18px;
        pointer-events: none;
    }

    .admin-perfil-formulario .admin-password-ojo:hover {
        background: #eadbc4 !important;
        color: #43291c !important;
    }

    .admin-perfil-formulario .admin-password-ojo:focus-visible {
        outline: 2px solid #a67936;
    }

    @media (min-width: 1051px) {

        .admin-perfil-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 25px;
        }

    }

    @media (max-width: 1050px) {

        .admin-perfil-grid {
            grid-template-columns: 1fr;
        }

    }

</style>

@endpush

@section('contenido')

<main class="admin-dashboard">

    {{-- MENÚ LATERAL --}}
    @include('admin.sidebar')

    {{-- CONTENIDO PRINCIPAL --}}
    <section class="admin-contenido">

        <div class="admin-bienvenida">

            <span class="admin-etiqueta">
                <i class="fa-solid fa-user-shield"></i>
                MI CUENTA ADMINISTRATIVA
            </span>

            <h1>Mi perfil</h1>

            <p>
                Administra tu información personal
                y la seguridad de tu cuenta.
            </p>

        </div>

        {{-- MENSAJES DE CONFIRMACIÓN --}}
        @if(session('mensaje'))

            <div class="admin-alerta">
                <i class="fa-solid fa-circle-check"></i>
                {{ session('mensaje') }}
            </div>

        @endif

        {{-- MENSAJES DE ERROR --}}
        @if($errors->any())

            <div class="admin-perfil-error">

                @foreach($errors->all() as $error)

                    <p>
                        <i class="fa-solid fa-circle-exclamation"></i>
                        {{ $error }}
                    </p>

                @endforeach

            </div>

        @endif

        {{-- INFORMACIÓN DEL ADMINISTRADOR --}}
        <div class="admin-perfil-cabecera">

            <div class="admin-perfil-avatar">
                <i class="fa-solid fa-user-shield"></i>
            </div>

            <div class="admin-perfil-identidad">

                <h2>{{ auth()->user()->name }}</h2>

                <p>{{ auth()->user()->email }}</p>

                <span class="admin-perfil-insignia">
                    <i class="fa-solid fa-shield-halved"></i>
                    Administrador
                </span>

            </div>

            <div class="admin-perfil-activo">

                <i class="fa-solid fa-circle-check"></i>
                Cuenta activa

            </div>

        </div>

        <div class="admin-perfil-grid">

            {{-- EDITAR INFORMACIÓN PERSONAL --}}
            <div class="admin-bloque">

                <h2>
                    <i class="fa-solid fa-user-pen"></i>
                    Información personal
                </h2>

                <p class="admin-perfil-descripcion">
                    Actualiza los datos de tu cuenta administrativa.
                </p>

                <form action="{{ route('admin.perfil.actualizar') }}"
                      method="POST"
                      class="admin-perfil-formulario">

                    @csrf
                    @method('PUT')

                    {{-- NOMBRE --}}
                    <label for="name">
                        Nombre completo
                    </label>

                    <input type="text"
                           id="name"
                           name="name"
                           value="{{ old('name', auth()->user()->name) }}"
                           required>

                    {{-- CORREO --}}
                    <label for="email">
                        Correo electrónico
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           value="{{ old('email', auth()->user()->email) }}"
                           required>

                    {{-- ROL --}}
                    <label for="rol">
                        Rol de usuario
                    </label>

                    <input type="text"
                           id="rol"
                           value="Administrador"
                           disabled>

                    {{-- CONTRASEÑA ACTUAL CON OJITO --}}
                    <label for="perfil_password_actual">
                        Contraseña actual
                    </label>

                    <div class="admin-password-campo">

                        <input type="password"
                               id="perfil_password_actual"
                               name="password_actual"
                               autocomplete="current-password"
                               placeholder="Confirma tu contraseña"
                               required>

                        <button type="button"
                                class="admin-password-ojo"
                                onclick="mostrarPasswordAdmin('perfil_password_actual', this)"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">

                            <i class="fa-solid fa-eye"></i>

                        </button>

                    </div>

                    {{-- GUARDAR CAMBIOS --}}
                    <button type="submit"
                            class="admin-perfil-boton">

                        <i class="fa-solid fa-floppy-disk"></i>
                        Guardar cambios

                    </button>

                </form>

            </div>

            {{-- CAMBIAR CONTRASEÑA --}}
            <div class="admin-bloque">

                <h2>
                    <i class="fa-solid fa-lock"></i>
                    Cambiar contraseña
                </h2>

                <p class="admin-perfil-descripcion">
                    Protege tu cuenta utilizando una contraseña segura.
                </p>

                <form action="{{ route('admin.password') }}"
                      method="POST"
                      class="admin-perfil-formulario">

                    @csrf
                    @method('PUT')

                    {{-- CONTRASEÑA ACTUAL --}}
                    <label for="password_actual">
                        Contraseña actual
                    </label>

                    <div class="admin-password-campo">

                        <input type="password"
                               id="password_actual"
                               name="password_actual"
                               autocomplete="current-password"
                               placeholder="Ingresa tu contraseña actual"
                               required>

                        <button type="button"
                                class="admin-password-ojo"
                                onclick="mostrarPasswordAdmin('password_actual', this)"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">

                            <i class="fa-solid fa-eye"></i>

                        </button>

                    </div>

                    {{-- NUEVA CONTRASEÑA --}}
                    <label for="password">
                        Nueva contraseña
                    </label>

                    <div class="admin-password-campo">

                        <input type="password"
                               id="password"
                               name="password"
                               autocomplete="new-password"
                               placeholder="Mínimo 8 caracteres"
                               minlength="8"
                               required>

                        <button type="button"
                                class="admin-password-ojo"
                                onclick="mostrarPasswordAdmin('password', this)"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">

                            <i class="fa-solid fa-eye"></i>

                        </button>

                    </div>

                    {{-- CONFIRMAR CONTRASEÑA --}}
                    <label for="password_confirmation">
                        Confirmar nueva contraseña
                    </label>

                    <div class="admin-password-campo">

                        <input type="password"
                               id="password_confirmation"
                               name="password_confirmation"
                               autocomplete="new-password"
                               placeholder="Repite la nueva contraseña"
                               minlength="8"
                               required>

                        <button type="button"
                                class="admin-password-ojo"
                                onclick="mostrarPasswordAdmin('password_confirmation', this)"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">

                            <i class="fa-solid fa-eye"></i>

                        </button>

                    </div>

                    {{-- ACTUALIZAR CONTRASEÑA --}}
                    <button type="submit"
                            class="admin-perfil-boton">

                        <i class="fa-solid fa-key"></i>
                        Actualizar contraseña

                    </button>

                </form>

            </div>

        </div>

        {{-- INFORMACIÓN DE SEGURIDAD --}}
        <div class="admin-perfil-seguridad">

            <i class="fa-solid fa-shield-halved"></i>

            <div>

                <h3>Seguridad de tu cuenta</h3>

                <p>
                    No compartas tus credenciales administrativas.
                    Tu cuenta tiene permisos para gestionar
                    usuarios, productos y pedidos.
                </p>

            </div>

        </div>

    </section>

</main>

{{-- JAVASCRIPT PARA MOSTRAR Y OCULTAR CONTRASEÑAS --}}
<script>

    function mostrarPasswordAdmin(id, boton) {

        const campo = document.getElementById(id);
        const icono = boton.querySelector('i');

        if (!campo || !icono) {
            return;
        }

        if (campo.type === 'password') {

            campo.type = 'text';

            icono.classList.remove('fa-eye');
            icono.classList.add('fa-eye-slash');

            boton.setAttribute('aria-label', 'Ocultar contraseña');
            boton.setAttribute('aria-pressed', 'true');

        } else {

            campo.type = 'password';

            icono.classList.remove('fa-eye-slash');
            icono.classList.add('fa-eye');

            boton.setAttribute('aria-label', 'Mostrar contraseña');
            boton.setAttribute('aria-pressed', 'false');

        }

    }

</script>

@endsection
