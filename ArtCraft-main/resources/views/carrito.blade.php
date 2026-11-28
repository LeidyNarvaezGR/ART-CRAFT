@extends('layouts.app')

@section('titulo', 'Carrito de compras')

@push('estilos')
    <link rel="stylesheet" data-turbo-track="dynamic"
        href="{{ asset('css/carrito-artesano.css') }}?v={{ filemtime(public_path('css/carrito-artesano.css')) }}">
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('contenido')
    @if (session('mensaje'))
        <p class="alerta alerta-exito">{{ session('mensaje') }}</p>
    @endif

    @if ($errors->any())
        <ul class="errores" role="alert">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <section class="principal">
        <div class="productos">
            <div class="encabezado-lista">
                <h2>Tus productos</h2>

                <div class="acciones-encabezado">
                    <span class="conteo">
                        {{ $unidades }} {{ $unidades === 1 ? 'producto' : 'productos' }}
                    </span>

                    @if ($unidades)
                        <form action="{{ route('carrito.vaciar') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-vaciar">
                                <i class="fa-solid fa-trash-can"></i> Vaciar carrito
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            @if (! $catalogoDisponible)
                <p class="carrito-vacio" role="alert">El catálogo no está disponible. Los productos siguen en tu carrito.</p>
            @endif

            @foreach ($filas as $fila)
                @php($producto = $fila['producto'])
                <article class="producto">
                    <a class="marco-imagen" href="{{ $producto->url }}" title="Ver {{ $producto->nombre }}">
                        <img src="{{ $producto->imagen ?? '' }}" alt="{{ $producto->nombre }}" loading="lazy" width="120"
                            height="120" data-imagen-alternativa="{{ asset('imagenes/sin-imagen.png') }}"> </a>

                    <div class="detalle">
                        <p class="chip-categoria">{{ $producto->categoria }}</p>

                        <h3><a href="{{ $producto->url }}">{{ $producto->nombre }}</a></h3>

                        <p class="precio-unitario">
                            Precio unitario: <strong>${{ number_format($producto->precio, 0, ',', '.') }}</strong> </p>

                        <div class="cantidad">
                            <span class="etiqueta-cantidad">Cantidad</span>

                            <div class="stepper">
                                <form action="{{ route('carrito.actualizar') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                    <input type="hidden" name="cantidad" value="{{ max(1, $fila['cantidad'] - 1) }}">
                                    <button type="submit" class="stepper-btn" title="Quitar una unidad"
                                        aria-label="Quitar una unidad" @disabled($fila['cantidad'] <= 1)>&minus;</button>
                                </form>

                                <span class="stepper-cantidad">{{ $fila['cantidad'] }}</span>

                                <form action="{{ route('carrito.actualizar') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                    <input type="hidden" name="cantidad" value="{{ $fila['cantidad'] + 1 }}">
                                    <button type="submit" class="stepper-btn" title="Agregar una unidad"
                                        aria-label="Agregar una unidad" @disabled($fila['cantidad'] >= \App\Services\CarritoSesion::MAXIMO)>+</button>
                                </form>
                            </div>

                            <form action="{{ route('carrito.quitar') }}" method="POST">
                                @csrf
                                <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                                <button type="submit" class="eliminar">
                                    <i class="fa-solid fa-trash"></i> Eliminar
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="subtotal">
                        <span class="subtotal-etiqueta">Subtotal</span>
                        <span class="subtotal-valor">$ {{ number_format($fila['total'], 0, ',', '.') }}</span>
                        <span class="subtotal-detalle">
                            {{ $fila['cantidad'] }} × ${{ number_format($producto->precio, 0, ',', '.') }} </span>
                    </div>
                </article>
            @endforeach

            @foreach ($noDisponibles as $id => $cantidad)
                <div class="carrito-vacio">
                    <p>El producto #{{ $id }} ya no está disponible ({{ $cantidad }} unidades).</p>
                    <form action="{{ route('carrito.quitar') }}" method="POST">
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $id }}">
                        <button type="submit" class="eliminar">Quitar del carrito</button>
                    </form>
                </div>
            @endforeach

            @if (! $unidades)
                <div class="carrito-vacio">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <h3>Tu carrito está vacío</h3>
                    <p>Agrega productos desde el catálogo y aquí aparecerán organizados.</p>
                    <a href="{{ route('categorias') }}" class="pagar">Ver productos</a>
                </div>
            @endif
        </div>

        <aside class="resumen">
            <h2>Resumen del pedido</h2>

            @if ($catalogoDisponible && ! $noDisponibles)
            <div class="fila">
                <span>Productos ({{ $unidades }}):</span>
                <span>$ {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>

            <div class="fila">
                <span>Envío:</span>
                <span>$ {{ number_format($envio, 0, ',', '.') }}</span>
            </div>

            <div class="fila total-carrito">
                <span>Total (COP):</span>
                <span>$ {{ number_format($total, 0, ',', '.') }}</span>
            </div>

            @else
                <p>El total se mostrará cuando puedas consultar todos tus productos.</p>
            @endif

            @if ($filas && $catalogoDisponible && ! $noDisponibles)
                <a href="{{ route('pagar') }}" class="pagar" data-requiere-acceso>
                    <i class="fa-solid fa-credit-card"></i> Continuar compra
                </a>

                <a href="{{ route('categorias') }}" class="seguir-comprando">Seguir comprando</a>
            @endif
        </aside>
    </section>

@endsection
