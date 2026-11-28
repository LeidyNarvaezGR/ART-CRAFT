<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CatalogoWeb
{
    public const RUTAS_CATEGORIA = [
        'Mochilas' => 'categorias',
        'Bisutería' => 'bisuteria',
        'Cerámica' => 'ceramica',
        'Máscaras' => 'mascaras',
    ];

    public const RUTAS_DETALLE = [
        'Bisutería' => 'mostrar-bisuteria',
        'Cerámica' => 'mostrar-ceramica',
        'Máscaras' => 'mostrar-mascaras',
    ];

    public function consultar(?string $categoria = null): ?array
    {
        try {
            $datos = Http::acceptJson()
                ->connectTimeout(2)
                ->timeout(5)
                ->get(rtrim(config('services.artcraft_api.url'), '/').'/catalogo', $categoria === null ? [] : ['categoria' => $categoria])
                ->throw()
                ->json();
        } catch (ConnectionException|RequestException) {
            return null;
        }

        return $this->lista($datos) === null ? null : $datos;
    }

    public function productos(array $datos): Collection
    {
        return collect($this->lista($datos))
            ->map(function (array $producto) {
                $id = (int) $producto['id'];
                $categoria = $producto['categoria'];
                $imagen = $producto['imagen'] ?? null;

                return (object) [
                    'id' => $id,
                    'nombre' => $producto['nombre'],
                    'descripcion' => $producto['descripcion'] ?? '',
                    'categoria' => $categoria,
                    'precio' => (int) $producto['precio'],
                    'imagen' => $this->imagen($imagen),
                    'url' => route(self::RUTAS_DETALLE[$categoria] ?? 'mostrar-producto', $id),
                    'destacado' => ($producto['destacado'] ?? false) === true,
                ];
            })
            ->values();
    }

    public function urlCategoria(string $categoria, array $filtros = []): string
    {
        $ruta = self::RUTAS_CATEGORIA[$categoria] ?? 'categorias';

        return route(
            $ruta,
            $ruta === 'categorias' ? ['categoria' => $categoria] + $filtros : $filtros,
        );
    }

    public function buscar(Collection $productos, string $busqueda): Collection
    {
        $terminos = preg_split('/\s+/', Str::lower(Str::ascii($busqueda)), -1, PREG_SPLIT_NO_EMPTY);

        return $productos->filter(function ($producto) use ($terminos) {
            $contenido = Str::lower(Str::ascii($producto->nombre.' '.$producto->descripcion.' '.$producto->categoria));

            foreach ($terminos as $termino) {
                $variantes = [$termino];

                if (strlen($termino) > 3 && str_ends_with($termino, 's')) {
                    $variantes[] = substr($termino, 0, -1);
                }

                if (strlen($termino) > 3 && str_ends_with($termino, 'es')) {
                    $variantes[] = substr($termino, 0, -2);
                }

                if (! Str::contains($contenido, $variantes)) {
                    return false;
                }
            }

            return true;
        })->values();
    }

    private function lista(mixed $datos): ?array
    {
        if (! is_array($datos)) {
            return null;
        }

        $lista = $datos['data'] ?? $datos['productos'] ?? $datos;

        if (! is_array($lista) || ! array_is_list($lista)) {
            return null;
        }

        foreach ($lista as $producto) {
            if (
                ! is_array($producto)
                || ! filter_var($producto['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                || ! is_string($producto['nombre'] ?? null)
                || ! is_string($producto['categoria'] ?? null)
                || ! is_string($producto['descripcion'] ?? '')
                || filter_var($producto['precio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false
            ) {
                return null;
            }
        }

        return $lista;
    }

    private function imagen(mixed $imagen): string
    {
        if (is_string($imagen) && preg_match('~^https?://~i', $imagen) && filter_var($imagen, FILTER_VALIDATE_URL)) {
            return $imagen;
        }

        if (is_string($imagen) && basename($imagen) === $imagen && is_file(public_path('imagenes/'.$imagen))) {
            return asset('imagenes/'.$imagen);
        }

        return asset('imagenes/sin-imagen.png');
    }
}
