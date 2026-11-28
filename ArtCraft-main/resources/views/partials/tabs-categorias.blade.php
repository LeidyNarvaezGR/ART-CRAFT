<nav class="tabs" aria-label="Categorías de productos">
    <a class="tab-categoria {{ $categoriaActual === null ? 'active' : '' }}"
        @if ($categoriaActual === null) aria-current="page" @endif href="{{ $urlTodas }}">Todas</a>
    @foreach ($tabs as $nombre => $url)
        <a class="tab-categoria {{ $categoriaActual === $nombre ? 'active' : '' }}"
            @if ($categoriaActual === $nombre) aria-current="page" @endif href="{{ $url }}">{{ $nombre }}</a>
    @endforeach
</nav>
