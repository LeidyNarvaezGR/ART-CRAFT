
@extends('layouts.app')

@section('titulo', 'Panel de Administración')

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
                <i class="fa-solid fa-shield-halved"></i>
                PANEL ADMINISTRATIVO
            </span>

            <h1>Bienvenido, {{ auth()->user()->name }}</h1>

            <p>Supervisa y administra la plataforma ART CRAFT.</p>

        </div>

        {{-- MENSAJES --}}
        @if(session('mensaje'))
            <div class="admin-alerta">
                {{ session('mensaje') }}
            </div>
        @endif

        @if($errorApi)
            <div class="admin-alerta">
                {{ $errorApi }}
            </div>
        @endif

        {{-- ESTADÍSTICAS --}}
        <div class="admin-estadisticas">

            {{-- TOTAL DE USUARIOS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-users"></i>
                </div>

                <p>Usuarios registrados</p>

                <h2>{{ $totalUsuarios }}</h2>

                <small>Clientes y artesanos</small>

            </div>

            {{-- TOTAL DE CLIENTES --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-user"></i>
                </div>

                <p>Clientes</p>

                <h2>{{ $totalClientes }}</h2>

                <small>Compradores registrados</small>

            </div>

            {{-- TOTAL DE ARTESANOS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-palette"></i>
                </div>

                <p>Artesanos</p>

                <h2>{{ $totalArtesanos }}</h2>

                <small>Creadores registrados</small>

            </div>

            {{-- TOTAL DE PRODUCTOS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-box-open"></i>
                </div>

                <p>Productos</p>

                <h2>{{ $totalProductos ?? '—' }}</h2>

                <small>Productos del catálogo</small>

            </div>

        </div>

        {{-- RESUMEN DEL DASHBOARD --}}
        <div class="admin-resumen">

            {{-- PRODUCTOS POR CATEGORÍA --}}
            <div class="admin-bloque">

                <h2>
                    <i class="fa-solid fa-chart-column"></i>
                    Productos por categoría
                </h2>

                @forelse($categorias as $categoria => $cantidad)

                    <div class="admin-categoria">

                        <div class="admin-categoria-info">

                            <span>{{ $categoria }}</span>

                            <strong>{{ $cantidad }}</strong>

                        </div>

                        <div class="admin-barra">

                            <div style="width: {{ $totalProductos > 0 ? ($cantidad / $totalProductos) * 100 : 0 }}%">
                            </div>

                        </div>

                    </div>

                @empty

                    <p>No hay categorías disponibles.</p>

                @endforelse

            </div>

            {{-- ÚLTIMOS PRODUCTOS PUBLICADOS --}}
            <div class="admin-bloque">

                <h2>
                    <i class="fa-solid fa-clock"></i>
                    Últimos productos publicados
                </h2>

                @forelse($ultimosProductos as $producto)

                    <div class="admin-producto-reciente">

                        <div class="admin-producto-icono">

                            <i class="fa-solid fa-box"></i>

                        </div>

                        <div>

                            <strong>
                                {{ $producto['nombre'] ?? 'Producto' }}
                            </strong>

                            <p>
                                {{ $producto['categoria'] ?? 'Sin categoría' }}
                            </p>

                        </div>

                        <span class="admin-producto-precio">

                            ${{ number_format($producto['precio'] ?? 0, 0, ',', '.') }}

                        </span>

                    </div>

                @empty

                    <p>No hay productos disponibles.</p>

                @endforelse

                <a href="{{ route('admin.productos') }}"
                   class="admin-ver-productos">

                    Ver todos los productos

                    <i class="fa-solid fa-arrow-right"></i>

                </a>

            </div>

        </div>

        {{-- SESIÓN ACTIVA DEL ADMINISTRADOR --}}
        <div class="admin-sesion">

            <i class="fa-solid fa-circle-check"></i>

            <div>

                <strong>Sesión de administrador activa</strong>

                <p>{{ auth()->user()->email }}</p>

            </div>

        </div>

    </section>

</main>

@endsection

