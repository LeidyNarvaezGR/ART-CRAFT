<div class="tarjeta-producto">
    <a href="{{ $urlVolver }}" class="volver" aria-label="Volver al catálogo" title="Volver al catálogo">
        <i class="fa-solid fa-arrow-left"></i>
    </a>

    @if ($producto === null)
        <p class="alerta" role="status">El catálogo no está disponible en este momento. Inténtalo de nuevo en unos minutos.</p>
    @else
        @if ($errors->any())
            <ul class="errores" role="alert">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        @if (session('mensaje'))
            <p class="alerta alerta-exito">{{ session('mensaje') }}</p>
        @endif

        <div class="seccion-superior">
            <div class="imagen-producto">
                <img src="{{ $producto->imagen }}" alt="{{ $producto->nombre }}"
                    data-imagen-alternativa="{{ asset('imagenes/sin-imagen.png') }}">
            </div>

            <div class="info-producto">
                <h1>{{ $producto->nombre }}</h1>
                <p>{{ $producto->descripcion }}</p>

                <div class="precio">$ {{ number_format($producto->precio, 0, ',', '.') }}</div>

                <form class="form-accion" action="{{ route('carrito.agregar') }}" method="POST">
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                    <input type="hidden" name="cantidad" value="1">
                    <button type="submit" class="btn btn-carrito">
                        <i class="fa-solid fa-cart-shopping"></i>
                        Agregar al carrito
                    </button>
                </form>

                <form class="form-accion" action="{{ route('carrito.agregar') }}" method="POST" data-requiere-acceso>
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                    <input type="hidden" name="cantidad" value="1">
                    <input type="hidden" name="ir_a" value="pagar">
                    <button type="submit" class="btn btn-comprar">
                        <i class="fa-solid fa-house"></i>
                        Comprar ahora
                    </button>
                </form>

            </div>
        </div>
    @endif
</div>
