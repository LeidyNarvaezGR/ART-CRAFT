<?php

namespace App\Http\Controllers;

use App\Services\CatalogoWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CatalogoController extends Controller
{
    public function __construct(private CatalogoWeb $catalogo)
    {
    }

    public function categorias(Request $request): Response
    {
        return $this->listado($request, 'categorias');
    }

    public function bisuteria(Request $request): Response
    {
        return $this->listado($request, 'bisuteria', 'Bisutería');
    }

    public function ceramica(Request $request): Response
    {
        return $this->listado($request, 'ceramica', 'Cerámica');
    }

    public function mascaras(Request $request): Response
    {
        return $this->listado($request, 'mascaras', 'Máscaras');
    }

    public function busqueda(Request $request): Response
    {
        return $this->listado($request, 'busqueda');
    }

    public function mostrarProducto(string $producto): Response
    {
        return $this->detalle($producto, 'mostrar-producto');
    }

    public function mostrarBisuteria(string $producto): Response
    {
        return $this->detalle($producto, 'mostrar-bisuteria', 'Bisutería');
    }

    public function mostrarCeramica(string $producto): Response
    {
        return $this->detalle($producto, 'mostrar-ceramica', 'Cerámica');
    }

    public function mostrarMascaras(string $producto): Response
    {
        return $this->detalle($producto, 'mostrar-mascaras', 'Máscaras');
    }

    public function mostrarProductoPorDefecto(Request $request): RedirectResponse
    {
        $categoria = $request->route('categoria');
        $datos = $this->catalogo->consultar();
        $producto = $this->catalogo->productos($datos ?? [])->firstWhere('categoria', $categoria);

        return redirect()->to($producto?->url ?? $this->catalogo->urlCategoria($categoria));
    }

    private function listado(Request $request, string $vista, ?string $categoriaFija = null): Response
    {
        $filtros = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'categoria' => ['nullable', 'string', 'max:100'],
        ]);

        $categoria = $categoriaFija ?? ($filtros['categoria'] ?? null);
        $busqueda = trim($filtros['q'] ?? '');
        $datos = $this->catalogo->consultar();
        $productos = $this->catalogo->productos($datos ?? []);
        $categorias = collect(array_keys(CatalogoWeb::RUTAS_CATEGORIA))
            ->merge($productos->pluck('categoria'))->unique()->values();

        $consulta = $busqueda === '' ? [] : ['q' => $busqueda];
        $tabs = $categorias->mapWithKeys(fn (string $nombre) => [
            $nombre => $vista === 'busqueda'
                ? route('busqueda', ['categoria' => $nombre] + $consulta)
                : $this->catalogo->urlCategoria($nombre, $consulta),
        ]);

        return response()->view($vista, [
            'productos' => $this->catalogo->buscar(
                $categoria === null ? $productos : $productos->whereStrict('categoria', $categoria),
                $busqueda,
            ),
            'categoriaActual' => $categoria,
            'busqueda' => $busqueda,
            'tabs' => $tabs,
            'urlTodas' => route($vista === 'busqueda' ? 'busqueda' : 'categorias', $consulta),
            'catalogoDisponible' => $datos !== null,
        ], $datos === null ? 503 : 200);
    }

    private function detalle(string $id, string $vista, ?string $categoria = null): Response
    {
        abort_unless(filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]), 404);

        $datos = $this->catalogo->consultar();

        if ($datos === null) {
            return response()->view($vista, [
                'producto' => null,
                'urlVolver' => route('categorias'),
            ], 503);
        }

        $producto = $this->catalogo->productos($datos)->firstWhere('id', (int) $id);
        abort_unless($producto && ($categoria === null || $producto->categoria === $categoria), 404);

        return response()->view($vista, [
            'producto' => $producto,
            'urlVolver' => $this->catalogo->urlCategoria($producto->categoria),
        ]);
    }
}
