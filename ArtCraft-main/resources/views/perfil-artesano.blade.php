@extends('layouts.app')

@section('titulo', 'Perfil del artesano')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic"
      href="{{ asset('css/perfil-artesano.css') }}?v={{ filemtime(public_path('css/perfil-artesano.css')) }}">

<style>
    .artisan-banner.artesano-propio {
        background-color: #4b291b;
    }

    .artesano-avatar {
        display: grid;
        place-items: center;
        width: clamp(64px, 10vw, 88px);
        aspect-ratio: 1;
        margin: 12px 0;
        overflow: hidden;
        border: 3px solid #e5b869;
        border-radius: 50%;
        background: #4b291b;
        color: #fff4de;
        font-size: 2rem;
        box-shadow: 0 6px 18px #24120855;
    }

    .artesano-avatar img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .artesano-boton {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border: 1px solid #8a5633;
        border-radius: 10px;
        background: #5a3020;
        color: #fff4de;
        font: inherit;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .artesano-boton:visited {
        color: #fff4de;
    }

    .artesano-boton:hover {
        background: #75412b;
        color: #fff4de;
    }

    .artesano-boton:focus-visible {
        outline: 2px solid #a06830;
        outline-offset: 3px;
    }

    .artesano-boton::-webkit-details-marker {
        display: none;
    }

    .artesano-editor {
        margin-top: 16px;
    }

    .artesano-editor form {
        display: grid;
        gap: 14px;
        margin-top: 12px;
        padding: clamp(12px, 3vw, 22px);
        border: 1px solid #e6d1b5;
        border-radius: 14px;
        background: #fff9ef;
        color: #4b291b;
    }

    .artesano-campo {
        display: grid;
        min-width: 0;
        gap: 6px;
    }

    .artesano-campo label {
        font-weight: 700;
    }

    .artesano-campo :is(input, textarea) {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        padding: 9px 10px;
        border: 1px solid #cbb596;
        border-radius: 8px;
        background: #fff;
        color: inherit;
        font: inherit;
    }

    .artesano-campo textarea {
        resize: vertical;
    }

    .artesano-imagenes,
    .artesano-productos {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
        gap: 14px;
    }

    .artesano-imagenes img {
        display: block;
        width: 100%;
        height: 110px;
        border-radius: 8px;
        object-fit: cover;
    }

    .artesano-editor button {
        justify-self: start;
    }

    .artesano-aviso,
    .artesano-errores {
        margin: 12px 0;
        padding: 10px 14px;
        border-radius: 8px;
    }

    .artesano-aviso {
        background: #edf3e8;
        color: #315a35;
    }

    .artesano-errores {
        padding-left: 32px;
        background: #fff0ea;
        color: #8b2615;
    }

    .artesano-publicar,
    .artesano-productos {
        margin-top: 16px;
    }

    .artesano-producto {
        margin: 0;
        overflow: hidden;
        border: 1px solid #e6d1b5;
        border-radius: 12px;
        background: #fff9ef;
        color: #4b291b;
    }

    .artesano-producto img {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
    }

    .artesano-producto figcaption {
        display: grid;
        gap: 4px;
        padding: 12px 14px;
        overflow-wrap: anywhere;
    }
</style>
@endpush

@section('contenido')

<section class="artisan-banner{{ $esArtesano ? ' artesano-propio' : '' }}">

    @if ($perfil?->portada_url || !$esArtesano)
        <img
            src="{{ $perfil?->portada_url ?: asset('imagenes/perfilArtesano2.jpg') }}"
            alt=""
            class="banner-bg"
        >
    @endif

    <div class="banner-capa"></div>

    <div class="banner-content">

        <p class="banner-etiqueta">
            {{ $esArtesano ? 'Tu perfil de artesano' : 'Perfil de muestra' }}
        </p>

        <h1>Perfil del Artesano</h1>

        @if ($esArtesano)
            <div class="artesano-avatar">

                @if ($perfil?->foto_url)
                    <img src="{{ $perfil->foto_url }}"
                         alt="Foto de {{ $nombre }}">
                @else
                    <span aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($nombre, 0, 1)) }}
                    </span>
                @endif

            </div>
        @endif

        <h2 class="artisan-name">{{ $nombre }}</h2>

        <p class="artisan-location">
            <i class="fa-solid fa-location-dot" aria-hidden="true"></i>

            {{ $esArtesano
                ? ($perfil?->ubicacion ?: 'Ubicación por indicar')
                : 'Artesana de Nariño' }}
        </p>

        @if ($email)
            <p class="artisan-email">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                {{ $email }}
            </p>
        @endif

    </div>

    @if (!$esArtesano)
        <img
            src="{{ asset('imagenes/Artesana.png') }}"
            alt="Foto de {{ $nombre }}"
            class="banner-retrato"
        >
    @endif

</section>

