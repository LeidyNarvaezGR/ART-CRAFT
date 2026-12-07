
@extends('layouts.app')

@section('titulo', 'Pagar')

@push('estilos')
<link rel="stylesheet" href="{{ asset('css/pagar.css') }}?v={{ filemtime(public_path('css/pagar.css')) }}">
<style>
    .simulador-banner { background:#5a1807; color:#fff8ee; padding:18px; border-radius:10px; margin-bottom:16px; }
    .simulador-banner strong { display:block; font-size:21px; margin-bottom:6px; }
    .simulador-banner small { color:#f4d6b8; }
    .nota-pago-prueba { font-size:13px; line-height:1.5; color:#6e4933; margin:12px 0; }
    .estado-pago:not([hidden]) { margin-top:12px; padding:12px; border-radius:8px; }
    .estado-pago.error { background:#fde8e8; color:#991b1b; }
    .estado-pago.exito { background:#eaf4df; color:#35651c; }
    .pay-btn:disabled { opacity:.6; cursor:not-allowed; }
</style>
@endpush

@section('contenido')
<main class="pago-pagina">

    <header class="pago-cabecera">
        <h1>Finalizar compra</h1>
        <p>Revisa tus datos y confirma tu pedido.</p>
    </header>

    @if (session('mensaje'))
        <p class="alerta alerta-exito pago-alerta">
            {{ session('mensaje') }}
        </p>
    @endif

    <div class="checkout-container">

        <section class="billing-details">
            <h2>Detalles de facturación</h2>

            <div class="campos">

                <div class="campo">
                    <label for="pago-nombre">Nombre completo *</label>
                    <input id="pago-nombre" type="text"
                           value="{{ $cliente->name }}"
                           placeholder="Nombre y apellidos"
                           autocomplete="name" required>
                </div>

                <div class="campo">
                    <label for="pago-email">Correo electrónico *</label>
                    <input id="pago-email" type="email"
                           value="{{ $cliente->email }}"
                           placeholder="tuemail@ejemplo.com"
                           autocomplete="email" required>
                </div>

                <div class="campo">
                    <label for="pago-telefono">Teléfono *</label>
                    <input id="pago-telefono" type="tel"
                           placeholder="3001234567"
                           autocomplete="tel" required>
                </div>

                <div class="campo campo-ancho">
                    <label for="pago-direccion">Dirección *</label>
                    <input id="pago-direccion" type="text"
                           placeholder="Dirección de entrega"
                           autocomplete="street-address" required>
                </div>

                <div class="campo">
                    <label for="pago-ciudad">Ciudad *</label>
                    <input id="pago-ciudad" type="text"
                           placeholder="Ciudad"
                           autocomplete="address-level2" required>
                </div>

            </div>
        </section>

        <section class="order-summary">

            <h2>Tu pedido</h2>

            <table>
                <tr>
                    <th>Producto</th>
                    <th>Cant.</th>
                    <th>Subtotal</th>
                </tr>

                @forelse ($filas as $fila)
                    <tr>
                        <td>{{ $fila['producto']->nombre }}</td>
                        <td>{{ $fila['cantidad'] }}</td>
                        <td>
                            $ {{ number_format($fila['total'], 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3">
                            No has agregado productos todavía.
                        </td>
                    </tr>
                @endforelse

                <tr>
                    <td>Subtotal</td>
                    <td></td>
                    <td>$ {{ number_format($subtotal, 0, ',', '.') }}</td>
                </tr>

                <tr>
                    <td>Envío</td>
                    <td></td>
                    <td>$ {{ number_format($envio, 0, ',', '.') }}</td>
                </tr>
            </table>

            <p class="total">
                Total a pagar:
                <strong>
                    $ {{ number_format($total, 0, ',', '.') }}
                </strong>
            </p>

            <div class="payment-methods">

                <div class="simulador-banner">
                    <strong><i class="fa-solid fa-shield-halved"></i> ART CRAFT PAY</strong>
                    <small>Métodos de pago · COP</small>
                </div>
                <h3>Método de pago</h3>

                <p>Selecciona tu método de pago.</p>

                <input type="radio"
                       name="metodo-pago"
                       id="tab-tarjeta"
                       value="tarjeta"
                       checked>

                <input type="radio"
                       name="metodo-pago"
                       id="tab-transferencia"
                       value="nequi">

                <input type="radio"
                       name="metodo-pago"
                       id="tab-contraentrega"
                       value="pse">

                <div class="tabs">

                    <label for="tab-tarjeta"
                           class="tab-label label-tarjeta">
                        Tarjeta
                    </label>

                    <label for="tab-transferencia"
                           class="tab-label label-transferencia">
                        Nequi
                    </label>

                    <label for="tab-contraentrega"
                           class="tab-label label-contraentrega">
                        PSE
                    </label>

                </div>

                <div class="payment-content">

                    <div class="payment-section seccion-tarjeta">
                        <p>
                            <i class="fa-solid fa-credit-card"></i>
                            Tarjeta de crédito o débito.
                        </p>
                        
                    </div>

                    <div class="payment-section seccion-transferencia">
                        <p>
                            <i class="fa-solid fa-mobile-screen"></i>
                            Método Nequi.
                        </p>
                        
                    </div>

                    <div class="payment-section seccion-contraentrega">
                        <p>
                            <i class="fa-solid fa-building-columns"></i>
                            Método PSE.
                        </p>
                        
                    </div>

                </div>

                <p class="nota-pago-prueba">
                    <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                    Ambiente de prueba · Sin cobros reales. No ingreses datos bancarios.
                </p>

                <button id="btn-pagar"
                        class="pay-btn"
                        type="button">
                    Pagar ahora
                </button>

                <div id="estado-pago"
                     class="estado-pago"
                     hidden></div>

            </div>
        </section>
    </div>

    <p class="pago-volver">
        <a href="{{ route('carrito') }}">
            <i class="fa-solid fa-arrow-left"></i>
            Volver al carrito
        </a>
    </p>

</main>
@endsection

@push('scripts')
<script>
(function () {

    const btnPagar = document.getElementById('btn-pagar');
    const estadoPago = document.getElementById('estado-pago');

    const mostrarEstado = (texto, tipo) => {
        estadoPago.hidden = false;
        estadoPago.className = 'estado-pago ' + (tipo || '');
        estadoPago.textContent = texto;
    };

    btnPagar.addEventListener('click', async function () {

        const nombre = document.getElementById('pago-nombre').value.trim();
        const email = document.getElementById('pago-email').value.trim();
        const telefono = document.getElementById('pago-telefono').value.trim();
        const direccion = document.getElementById('pago-direccion').value.trim();
        const ciudad = document.getElementById('pago-ciudad').value.trim();

        const metodo = document.querySelector(
            'input[name="metodo-pago"]:checked'
        ).value;

        // Resultado fijo para el entorno de demostración académica.
        const escenario = 'aprobado';
        if (!nombre || !email || !telefono || !direccion || !ciudad ||
            !document.getElementById('pago-email').checkValidity()) {
            mostrarEstado(
                'Por favor completa todos los campos.',
                'error'
            );
            return;
        }

        btnPagar.disabled = true;
        btnPagar.textContent = 'Procesando pedido...';

        try {

            const respuesta = await fetch(
                '{{ route('pago.crear') }}',
                {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        nombre,
                        email,
                        telefono,
                        direccion,
                        ciudad,
                        metodo_pago: metodo,
                        escenario: escenario
                    })
                }
            );

            const datos = await respuesta.json();

            if (!respuesta.ok || !datos.ok) {
                mostrarEstado(
                    datos.error || datos.message ||
                    'No se pudo crear el pedido.',
                    'error'
                );
                return;
            }

            if (!datos.redirect || !['aprobado', 'rechazado', 'pendiente'].includes(datos.estado)) {
                mostrarEstado('No se recibió un resultado válido.', 'error');
                return;
            }
            mostrarEstado('Resultado registrado. Abriendo comprobante...', 'exito');
            window.location.href = datos.redirect;
            return;

        } catch (error) {

            console.error(error);

            mostrarEstado(
                'No se pudo conectar con el servidor.',
                'error'
            );

        } finally {

            btnPagar.disabled = false;
            btnPagar.textContent = 'Pagar ahora';

        }

    });

})();
</script>
@endpush
