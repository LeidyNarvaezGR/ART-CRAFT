@extends('layouts.app')

@section('titulo', 'Mis pedidos')

@push('estilos')
<meta name="turbo-cache-control" content="no-cache">
<link rel="stylesheet" href="{{ asset('css/mi-perfil.css') }}?v={{ filemtime(public_path('css/mi-perfil.css')) }}">
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/mis-pedidos.css') }}?v={{ filemtime(public_path('css/mis-pedidos.css')) }}">
@endpush

@section('contenido')
<main class="perfil-contenido pedidos">
    <header class="pedidos__cabecera">
        <h1>Mis pedidos</h1>
        <p>Consulta tus compras de demostración y el estado de cada pago. Estas compras no generan envíos.</p>
    </header>

    @if ($ordenes->isNotEmpty() || ($reciente && $ordenes->onFirstPage()))
        <div class="pedidos__lista">
            @if ($reciente && $ordenes->onFirstPage())
                @include('partials.tarjeta-pedido', [
                    'referencia' => $reciente['referencia'],
                    'total' => $reciente['total'],
                    'estado' => $reciente['estado_pago'],
                    'confirmacion' => route('pago.respuesta', ['orden' => $reciente['orden_id']]),
                ])
            @endif

            @foreach ($ordenes as $orden)
                @include('partials.tarjeta-pedido', [
                    'referencia' => $orden->referencia,
                    'total' => $orden->total,
                    'estado' => $orden->estado,
                    'fecha' => $orden->created_at,
                    'detalle' => route('mis.ordenes.detalle', $orden),
                ])
            @endforeach
        </div>
    @else
        <section class="perfil-card pedidos__vacio">
            <i class="fa-solid fa-box-open pedidos__icono" aria-hidden="true"></i>
            <h2>{{ $ordenes->onFirstPage() ? 'Aún no tienes pedidos' : 'No hay pedidos en esta página' }}</h2>
            @if ($ordenes->onFirstPage())
                <p>Tus compras aparecerán aquí cuando se confirme el pago simulado.</p>
                <a href="{{ route('categorias') }}" class="perfil-btn">Explorar el catálogo</a>
            @endif
        </section>
    @endif

    @if ($ordenes->hasPages())
        <nav class="pedidos__paginacion" aria-label="Páginas de pedidos">
            @if ($ordenes->previousPageUrl())
                <a href="{{ $ordenes->previousPageUrl() }}" class="perfil-btn perfil-btn--claro" rel="prev">Anterior</a>
            @endif
            <span>Página {{ $ordenes->currentPage() }} de {{ $ordenes->lastPage() }}</span>
            @if ($ordenes->nextPageUrl())
                <a href="{{ $ordenes->nextPageUrl() }}" class="perfil-btn perfil-btn--claro" rel="next">Siguiente</a>
            @endif
        </nav>
    @endif
</main>
@endsection
