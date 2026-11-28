<article class="perfil-card pedido">
    <div class="pedido__identidad">
        <i class="fa-solid fa-box pedidos__icono" aria-hidden="true"></i>
        <div>
            <span>Referencia</span>
            <h2>{{ $referencia }}</h2>
        </div>
    </div>

    <dl class="pedido__datos">
        @isset($fecha)
            <div>
                <dt>Fecha de compra</dt>
                <dd><time datetime="{{ $fecha->toIso8601String() }}">{{ $fecha->format('d/m/Y H:i') }}</time></dd>
            </div>
        @endisset
        <div>
            <dt>Estado del pago</dt>
            <dd>
                <span @class(['pedido__estado', 'pedido__estado--aprobado' => $estado === 'aprobado'])>
                    @if ($estado === 'aprobado')
                        <i class="fa-solid fa-circle-check" aria-hidden="true"></i> Pago simulado aprobado
                    @else
                        {{ ucfirst($estado) }}
                    @endif
                </span>
            </dd>
        </div>
        <div>
            <dt>Total</dt>
            <dd class="pedido__total">$ {{ number_format($total, 0, ',', '.') }} COP</dd>
        </div>
    </dl>

    @isset($confirmacion)
        <a class="perfil-btn perfil-btn--claro" href="{{ $confirmacion }}">Ver confirmación</a>
    @endisset
    @isset($detalle)
        <a class="perfil-btn perfil-btn--claro" href="{{ $detalle }}">Ver detalle del pedido</a>
    @endisset
</article>
