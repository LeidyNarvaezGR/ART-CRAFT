@extends('layouts.app')

@section('titulo', 'Blog e historias')

@push('estilos')
<link rel="stylesheet"
      href="{{ asset('css/blog-historia.css') }}?v={{ filemtime(public_path('css/blog-historia.css')) }}">
@endpush

@section('contenido')

<main class="historias-pagina">

    <section class="historias-banner">

        <span>HECHO A MANO · ART CRAFT</span>

        <h1>Historias detrás de cada artesanía</h1>

        <p>
            Cada pieza tiene una historia.
            Descubre el talento y la creatividad
            de nuestros artesanos.
        </p>

        <a href="{{ route('categorias') }}">
            Explorar catálogo
            <i class="fa-solid fa-arrow-right"></i>
        </a>

    </section>

    <section class="historias-contenedor">

        <div class="historias-encabezado">

            <span>NUESTRAS CREACIONES</span>

            <h2>Conoce nuestras artesanías</h2>

            <p>
                Descubre los productos publicados
                por los artesanos de Art Craft.
            </p>

        </div>

        @if (!$catalogoDisponible)

            <div class="historias-vacio">
                <i class="fa-solid fa-circle-exclamation"></i>

                <p>
                    El catálogo no está disponible
                    en este momento.
                </p>
            </div>

        @else

            <div class="historias-grid">

                @forelse ($productos as $producto)

                    <article class="historia-tarjeta">

                        <div class="historia-imagen">

                            <a href="{{ $producto->url }}">

                                <img
                                    src="{{ $producto->imagen }}"
                                    alt="{{ $producto->nombre }}"
                                    loading="lazy"
                                    onerror="this.onerror=null; this.src='{{ asset('imagenes/sin-imagen.png') }}';"
                                >

                            </a>

                            <span class="historia-categoria">
                                {{ $producto->categoria }}
                            </span>

                        </div>

                        <div class="historia-informacion">

                            <h3>
                                {{ $producto->nombre }}
                            </h3>

                            <p class="historia-descripcion">

                                {{ \Illuminate\Support\Str::limit(
                                    $producto->descripcion ?: 'Conoce los detalles de esta artesanía.',
                                    150
                                ) }}

                            </p>

                            <div class="historia-precio">

                                ${{ number_format(
                                    $producto->precio,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                                <small>COP</small>

                            </div>

                            <a href="{{ $producto->url }}"
                               class="historia-boton">

                                Conocer producto

                                <i class="fa-solid fa-arrow-right"></i>

                            </a>

                        </div>

                    </article>

                @empty

                    <div class="historias-vacio">

                        <i class="fa-solid fa-box-open"></i>

                        <h3>Aún no hay artesanías publicadas</h3>

                        <p>
                            Pronto podrás conocer las
                            creaciones de nuestros artesanos.
                        </p>

                    </div>

                @endforelse

            </div>

        @endif

        <div class="historias-final">

            <a href="{{ route('categorias') }}">
                Ver todo el catálogo
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>

    </section>

</main>

@endsection