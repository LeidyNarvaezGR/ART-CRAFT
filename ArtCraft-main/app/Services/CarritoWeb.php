<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CarritoWeb
{
    // Tarifa fija del checkout actual, expresada en pesos colombianos.
    private const ENVIO = 10000;

    public function __construct(private CatalogoWeb $catalogo, private ClienteSesion $clientes)
    {
    }

    public function items(Request $request): array
    {
        $sesion = $request->session();

        if ($sesion->has('carrito_cliente') && $this->clientes->usuario($request)?->id !== $sesion->get('carrito_cliente')) {
            CarritoSesion::separar($sesion);
        }

        return array_filter($sesion->get('carrito', []), static fn ($cantidad, $id) =>
            is_int($id) && $id > 0 && is_int($cantidad) && $cantidad >= 1 && $cantidad <= CarritoSesion::MAXIMO,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    public function productos(): ?Collection
    {
        $datos = $this->catalogo->consultar();

        return $datos === null ? null : $this->catalogo->productos($datos)->keyBy('id');
    }

    public function resumen(array $items): array
    {
        $productos = $items === [] ? collect() : $this->productos();
        $filas = [];
        $noDisponibles = [];
        $subtotal = 0;

        foreach ($productos === null ? [] : $items as $id => $cantidad) {
            $producto = $productos->get($id);

            if ($producto === null) {
                $noDisponibles[$id] = $cantidad;
                continue;
            }

            $total = $producto->precio * $cantidad;
            $subtotal += $total;
            $filas[] = ['producto' => $producto, 'cantidad' => $cantidad, 'total' => $total];
        }

        $envio = $filas === [] ? 0 : self::ENVIO;

        return [
            'filas' => $filas,
            'subtotal' => $subtotal,
            'envio' => $envio,
            'total' => $subtotal + $envio,
            'unidades' => array_sum($items),
            'noDisponibles' => $noDisponibles,
            'catalogoDisponible' => $productos !== null,
        ];
    }

    public function guardar(Request $request, array $items): void
    {
        $request->session()->put('carrito', $items);
    }
}
