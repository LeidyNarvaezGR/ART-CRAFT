@extends('layouts.app')

@section('titulo', 'Blog e historias')

@push('estilos')
<link rel="stylesheet" data-turbo-track="dynamic" href="{{ asset('css/blog-historia.css') }}?v={{ filemtime(public_path('css/blog-historia.css')) }}">
@endpush

@section('contenido')
<section class="banner">
    <h1>Artesanías Auténticas</h1>
    <img src="{{ asset('imagenes/blog.jpg') }}" class="imagen-banner" alt="Banner">
  </section>

  <h2 class="subtitulo">Descubre las artesanías más auténticas</h2>

  <section class="contenido">
    <div class="perfil">
      <img src="{{ asset('imagenes/perfilArtesano2.jpg') }}" alt="Perfil Artesano">
      <div class="info-perfil">
        <div class="encabezado">
          <h2>María Gómez</h2>
          <p>Maestra en cerámica con más ventas</p>
        </div>
        <h3>¡Más de 300 ventas!</h3>
        <a href="{{ route('perfil-artesano') }}"><button>Ver perfil</button></a>
      </div>
    </div>

    <div class="articulos">
      <h2>Artículos Recientes</h2>
      <div class="articulo">
        <img src="{{ asset('imagenes/Jarron.jpg') }}" alt="Jarrón">
        <p><a href="#historia-ceramica">La ruta de la cerámica ancestral</a></p>
      </div>
      <div class="articulo">
        <img src="{{ asset('imagenes/Olla.jpg') }}" alt="Olla">
        <p><a href="#historia-mercados">Mercados artesanales locales e internacionales</a></p>
      </div>
      <div class="articulo">
        <img src="{{ asset('imagenes/Mochila.jpg') }}" alt="" loading="lazy">
        <p><a href="#historia-mochilas">Qué mirar en una mochila artesanal</a></p>
      </div>
      <div class="articulo">
        <img src="{{ asset('imagenes/Bisuteria-1.jpg') }}" alt="" loading="lazy">
        <p><a href="#historia-bisuteria">Cómo cuidar tu bisutería artesanal</a></p>
      </div>
    </div>
  </section>

  <section class="blog-historias" aria-labelledby="titulo-historias">
    <h2 id="titulo-historias">Historias y guías de artesanía</h2>

    <div class="blog-historias__lista">
      <article class="blog-historia" id="historia-ceramica">
        <img src="{{ asset('imagenes/Jarron.jpg') }}" alt="Jarrón artesanal" loading="lazy">
        <div class="blog-historia__texto">
          <h3>La ruta de la cerámica ancestral</h3>
          <p>Antes de ser un jarrón o una olla, la pieza empieza con la arcilla. El trabajo pasa por el modelado, el secado y la cocción. En el acabado todavía se pueden apreciar detalles del proceso, como pequeñas variaciones en el borde o en la textura.</p>
          <p>Cuando escojas una pieza, pregunta si es decorativa o si puede usarse con alimentos. Si la ficha incluye instrucciones de cuidado, conviene revisarlas antes del primer uso.</p>
          <a href="{{ route('ceramica') }}">Explorar cerámica</a>
        </div>
      </article>

      <article class="blog-historia" id="historia-mercados">
        <img src="{{ asset('imagenes/Olla.jpg') }}" alt="Olla artesanal" loading="lazy">
        <div class="blog-historia__texto">
          <h3>Mercados artesanales locales e internacionales</h3>
          <p>En una feria local puedes ver el tamaño de una pieza y preguntar directamente cómo se hizo. En una tienda en línea, la ficha y las fotos cumplen parte de esa función. Busca medidas, materiales y detalles del acabado antes de elegir.</p>
          <p>Si compras desde otra ciudad o país, confirma los plazos, el empaque y las condiciones de devolución. Preguntar por el origen y el proceso de elaboración también te ayuda a conocer mejor lo que compras.</p>
          <a href="{{ route('categorias') }}">Explorar el catálogo</a>
        </div>
      </article>

      <article class="blog-historia" id="historia-mochilas">
        <img src="{{ asset('imagenes/Mochila.jpg') }}" alt="Mochila artesanal" loading="lazy">
        <div class="blog-historia__texto">
          <h3>Qué mirar en una mochila artesanal</h3>
          <p>Empieza por el uso que le darás. Para llevar un cuaderno o una botella, revisa el ancho de la abertura y la profundidad. Si planeas usarla a diario, fíjate también en el largo de la correa y en cómo está unida al cuerpo de la mochila.</p>
          <p>Las fotos de cerca permiten apreciar el tejido y comparar colores. Revisa las indicaciones de cuidado de cada pieza antes de lavarla, porque el material y los acabados pueden variar.</p>
          <a href="{{ route('categorias', ['categoria' => 'Mochilas']) }}">Explorar mochilas</a>
        </div>
      </article>

      <article class="blog-historia" id="historia-bisuteria">
        <img src="{{ asset('imagenes/Bisuteria-1.jpg') }}" alt="Pieza de bisutería artesanal" loading="lazy">
        <div class="blog-historia__texto">
          <h3>Cómo cuidar tu bisutería artesanal</h3>
          <p>Antes de limpiar una pieza, identifica si combina cuentas, hilos, madera o metal. Si desconoces el acabado, consulta las indicaciones del artesano antes de mojarla o aplicar un producto de limpieza.</p>
          <p>Guarda las piezas separadas para evitar enredos y roces. Al quitarte un collar o una pulsera, abre el broche sin tirar del hilo o de la cadena.</p>
          <a href="{{ route('bisuteria') }}">Explorar bisutería</a>
        </div>
      </article>
    </div>
  </section>
@endsection
