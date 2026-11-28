<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DatosCliente
{
    public static function normalizarCorreo(Request $request, string $campo): void
    {
        $valor = $request->input($campo);

        if (is_string($valor)) {
            $request->merge([$campo => Str::lower(trim($valor))]);
        }
    }

    public static function reglasNombre(): array
    {
        return ['required', 'string', 'max:120', 'regex:/\p{L}/u'];
    }

    public static function reglasClaveActual(bool $requerida = true): array
    {
        return ['bail', $requerida ? 'required' : 'nullable', 'string', function ($campo, $valor, $fallar) {
            if (strlen($valor) > 72 || str_contains($valor, "\0")) {
                $fallar('La contraseña debe tener un máximo de 72 bytes y no puede contener caracteres nulos.');
            }
        }];
    }

    public static function reglasClaveNueva(): array
    {
        return [...self::reglasClaveActual(), 'min:8', 'confirmed'];
    }
}
