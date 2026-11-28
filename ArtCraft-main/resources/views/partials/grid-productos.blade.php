@if (session('mensaje'))
    <p class="alerta alerta-exito" role="status">{{ session('mensaje') }}</p>
@endif
@if ($errors->any())
    <ul class="errores" role="alert">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
@endif

<div class="productos">
    @if (! $catalogoDisponible)
        <p class="sin-resultados" role="status">El catálogo no está disponible en este momento. Inténtalo de nuevo en unos minutos.</p>
    @else
        @forelse ($productos as $producto)
            <div class="producto">
                <a href="{{ $producto->url }}">
                    <img src="{{ $producto->imagen }}" alt="{{ $producto->nombre }}" loading="lazy"
                        data-imagen-alternativa="{{ asset('imagenes/sin-imagen.png') }}">
                </a>

                <p class="nombre-producto">{{ $producto->nombre }}</p>
                <p class="precio-producto">$ {{ number_format($producto->precio, 0, ',', '.') }}</p>

                <a href="{{ $producto->url }}" class="btn-mostrar">Mostrar</a>
                <form action="{{ route('carrito.agregar') }}" method="POST">
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                    <button type="submit" class="btn-mostrar">Agregar al carrito</button>
                </form>
            </div>
        @empty
            <p class="sin-resultados" role="status">
                @if ($busqueda !== '')
                    No encontramos productos para “{{ $busqueda }}”.
                @elseif ($categoriaActual !== null)
                    Todavía no hay productos en {{ $categoriaActual }}.
                @else
                    Todavía no hay productos en el catálogo.
                @endif
            </p>
        @endforelse
    @endif
</div>
