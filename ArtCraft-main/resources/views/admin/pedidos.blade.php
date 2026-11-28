
@extends('layouts.app')

@section('titulo', 'Gestión de pedidos')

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
                <i class="fa-solid fa-cart-shopping"></i>
                GESTIÓN DE PEDIDOS
            </span>

            <h1>Pedidos y pagos</h1>

            <p>Supervisa las compras realizadas en ART CRAFT.</p>

        </div>

        {{-- ERRORES DE LA API --}}
        @if($errorApi)

            <div class="admin-alerta">
                {{ $errorApi }}
            </div>

        @endif

        {{-- AVISO DE PAGOS DE DEMOSTRACIÓN --}}
        <div class="admin-alerta">

            <i class="fa-solid fa-circle-info"></i>

            Los pagos registrados actualmente son de demostración.

        </div>

        {{-- ESTADÍSTICAS --}}
        <div class="admin-estadisticas">

            {{-- TOTAL DE PEDIDOS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>

                <p>Total de pedidos</p>

                <h2>{{ $errorApi ? '—' : $totalPedidos }}</h2>

            </div>

            {{-- PAGOS APROBADOS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-circle-check"></i>
                </div>

                <p>Pagos aprobados</p>

                <h2>{{ $errorApi ? '—' : $pagosAprobados }}</h2>

            </div>

            {{-- PAGOS PENDIENTES --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-clock"></i>
                </div>

                <p>Pagos pendientes</p>

                <h2>{{ $errorApi ? '—' : $pagosPendientes }}</h2>

            </div>

            {{-- TOTAL DE VENTAS --}}
            <div class="admin-estadistica">

                <div class="admin-stat-icono">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>

                <p>Ventas aprobadas (demo)</p>

                <h2 class="admin-total-ventas">
                    {{ $errorApi ? '—' : '$' . number_format($totalVentas, 0, ',', '.') }}
                </h2>

            </div>

        </div>

        {{-- BUSCADOR Y FILTROS --}}
        <form class="admin-filtros"
              action="{{ route('admin.pedidos') }}"
              method="GET">

            <input type="search"
                   name="buscar"
                   value="{{ request('buscar') }}"
                   placeholder="Buscar cliente, correo o referencia...">

            <select name="estado">

                <option value="">Todos los pagos</option>

                <option value="aprobado"
                    @selected(request('estado') === 'aprobado')>
                    Aprobados
                </option>

                <option value="pendiente"
                    @selected(request('estado') === 'pendiente')>
                    Pendientes
                </option>

            </select>

            <button type="submit">

                <i class="fa-solid fa-search"></i>

                Buscar

            </button>

            <a href="{{ route('admin.pedidos') }}">
                Limpiar
            </a>

        </form>

        {{-- TABLA DE PEDIDOS --}}
        <div class="admin-bloque">

            <h2>

                <i class="fa-solid fa-receipt"></i>

                Listado de pedidos

            </h2>

            <div class="admin-tabla-responsive">

                <table class="admin-tabla-usuarios">

                    <thead>

                        <tr>

                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Total</th>
                            <th>Método de pago</th>
                            <th>Estado</th>
                            <th>Detalles</th>

                        </tr>

                    </thead>

                    <tbody>

                        @forelse($pedidos as $pedido)

                            <tr>

                                {{-- ID DEL PEDIDO --}}
                                <td>#{{ $pedido['id'] }}</td>

                                {{-- INFORMACIÓN DEL CLIENTE --}}
                                <td>

                                    <strong>
                                        {{ $pedido['nombre_cliente'] }}
                                    </strong>

                                    <p>{{ $pedido['email'] }}</p>

                                </td>

                                {{-- TOTAL DEL PEDIDO --}}
                                <td>

                                    ${{ number_format($pedido['total'], 0, ',', '.') }}

                                </td>

                                {{-- MÉTODO DE PAGO --}}
                                <td>

                                    {{ strtoupper($pedido['metodo_pago']) }}

                                </td>

                                {{-- ESTADO DEL PAGO --}}
                                <td>

                                    @if($pedido['estado_pago'] === 'aprobado')

                                        <span class="estado-activo">

                                            <i class="fa-solid fa-circle-check"></i>

                                            Aprobado

                                        </span>

                                    @elseif($pedido['estado_pago'] === 'pendiente')

                                        <span class="estado-pendiente">

                                            <i class="fa-solid fa-clock"></i>

                                            Pendiente

                                        </span>

                                    @else

                                        <span class="estado-bloqueado">

                                            {{ ucfirst($pedido['estado_pago']) }}

                                        </span>

                                    @endif

                                </td>

                                {{-- DETALLES DEL PEDIDO --}}
                                <td>

                                    <details class="admin-detalle-pedido">

                                        <summary>

                                            <i class="fa-solid fa-eye"></i>

                                            Ver detalles

                                        </summary>

                                        <div class="admin-detalle-contenido">

                                            <p>

                                                <strong>Referencia:</strong>

                                                {{ $pedido['referencia'] }}

                                            </p>

                                            <p>

                                                <strong>Ciudad:</strong>

                                                {{ $pedido['ciudad'] }}

                                            </p>

                                            <p>

                                                <strong>Estado del pedido:</strong>

                                                {{ ucfirst($pedido['estado']) }}

                                            </p>

                                            <h4>Productos comprados</h4>

                                            @forelse($pedido['items'] ?? [] as $item)

                                                <p>

                                                    {{ $item['nombre'] }}

                                                    x {{ $item['cantidad'] }}

                                                    —

                                                    ${{ number_format($item['subtotal'], 0, ',', '.') }}

                                                </p>

                                            @empty

                                                <p>No hay productos disponibles.</p>

                                            @endforelse

                                            <hr>

                                            <p>

                                                Subtotal:

                                                ${{ number_format($pedido['subtotal'], 0, ',', '.') }}

                                            </p>

                                            <p>

                                                Envío:

                                                ${{ number_format($pedido['envio'], 0, ',', '.') }}

                                            </p>

                                            <strong>

                                                Total:

                                                ${{ number_format($pedido['total'], 0, ',', '.') }}

                                            </strong>

                                        </div>

                                    </details>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6" style="text-align:center;">

                                    {{ $errorApi ? 'Información no disponible.' : 'No se encontraron pedidos.' }}

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

@endsection
