@php
    $usuarioActual = session('usuario');

    $autenticado = is_array($usuarioActual);

    $esArtesano = $autenticado && ($usuarioActual['rol'] ?? null) === 'artesano';

    $esCliente = $autenticado && ($usuarioActual['rol'] ?? null) === 'cliente';
@endphp

<header>
    <nav class="navbar">

        <div class="logo">
            <a href="{{ route('inicio') }}" title="Art Craft" aria-label="Art Craft - Inicio">
                <img class="logo-icono" src="{{ asset('imagenes/logo-icono.png') }}?v=4" alt="Icono de Art Craft">

                <span class="logo-texto">
                    <span class="logo-nombre">Art Craft</span>
                    <span class="logo-lema">Manos que crean, historias que inspiran</span>
                </span>
            </a>
        </div>

        <form class="contenedor-busqueda" action="{{ route('busqueda') }}" method="GET" role="search">
            <input class="search-box" type="search" name="q" maxlength="120" value="{{ request('q') }}"
                placeholder="Buscar artesanías..." aria-label="Buscar productos">
            <button class="btn-buscar" type="submit" title="Buscar" aria-label="Buscar productos">
                <i class="fas fa-search"></i>
            </button>

        </form>

        <div class="nav-icons">

            {{-- BOTÓN DE INICIO DE SESIÓN --}}

            @if ($esArtesano)

                <a href="{{ route('perfil-artesano') }}"
                    class="btn-cuenta"
                    title="Mi perfil de artesano">

                    <i class="fa-solid fa-user"></i>
                    <span>Mi perfil</span>

                </a>

            @elseif ($esCliente)

                <a href="{{ route('mi-perfil') }}"
                    class="btn-cuenta"
                    title="Mi perfil">

                    <i class="fa-solid fa-user"></i>
                    <span>Mi cuenta</span>

                </a>

            @else

                <a href="{{ route('acceso') }}"
                    class="btn-cuenta"
                    title="Iniciar sesión"
                    data-abrir-acceso>

                    <i class="fa-solid fa-user"></i>
                    <span>Iniciar sesión</span>

                </a>

            @endif

            {{-- NOTIFICACIONES --}}

            <a href="{{ route('notificaciones') }}"
                title="Notificaciones"
                class="campana-icono">

                <i class="fa-solid fa-bell"></i>

                @php($pendientes = App\Support\Notificaciones::pendientes())

                @if ($pendientes > 0)
                    <span class="contador-notificaciones">
                        {{ $pendientes }}
                    </span>
                @endif

            </a>

            {{-- CARRITO --}}

            <a href="{{ route('carrito') }}"
                title="Carrito de compras"
                class="carrito-icono">

                <i class="fa-solid fa-cart-shopping"></i>

                @if (session('carrito') && array_sum(session('carrito')) > 0)

                    <span class="contador-carrito">
                        {{ array_sum(session('carrito')) }}
                    </span>

                @endif

            </a>

            {{-- MENÚ DESPLEGABLE --}}

            <div class="menu-container">

                <a href="#"
                    data-turbo="false"
                    class="btn-menu"
                    title="Menú">

                    <i class="fa-solid fa-bars"></i>

                </a>

                <div class="menu-lateral">

                    {{-- OPCIONES GENERALES --}}

                    <a href="{{ route('categorias') }}">
                        Catálogo
                    </a>

                    <a href="{{ route('blog') }}">
                        Blog/Historias
                    </a>

                    <a href="{{ route('contacto') }}">
                        Contacto y soporte
                    </a>

                    <a href="{{ route('sobre-nosotros') }}">
                        Nosotros
                    </a>

                    {{-- OPCIONES DE USUARIO --}}

                    @if ($autenticado)

                        <div class="menu-usuario">

                            <span class="menu-usuario-nombre">

                                <i class="fa-solid fa-circle-user"></i>

                                {{ $usuarioActual['nombre'] }}

                            </span>

                    <div class="menu-usuario">

    <div class="menu-cuenta-info">

        <div class="menu-cuenta-avatar">
            <i class="fa-solid fa-user"></i>
        </div>

        <div class="menu-cuenta-datos">

            <span class="menu-usuario-nombre">
                {{ $usuarioActual['nombre'] }}
            </span>

            <span class="menu-usuario-rol">

                <i class="fa-solid {{ $esArtesano ? 'fa-palette' : 'fa-bag-shopping' }}"></i>

                {{ $esArtesano ? 'Artesano' : 'Cliente' }}

            </span>

        </div>

    </div>

    {{-- PERFIL DEL ARTESANO --}}

    @if ($esArtesano)

        <a href="{{ route('perfil-artesano') }}"
           class="menu-perfil-link">

            <i class="fa-solid fa-user"></i>

            <span>Mi perfil de artesano</span>

            <i class="fa-solid fa-chevron-right menu-flecha"></i>

        </a>

    @endif

    {{-- PERFIL DEL CLIENTE --}}

    @if ($esCliente)

        <a href="{{ route('mi-perfil') }}"
           class="menu-perfil-link">

            <i class="fa-solid fa-user"></i>

            <span>Mi perfil</span>

            <i class="fa-solid fa-chevron-right menu-flecha"></i>

        </a>

    @endif

    {{-- CERRAR SESION --}}

    <form action="{{ route('salir') }}"
          method="POST">

        @csrf

        <button type="submit" class="menu-cerrar-sesion">

            <i class="fa-solid fa-right-from-bracket"></i>

            Cerrar sesión

        </button>

    </form>

</div>

                    @else

                        <a href="{{ route('acceso') }}" data-abrir-acceso>
                            Iniciar sesión
                        </a>

                        <a href="{{ route('registro') }}">
                            Crear cuenta
                        </a>

                    @endif

                </div>

            </div>

        </div>

    </nav>
</header>
