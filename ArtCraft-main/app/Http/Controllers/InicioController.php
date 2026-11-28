<?php

namespace App\Http\Controllers;

use App\Services\CatalogoWeb;
use App\Support\Notificaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InicioController extends Controller
{
    public function index(CatalogoWeb $catalogo): View
    {
        $datos = $catalogo->consultar();
        $productos = $catalogo->productos($datos ?? []);

        return view('inicio', [
            'productos' => $productos,
            'destacados' => $productos->where('destacado', true)->values(),
            'categorias' => $productos->pluck('categoria')->unique()->values(),
            'catalogoDisponible' => $datos !== null,
            'notificacionesPendientes' => Notificaciones::pendientes(),
            'urls' => [
                'base' => rtrim(asset(''), '/'),
                'inicio' => route('inicio'),
                'categorias' => route('categorias'),
                'busqueda' => route('busqueda'),
                'apiCatalogo' => route('api.catalogo'),
                'carrito' => route('carrito'),
                'carritoAgregar' => route('carrito.agregar'),
                'perfil' => route('perfil-artesano'),
                'miPerfil' => route('mi-perfil'),
                'subirProducto' => route('subir-producto'),
                'blog' => route('blog'),
                'contacto' => route('contacto'),
                'nosotros' => route('sobre-nosotros'),
                'notificaciones' => route('notificaciones'),
                'acceso' => route('acceso'),
                'salir' => route('salir'),
                'autenticado' => session()->has('usuario'),
                'usuario' => session('usuario.nombre'),
                'rol' => session('usuario.rol', 'cliente'),
            ],
        ]);
    }

    public function catalogo(Request $request, CatalogoWeb $catalogo): JsonResponse
    {
        $datos = $request->validate(['categoria' => ['nullable', 'string', 'max:100']]);
        $productos = $catalogo->consultar($datos['categoria'] ?? null);

        return $productos === null
            ? response()->json(['message' => 'El catálogo no está disponible en este momento.'], 503)
            : response()->json($productos);
    }
}
