@extends('layouts.app')

@section('titulo', 'Detalle del pedido')

@push('estilos')
<meta name="turbo-cache-control" content="no-cache">
<link rel="stylesheet" href="{{ asset('css/mi-perfil.css') }}?v={{ filemtime(public_path('css/mi-perfil.css')) }}">
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/mis-pedidos.css') }}?v={{ filemtime(public_path('css/mis-pedidos.css')) }}">
@endpush

@section('contenido')
<main class="perfil-contenido pedidos">
    <header class="pedidos__cabecera">
        <h1>Detalle del pedido</h1>
        <p>Consulta los productos y los importes de tu compra.</p>
    </header>

    <div class="pedidos__lista">
        @include('partials.tarjeta-pedido', [
            'referencia' => $pedido->referencia,
            'total' => $pedido->total,
            'estado' => $pedido->estado,
            'fecha' => $pedido->created_at,
        ])

        <section class="perfil-card">
            <h2>Productos</h2>
            @if ($pedido->items->isEmpty())
                <p>El desglose de esta compra anterior no está disponible.</p>
            @else
                <ul class="pedido__productos">
                    @foreach ($pedido->items as $item)
                        <li>
                            <div>
                                <strong>{{ $item->nombre }}</strong>
                                <span>{{ $item->cantidad }} × $ {{ number_format($item->precio, 0, ',', '.') }} COP</span>
                            </div>
                            <strong>{{ $item->subtotal_formateado }} COP</strong>
                        </li>
                    @endforeach
                </ul>
            @endif

            <dl class="perfil-datos pedido__resumen">
                <div>
                    <dt>Subtotal</dt>
                    <dd>$ {{ number_format($pedido->subtotal, 0, ',', '.') }} COP</dd>
                </div>
                <div>
                    <dt>Envío</dt>
                    <dd>$ {{ number_format($pedido->envio, 0, ',', '.') }} COP</dd>
                </div>
                <div>
                    <dt>Total</dt>
                    <dd>{{ $pedido->total_formateado }} COP</dd>
                </div>
            </dl>
        </section>
    </div>

    <a href="{{ route('mis.ordenes') }}" class="perfil-btn perfil-btn--claro pedido__volver">Volver a mis pedidos</a>
</main>
@endsection
