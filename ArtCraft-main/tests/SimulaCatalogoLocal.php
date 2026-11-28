<?php

namespace Tests;

use App\Models\Producto;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

trait SimulaCatalogoLocal
{
    protected function simularCatalogoLocal(): void
    {
        config(['services.artcraft_api.url' => 'http://127.0.0.1:8001/api']);
        Http::preventStrayRequests();

        Http::fake([
            'http://127.0.0.1:8001/api/catalogo*' => function (Request $request) {
                parse_str(parse_url($request->url(), PHP_URL_QUERY) ?? '', $filtros);

                return Http::response(Producto::orderBy('id')
                    ->when($filtros['categoria'] ?? null, fn ($query, $categoria) => $query->deCategoria($categoria))
                    ->get()
                    ->map(fn (Producto $producto) => $producto->only([
                        'id', 'nombre', 'descripcion', 'categoria', 'precio', 'destacado',
                    ]) + [
                        'imagen' => $producto->imagen_url,
                        'url' => 'http://127.0.0.1:8001/mostrarproducto/'.$producto->id,
                    ])->all());
            },
        ]);
    }
}
