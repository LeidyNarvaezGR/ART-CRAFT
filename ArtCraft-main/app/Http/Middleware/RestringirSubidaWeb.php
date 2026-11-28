<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestringirSubidaWeb
{
    public function handle(Request $request, Closure $next): Response
    {
        $rol = $request->session()->get('usuario.rol');

        if ($rol === 'artesano') {
            return $next($request);
        }

        abort_if($rol !== null || $request->user() !== null, 403);
        abort_if($request->expectsJson(), 401);

        return redirect()->route('acceso', ['tipo' => 'artesano'])
            ->with('mensaje', 'Inicia sesión como artesano para subir productos.');
    }
}
