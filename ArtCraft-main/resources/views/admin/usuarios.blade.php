
@extends('layouts.app')

@section('titulo', 'Gestión de usuarios')

@push('estilos')
<link rel="stylesheet" href="{{ asset('css/dashboard-admin.css') }}">
@endpush

@section('contenido')

<main class="admin-dashboard">

    {{-- MENÚ LATERAL REUTILIZABLE --}}
    @include('admin.sidebar')

    {{-- CONTENIDO PRINCIPAL --}}
    <section class="admin-contenido">

        <div class="admin-bienvenida">

            <span class="admin-etiqueta">
                <i class="fa-solid fa-users"></i>
                GESTIÓN DE USUARIOS
            </span>

            <h1>Usuarios registrados</h1>

            <p>Consulta y administra los clientes y artesanos de ART CRAFT.</p>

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

            <div class="admin-alerta">

                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach

            </div>

        @endif

        {{-- BUSCADOR Y FILTROS --}}
        <form class="admin-filtros"
              action="{{ route('admin.usuarios') }}"
              method="GET">

            <input type="search"
                   name="buscar"
                   value="{{ request('buscar') }}"
                   placeholder="Buscar por nombre o correo...">

            <select name="rol">

                <option value="">Todos los usuarios</option>

                <option value="cliente"
                    @selected(request('rol') === 'cliente')>
                    Clientes
                </option>

                <option value="artesano"
                    @selected(request('rol') === 'artesano')>
                    Artesanos
                </option>

            </select>

            <button type="submit">

                <i class="fa-solid fa-search"></i>
                Buscar

            </button>

            <a href="{{ route('admin.usuarios') }}">
                Limpiar
            </a>

        </form>

        {{-- LISTADO DE USUARIOS --}}
        <div class="admin-bloque">

            <h2>

                <i class="fa-solid fa-users"></i>

                Listado de usuarios ({{ $usuarios->total() }})

            </h2>

            <div class="admin-tabla-responsive">

                <table class="admin-tabla-usuarios">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Correo electrónico</th>
                            <th>Rol</th>
                            <th>Fecha de registro</th>
                            <th>Estado</th>
                            <th>Acciones</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($usuarios as $usuario)

                            <tr>

                                {{-- ID --}}
                                <td>{{ $usuario->id }}</td>

                                {{-- NOMBRE --}}
                                <td>

                                    <i class="fa-solid fa-circle-user"></i>

                                    {{ $usuario->name }}

                                </td>

                                {{-- CORREO --}}
                                <td>{{ $usuario->email }}</td>

                                {{-- ROL --}}
                                <td>

                                    <span class="rol-usuario {{ $usuario->rol }}">

                                        {{ ucfirst($usuario->rol) }}

                                    </span>

                                </td>

                                {{-- FECHA DE REGISTRO --}}
                                <td>

                                    {{ $usuario->created_at?->format('d/m/Y') ?? 'Sin fecha' }}

                                </td>

                                {{-- ESTADO DEL USUARIO --}}
                                <td>

                                    @if($usuario->bloqueado)

                                        <span class="estado-bloqueado">

                                            <i class="fa-solid fa-ban"></i>

                                            Bloqueado

                                        </span>

                                    @else

                                        <span class="estado-activo">

                                            <i class="fa-solid fa-circle-check"></i>

                                            Activo

                                        </span>

                                    @endif

                                </td>

                                {{-- ACCIONES --}}
                                <td>

                                    @if($usuario->bloqueado)

                                        {{-- DESBLOQUEAR USUARIO --}}
                                        <form action="{{ route('admin.usuarios.desbloquear', $usuario->id) }}"
                                              method="POST">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn-desbloquear">

                                                <i class="fa-solid fa-unlock"></i>

                                                Desbloquear

                                            </button>

                                        </form>

                                    @else

                                        {{-- BLOQUEAR USUARIO --}}
                                        <form action="{{ route('admin.usuarios.bloquear', $usuario->id) }}"
                                              method="POST"
                                              onsubmit="return confirm('¿Deseas bloquear este usuario?')">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn-bloquear">

                                                <i class="fa-solid fa-lock"></i>

                                                Bloquear

                                            </button>

                                        </form>

                                    @endif

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="7" style="text-align: center;">

                                    No se encontraron usuarios.

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

            {{-- PAGINACIÓN --}}
            <div class="admin-paginacion">

                {{ $usuarios->links() }}

            </div>

        </div>

    </section>

</main>

@endsection
