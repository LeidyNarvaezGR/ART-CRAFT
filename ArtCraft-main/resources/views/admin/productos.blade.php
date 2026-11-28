
@extends('layouts.app')

@section('titulo', 'Gestionar productos')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">

<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/dashboard-admin.css') }}?v={{ filemtime(public_path('css/dashboard-admin.css')) }}">
@endpush

@section('contenido')

<main class="admin-dashboard">

    {{-- MENÚ LATERAL REUTILIZABLE --}}
    @include('admin.sidebar')

    {{-- CONTENIDO PRINCIPAL --}}
    <section class="admin-contenido">

        <div class="admin-bienvenida">

            <span class="admin-etiqueta">
                <i class="fa-solid fa-box-open"></i>
                GESTIÓN DE PRODUCTOS
            </span>

            <h1>Gestionar productos</h1>

            <p>Administra los productos publicados en el catálogo de ART CRAFT.</p>

        </div>

        {{-- MENSAJES DE ÉXITO --}}
        @if(session('mensaje'))

            <div class="admin-alerta">
                {{ session('mensaje') }}
            </div>

        @endif

        {{-- MENSAJES DE ERROR --}}
        @if(session('error'))

            <div class="admin-alerta">
                {{ session('error') }}
            </div>

        @endif

        {{-- TOTAL DE PRODUCTOS --}}
        <div class="admin-estadisticas">

            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </div>

                <p>Productos publicados</p>

                <h2>{{ $total }}</h2>

                <small>Productos disponibles en el catálogo</small>

            </div>

        </div>

        {{-- LISTADO DE PRODUCTOS --}}
        <div class="admin-bloque">

            <h2>
                <i class="fa-solid fa-list"></i>
                Listado de productos
            </h2>

            <div class="admin-tabla-responsive">

                <section class="tabla-admin">

                    <div class="fila-admin cabecera-fila">

                        <span>Producto</span>
                        <span>Categoría</span>
                        <span>Precio</span>
                        <span>Acción</span>

                    </div>

                    @forelse($productos as $producto)

                        <div class="fila-admin">

                            {{-- IMAGEN Y NOMBRE --}}
                            <span class="celda-producto">

                                <img
                                    src="{{ ($producto->cloudinary_imagen_url ?? null) ?: (($producto->imagen_url ?? null) ?: asset('imagenes/sin-imagen.png')) }}"
                                    alt="{{ $producto->nombre ?? 'Producto' }}"
                                    loading="lazy"
                                >

                                <b>
                                    {{ $producto->nombre ?? 'Sin nombre' }}
                                </b>

                            </span>

                            {{-- CATEGORÍA --}}
                            <span class="celda-categoria">

                                {{ $producto->categoria ?? 'Sin categoría' }}

                            </span>

                            {{-- PRECIO --}}
                            <span class="celda-precio">

                                ${{ number_format($producto->precio ?? 0, 0, ',', '.') }}

                            </span>

                            {{-- ELIMINAR PRODUCTO --}}
                            <span class="celda-accion">

                                <form
                                    action="{{ route('admin.eliminar', $producto->id) }}"
                                    method="POST"
                                    data-turbo="false"
                                    onsubmit="return confirm('¿Estás seguro de eliminar este producto del catálogo?');"
                                >

                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn-eliminar">

                                        <i class="fa-solid fa-trash"></i>

                                        Eliminar

                                    </button>

                                </form>

                            </span>

                        </div>

                    @empty

                        <p class="vacio-admin">

                            No hay productos en el catálogo.

                        </p>

                    @endforelse

                </section>

            </div>

            {{-- PAGINACIÓN --}}
            <div class="admin-paginacion">

                {{ $productos->links() }}

            </div>

        </div>

    </section>

</main>

@endsection

