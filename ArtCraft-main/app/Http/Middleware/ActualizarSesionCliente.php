<?php

namespace App\Http\Middleware;

use App\Services\ClienteSesion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActualizarSesionCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET')
            && ! $request->is('admin', 'admin/*', 'api/*', 'perfilartesano', 'subirproducto')
            && $request->session()->get('usuario.rol') === 'cliente') {
            app(ClienteSesion::class)->usuario($request);
        }

        return $next($request);
    }
}
