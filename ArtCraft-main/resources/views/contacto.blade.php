@extends('layouts.app')

@section('titulo', 'Contacto y soporte')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/contacto.css') }}?v={{ filemtime(public_path('css/contacto.css')) }}">
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('contenido')
<main class="contacto">
    <header class="contacto__cabecera">
        <h1>Contacto y soporte</h1>
        <p>¿Tienes una duda sobre una pieza, tu cuenta o un pedido? Cuéntanos cómo podemos ayudarte.</p>
    </header>

    <div class="contacto__columnas">
        <section class="contacto__tarjeta" aria-labelledby="contacto-formulario-titulo">
            <h2 id="contacto-formulario-titulo">Escríbenos</h2>

            @if (session('borrador_contacto'))
                <div class="contacto__borrador" role="status">
                    <p>Tu borrador está listo. Ábrelo en tu aplicación de correo para enviarlo.</p>
                    <a href="{{ session('borrador_contacto') }}" data-turbo="false">Abrir mi correo</a>
                </div>
            @endif

            <form class="contacto__formulario" action="{{ route('contacto.enviar') }}" method="POST" data-turbo="false">
                @csrf

                <label for="contacto-nombre">Nombre</label>
                <input id="contacto-nombre" name="nombre" value="{{ old('nombre') }}" maxlength="120"
                    autocomplete="name" required @error('nombre') aria-invalid="true" aria-describedby="contacto-error-nombre" @enderror>
                @error('nombre') <p class="contacto__error" id="contacto-error-nombre">{{ $message }}</p> @enderror

                <label for="contacto-email">Correo electrónico</label>
                <input id="contacto-email" type="email" name="email" value="{{ old('email') }}" maxlength="255"
                    autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="contacto-error-email" @enderror>
                @error('email') <p class="contacto__error" id="contacto-error-email">{{ $message }}</p> @enderror

                <label for="contacto-tema">¿En qué podemos ayudarte?</label>
                <select id="contacto-tema" name="tema"
                    @error('tema') aria-invalid="true" aria-describedby="contacto-error-tema" @enderror>
                    @foreach ($temasContacto as $tema => $etiqueta)
                        <option value="{{ $tema }}" @selected(old('tema', 'otro') === $tema)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @error('tema') <p class="contacto__error" id="contacto-error-tema">{{ $message }}</p> @enderror

                <label for="contacto-mensaje">Mensaje</label>
                <textarea id="contacto-mensaje" name="mensaje" rows="5" maxlength="1000" required
                    aria-describedby="contacto-guia-mensaje @error('mensaje') contacto-error-mensaje @enderror"
                    @error('mensaje') aria-invalid="true" @enderror>{{ old('mensaje') }}</textarea>
                <p class="contacto__nota" id="contacto-guia-mensaje">Hasta 1000 caracteres. Si consultas por un pedido, incluye su referencia. Evita compartir contraseñas o datos bancarios.</p>
                @error('mensaje') <p class="contacto__error" id="contacto-error-mensaje">{{ $message }}</p> @enderror

                <button type="submit">Preparar correo</button>
            </form>
        </section>

        <aside class="contacto__lateral" aria-label="Ayuda y correo de contacto">
            <section class="contacto__tarjeta">
                <h2>Correo de contacto</h2>
                <p>También puedes escribirnos directamente a <a href="mailto:{{ $correoSoporte }}">{{ $correoSoporte }}</a>.</p>
            </section>

            <section class="contacto__tarjeta">
                <h2>Preguntas frecuentes</h2>

                <details>
                    <summary>¿Dónde veo los detalles de una artesanía?</summary>
                    <p>Abre una ficha desde el <a href="{{ route('categorias') }}">catálogo</a> para ver su descripción, precio e imagen.</p>
                </details>
                <details>
                    <summary>¿Cómo actualizo mis datos?</summary>
                    <p>Inicia sesión y entra a <a href="{{ route('mi-perfil') }}">Mi perfil</a>. Allí puedes cambiar tu nombre, correo y contraseña.</p>
                </details>
                <details>
                    <summary>¿Qué incluyo si mi consulta es sobre un pedido?</summary>
                    <p>Envía la referencia del pedido, si la tienes, y cuéntanos qué ocurrió. Así podremos entender tu consulta.</p>
                </details>
            </section>
        </aside>
    </div>
</main>
@endsection
