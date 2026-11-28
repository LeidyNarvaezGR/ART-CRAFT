<?php

namespace App\Http\Middleware;

use App\Services\ClienteSesion;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AutenticarCliente
{
    public function __construct(private ClienteSesion $sesion)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $this->sesion->usuario($request);

        if ($usuario === null) {
            $rol = Auth::user()?->rol ?? $request->session()->get('usuario.rol');

            if (in_array($rol, ['admin', 'artesano'], true)) {
                if ($request->isMethod('GET') && ! $request->expectsJson()) {
                    return redirect()->route($rol === 'admin' ? 'admin.dashboard' : 'perfil-artesano');
                }

                abort(403);
            }

            abort_if($request->expectsJson(), 401);

            return redirect()->route('cliente.acceso');
        }

        $request->attributes->set('cliente', $usuario);

        $respuesta = $next($request);
        $respuesta->headers->set('Cache-Control', 'private, no-store');

        return $respuesta;
    }
}
