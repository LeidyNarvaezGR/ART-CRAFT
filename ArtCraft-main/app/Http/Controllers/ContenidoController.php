<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\CatalogoWeb;

class ContenidoController extends Controller
{
    private const CORREO_SOPORTE = 'artcraft@gmail.com';

    private const TEMAS_CONTACTO = [
        'producto' => 'Consulta sobre un producto',
        'pedido' => 'Ayuda con un pedido',
        'cuenta' => 'Acceso a mi cuenta',
        'otro' => 'Otro tema',
    ];

    public function blog(CatalogoWeb $catalogo): View
{
    $datos = $catalogo->consultar();

    $productos = $catalogo->productos($datos ?? []);

    return view('blog', [
        'productos' => $productos,
        'catalogoDisponible' => $datos !== null,
    ]);
}

    public function contacto(): View
    {
        return view('contacto', [
            'correoSoporte' => self::CORREO_SOPORTE,
            'temasContacto' => self::TEMAS_CONTACTO,
        ]);
    }

    public function sobreNosotros(): View
    {
        return view('sobre-nosotros');
    }

    public function enviarMensaje(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'tema' => ['nullable', 'string', Rule::in(array_keys(self::TEMAS_CONTACTO))],
            'mensaje' => 'required|string|max:1000',
        ]);

        $tema = self::TEMAS_CONTACTO[$datos['tema'] ?? 'otro'];
        $cuerpo = "Nombre: {$datos['nombre']}\r\nCorreo de respuesta: {$datos['email']}\r\n\r\n{$datos['mensaje']}";
        $borrador = 'mailto:'.self::CORREO_SOPORTE.'?'.http_build_query([
            'subject' => 'ART-CRAFT · '.$tema,
            'body' => $cuerpo,
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->route('contacto')
            ->withInput($datos)
            ->with('borrador_contacto', $borrador);
    }
}
