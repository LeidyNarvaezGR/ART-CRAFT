
@extends('layouts.app')

@section('titulo', 'Reportes de ventas')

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
                <i class="fa-solid fa-chart-line"></i>
                REPORTES Y ESTADÍSTICAS
            </span>

            <h1>Reportes de ventas</h1>

            <p>
                Consulta el rendimiento comercial de ART CRAFT.
            </p>

        </div>

        {{-- ERRORES DE LA API --}}
        @if($errorApi)

            <div class="admin-alerta">
                {{ $errorApi }}
            </div>

        @endif

        {{-- ERRORES DE VALIDACIÓN --}}
        @if($errors->any())

            <div class="admin-perfil-error">

                @foreach($errors->all() as $error)

                    <p>{{ $error }}</p>

                @endforeach

            </div>

        @endif

        {{-- AVISO DE PAGOS DE DEMOSTRACIÓN --}}
        <div class="admin-alerta">

            <i class="fa-solid fa-circle-info"></i>

            Las estadísticas corresponden a pagos de demostración.

        </div>

        {{-- FILTROS POR FECHA --}}
        <div class="admin-bloque">

            <h2>

                <i class="fa-solid fa-calendar-days"></i>

                Filtrar reportes

            </h2>

            <form action="{{ route('admin.reportes') }}"
                  method="GET"
                  class="admin-reporte-filtros">

                {{-- FECHA INICIAL --}}
                <div>

                    <label for="desde">Fecha inicial</label>

                    <input type="date"
                           id="desde"
                           name="desde"
                           value="{{ request('desde') }}">

                </div>

                {{-- FECHA FINAL --}}
                <div>

                    <label for="hasta">Fecha final</label>

                    <input type="date"
                           id="hasta"
                           name="hasta"
                           value="{{ request('hasta') }}">

                </div>

                {{-- BOTÓN FILTRAR --}}
                <button type="submit" class="admin-reporte-boton">

                    <i class="fa-solid fa-filter"></i>

                    Filtrar

                </button>

                {{-- LIMPIAR FILTROS --}}
                <a href="{{ route('admin.reportes') }}"
                   class="admin-reporte-limpiar">

                    Limpiar

                </a>

                {{-- DESCARGAR REPORTE CSV --}}
                @unless($errorApi)

                    <a href="{{ route('admin.reportes.exportar', request()->only(['desde', 'hasta'])) }}"
                       class="admin-reporte-exportar"
                       data-turbo="false">

                        <i class="fa-solid fa-file-excel"></i>

                        Descargar CSV

                    </a>

                @endunless

            </form>

        </div>

        {{-- TARJETAS DE ESTADÍSTICAS --}}
        <div class="admin-reporte-tarjetas">

            {{-- TOTAL DE VENTAS --}}
            <div class="admin-reporte-tarjeta">

                <i class="fa-solid fa-money-bill-wave"></i>

                <p>Total ventas aprobadas</p>

                <h2>
                    {{ $errorApi ? '—' : '$' . number_format($totalVentas, 0, ',', '.') }}
                </h2>

                <span>Pesos colombianos (COP)</span>

            </div>

            {{-- TOTAL DE PEDIDOS --}}
            <div class="admin-reporte-tarjeta">

                <i class="fa-solid fa-cart-shopping"></i>

                <p>Total de pedidos</p>

                <h2>{{ $errorApi ? '—' : $totalPedidos }}</h2>

                <span>Compras registradas</span>

            </div>

            {{-- PAGOS APROBADOS --}}
            <div class="admin-reporte-tarjeta">

                <i class="fa-solid fa-circle-check"></i>

                <p>Pagos aprobados</p>

                <h2>{{ $errorApi ? '—' : $pagosAprobados }}</h2>

                <span>Pagos de demostración</span>

            </div>

        </div>

        {{-- GRÁFICA DE VENTAS POR MES --}}
        <div class="admin-bloque">

            <h2>

                <i class="fa-solid fa-chart-column"></i>

                Ventas por mes

            </h2>

            @php
                $maximo = max(1, $ventasMes->max() ?? 0);
            @endphp

            @forelse($ventasMes as $mes => $total)

                <div class="admin-reporte-grafica">

                    <div class="admin-reporte-grafica-info">

                        <strong>{{ $mes }}</strong>

                        <span>

                            ${{ number_format($total, 0, ',', '.') }}

                        </span>

                    </div>

                    <div class="admin-reporte-barra">

                        <div class="admin-reporte-progreso"
                             style="width: {{ ($total / $maximo) * 100 }}%">
                        </div>

                    </div>

                </div>

            @empty

                <p class="admin-reporte-vacio">

                    {{ $errorApi ? 'Información no disponible.' : 'No hay ventas aprobadas en este periodo.' }}

                </p>

            @endforelse

        </div>

        {{-- RESUMEN DE PRODUCTOS Y PAGOS --}}
        <div class="admin-reporte-grid">

            {{-- PRODUCTOS MÁS VENDIDOS --}}
            <div class="admin-bloque">

                <h2>

                    <i class="fa-solid fa-trophy"></i>

                    Productos más vendidos

                </h2>

                <div class="admin-tabla-responsive">

                    <table class="admin-tabla-usuarios">

                        <thead>

                            <tr>

                                <th>Producto</th>

                                <th>Unidades vendidas</th>

                            </tr>

                        </thead>

                        <tbody>

                            @forelse($productos as $producto)

                                <tr>

                                    <td>
                                        {{ $producto['nombre'] }}
                                    </td>

                                    <td>
                                        {{ $producto['cantidad'] }}
                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="2">

                                        {{ $errorApi ? 'Información no disponible.' : 'No hay productos vendidos.' }}

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

            {{-- MÉTODOS DE PAGO --}}
            <div class="admin-bloque">

                <h2>

                    <i class="fa-solid fa-credit-card"></i>

                    Métodos de pago

                </h2>

                @forelse($metodos as $metodo => $cantidad)

                    <div class="admin-reporte-metodo">

                        <div>

                            <i class="fa-solid fa-wallet"></i>

                            <strong>{{ strtoupper($metodo) }}</strong>

                        </div>

                        <span>{{ $cantidad }} pagos</span>

                    </div>

                @empty

                    <p class="admin-reporte-vacio">

                        {{ $errorApi ? 'Información no disponible.' : 'No hay pagos aprobados.' }}

                    </p>

                @endforelse

            </div>

        </div>

    </section>

</main>

@endsection
