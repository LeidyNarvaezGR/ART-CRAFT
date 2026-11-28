<?php

namespace App\Http\Middleware;

use App\Services\ClienteSesion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ActualizarSesionCliente
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && ! $request->is('admin', 'admin/*', 'api/*')) {
            $rol = $request->session()->get('usuario.rol');
            $sesion = app(ClienteSesion::class);

            if ($rol === 'cliente') {
                $sesion->usuario($request);
            }

            if ($rol === 'artesano' && ! $sesion->artesanoActivo($request)) {
                Auth::guard('artesano')->logoutCurrentDevice();
                $sesion->cerrarProyeccionArtesano($request);
                $request->session()->regenerate(true);
            }
        }

        return $next($request);
    }
}
