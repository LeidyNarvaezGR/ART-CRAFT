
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
