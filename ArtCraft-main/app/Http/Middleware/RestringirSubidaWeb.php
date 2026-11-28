<?php

namespace App\Http\Middleware;

use App\Services\ClienteSesion;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestringirSubidaWeb
{
    public function handle(Request $request, Closure $next): Response
    {
        $rol = $request->session()->get('usuario.rol');

        if (app(ClienteSesion::class)->artesanoActivo($request)) {
            return $next($request);
        }

        abort_if($rol === 'cliente' || $request->user() !== null, 403);
        abort_if($request->expectsJson(), 401);

        return redirect()->route('acceso', ['tipo' => 'artesano'])
            ->with('mensaje', 'Inicia sesión como artesano para subir productos.');
    }
}
