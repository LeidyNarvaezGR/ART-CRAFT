<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;

class CarritoSesion
{
    public const MAXIMO = 99;

    public static function activar(Session $sesion, int $cliente): void
    {
        if ($sesion->get('carrito_cliente') === $cliente) {
            return;
        }

        self::separar($sesion);
        $invitado = $sesion->pull('carrito', []);
        $carrito = $sesion->pull('carritos_cliente.'.$cliente, []);

        foreach ($invitado as $id => $cantidad) {
            $carrito[$id] = min(self::MAXIMO, ($carrito[$id] ?? 0) + $cantidad);
        }

        $sesion->put(['carrito' => $carrito, 'carrito_cliente' => $cliente]);
    }

    public static function separar(Session $sesion): void
    {
        $cliente = $sesion->pull('carrito_cliente');

        if ($cliente !== null) {
            $sesion->put('carritos_cliente.'.$cliente, $sesion->pull('carrito', []));
        }
    }
}