<main class="info-container">

    <section class="about-me">

        <h3>Sobre mí</h3>

        @if ($esArtesano)

            <p class="description">
                {{ $perfil?->biografia ?: 'Agrega una biografía para contar tu historia.' }}
            </p>

            @if ($perfil?->anios_oficio !== null)
                <ul class="datos-artesana">
                    <li>
                        <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>

                        {{ $perfil->anios_oficio }}

                        {{ (int) $perfil->anios_oficio === 1 ? 'año' : 'años' }}

                        de oficio
                    </li>
                </ul>
            @endif

            @if (session('mensaje'))
                <p class="artesano-aviso" role="status">
                    {{ session('mensaje') }}
                </p>
            @endif

            <details class="artesano-editor"
                     @if ($errors->any()) open @endif>

                <summary class="artesano-boton">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    Editar perfil
                </summary>

                <form
                    method="POST"
                    action="{{ route('perfil-artesano.actualizar') }}"
                    enctype="multipart/form-data"
                    data-turbo="false"
                >

                    @csrf

                    @if ($errors->any())
                        <ul class="artesano-errores" role="alert">

                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach

                        </ul>
                    @endif

                    <div class="artesano-campo">

                        <label for="perfil-biografia">
                            Biografía
                        </label>

                        <textarea
                            id="perfil-biografia"
                            name="biografia"
                            rows="5"
                            maxlength="2000"
                        >{{ old('biografia', $perfil?->biografia) }}</textarea>

                    </div>

                    <div class="artesano-campo">

                        <label for="perfil-ubicacion">
                            Ubicación
                        </label>

                        <input
                            id="perfil-ubicacion"
                            name="ubicacion"
                            type="text"
                            maxlength="120"
                            value="{{ old('ubicacion', $perfil?->ubicacion) }}"
                        >

                    </div>

                    <div class="artesano-campo">

                        <label for="perfil-anios">
                            Años de oficio
                        </label>

                        <input
                            id="perfil-anios"
                            name="anios_oficio"
                            type="number"
                            min="0"
                            max="100"
                            value="{{ old('anios_oficio', $perfil?->anios_oficio) }}"
                        >

                    </div>

                    <div class="artesano-imagenes">

                        <div class="artesano-campo">

                            <label for="perfil-foto">
                                Foto de perfil
                            </label>

                            @if ($perfil?->foto_url)
                                <img
                                    src="{{ $perfil->foto_url }}"
                                    alt="Foto de perfil actual"
                                >
                            @endif

                            <input
                                id="perfil-foto"
                                name="foto"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-describedby="perfil-formatos"
                            >

                        </div>

                        <div class="artesano-campo">

                            <label for="perfil-portada">
                                Portada
                            </label>

                            @if ($perfil?->portada_url)
                                <img
                                    src="{{ $perfil->portada_url }}"
                                    alt="Portada actual"
                                >
                            @endif

                            <input
                                id="perfil-portada"
                                name="portada"
                                type="file"
                                accept="image/jpeg,image/png,image/webp"
                                aria-describedby="perfil-formatos"
                            >

                        </div>

                    </div>

                    <small id="perfil-formatos">
                        JPG, PNG o WebP. Hasta 4 MB por imagen.
                    </small>

                    <button class="artesano-boton" type="submit">

                        <i class="fa-solid fa-check" aria-hidden="true"></i>

                        Guardar cambios

                    </button>

                </form>

            </details>

        @else

            <div class="highlight-box">
                <h4>Aprendimos de nuestros ancestros...</h4>
            </div>

            <p class="description">
                Llevo más de 30 años creando artesanías que cuentan
                la historia de mi tierra. Cada pieza se teje y se
                modela a mano, con técnicas que me enseñaron mi madre
                y mi abuela en los talleres familiares de Nariño.
            </p>

            <ul class="datos-artesana">

                <li>
                    <i class="fa-solid fa-basket-shopping" aria-hidden="true"></i>
                    24 piezas publicadas
                </li>

                <li>
                    <i class="fa-solid fa-star" aria-hidden="true"></i>
                    4.9 de valoración
                </li>

                <li>
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    30 años de oficio
                </li>

            </ul>

        @endif

    </section>

    <section class="creations">

        <h3>Mis artesanías</h3>

        @if ($esArtesano)

            <div class="artesano-publicar">

                <a class="artesano-boton"
                   href="{{ route('subir-producto') }}">

                    <i class="fa-solid fa-plus" aria-hidden="true"></i>

                    Publicar artesanía

                </a>

            </div>

            @if ($productos->isEmpty())

                <p class="description">
                    Aún no tienes artesanías en tu perfil.
                </p>

            @else

                <div class="artesano-productos">

                    @foreach ($productos as $producto)

                        <figure class="artesano-producto">

                            @if ($producto->cloudinary_imagen_url)

                                <img
                                    src="{{ $producto->cloudinary_imagen_url }}"
                                    alt="{{ $producto->nombre }}"
                                    loading="lazy"
                                >

                            @endif

                            <figcaption>

                                <strong>
                                    {{ $producto->nombre }}
                                </strong>

                                <span>
                                    ${{ number_format((float) $producto->precio, 0, ',', '.') }} COP
                                </span>

                            </figcaption>

                        </figure>

                    @endforeach

                </div>

            @endif

        @else

            <div class="creations-grid">

                <figure>
                    <img src="{{ asset('imagenes/Mochila.jpg') }}"
                         alt="Mochila">
                    <figcaption>Mochila wayuu</figcaption>
                </figure>

                <figure>
                    <img src="{{ asset('imagenes/platos.jpg') }}"
                         alt="Platos de cerámica">
                    <figcaption>Platos</figcaption>
                </figure>

                <figure>
                    <img src="{{ asset('imagenes/Jarron.jpg') }}"
                         alt="Jarrón">
                    <figcaption>Jarrón</figcaption>
                </figure>

                <figure>
                    <img src="{{ asset('imagenes/Olla.jpg') }}"
                         alt="Olla de barro">
                    <figcaption>Olla</figcaption>
                </figure>

            </div>

        @endif

    </section>

</main>

@endsection