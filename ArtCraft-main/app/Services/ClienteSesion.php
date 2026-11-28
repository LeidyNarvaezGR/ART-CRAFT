<?php

namespace App\Services;

use App\Models\User;
use App\Support\Notificaciones;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClienteSesion
{
    public readonly SessionGuard $guard;
    public readonly SessionGuard $guardiaArtesano;

    public function __construct()
    {
        $this->guard = Auth::guard('cliente');
        $this->guardiaArtesano = Auth::guard('artesano');
    }

    public function usuario(Request $request): ?User
    {
        $usuario = $this->guard->user();

        if ($usuario === null) {
            if ($request->session()->has('cliente_clave') || $request->session()->get('usuario.rol') === 'cliente') {
                $this->cerrar($request);
            }

            return null;
        }

        $firma = $request->session()->get('cliente_clave');

        if ($usuario->rol !== 'cliente' || $usuario->bloqueado || ! is_string($firma) || ! hash_equals($firma, $this->firma($usuario))) {
            $this->cerrar($request);

            return null;
        }

        return $usuario;
    }

    public function iniciar(Request $request, User $usuario): void
    {
        $this->guard->login($usuario);
        $this->activar($request, $usuario);
    }

    public function activar(Request $request, User $usuario): void
    {
        if ($request->session()->get('usuario.rol') === 'artesano') {
            $request->session()->put('artesano_sesion_anterior', $request->session()->get('usuario'));
        }

        CarritoSesion::activar($request->session(), $usuario->id);
        $this->limpiarCliente($request);
        $this->actualizar($request, $usuario);
    }

    public function actualizar(Request $request, User $usuario): void
    {
        $request->session()->put('cliente_clave', $this->firma($usuario));

        if ($request->session()->get('usuario.rol') !== 'artesano') {
            $request->session()->put('usuario', [
                'nombre' => $usuario->name,
                'email' => $usuario->email,
                'rol' => 'cliente',
            ]);
        }
    }

    public function cambiarAArtesano(Request $request): void
    {
        $request->session()->forget('artesano_sesion_anterior');

        if ($request->session()->get('usuario.rol') === 'cliente') {
            $this->limpiarCliente($request);
        }
    }

    public function artesanoActivo(Request $request): ?User
    {
        $artesano = $this->guardiaArtesano->user();

        return $artesano?->rol === 'artesano'
            && ! $artesano->bloqueado
            && $request->session()->get('usuario.rol') === 'artesano'
            && $request->session()->get('usuario.id') === $artesano->getKey()
            ? $artesano
            : null;
    }

    public function cerrarProyeccionArtesano(Request $request): void
    {
        $request->session()->forget(['usuario', 'artesano_sesion_anterior']);
        Notificaciones::limpiar();

        if ($cliente = $this->usuario($request)) {
            $this->actualizar($request, $cliente);
        }
    }

    public function cerrar(Request $request): void
    {
        CarritoSesion::separar($request->session());
        $this->guard->logoutCurrentDevice();
        $request->session()->forget('cliente_clave');

        $artesano = $request->session()->pull('artesano_sesion_anterior');

        if ($request->session()->get('usuario.rol') === 'cliente') {
            $this->limpiarCliente($request);

            $identidad = $this->guardiaArtesano->user();

            if (is_array($artesano)
                && $identidad?->rol === 'artesano'
                && ! $identidad->bloqueado
                && ($artesano['id'] ?? null) === $identidad->getKey()) {
                $request->session()->put('usuario', $artesano);
            }
        }

        $request->session()->regenerate(true);
    }

    private function limpiarCliente(Request $request): void
    {
        $request->session()->forget([
            'usuario', 'notificaciones', 'notificaciones_leidas', 'orden_reciente',
            'intento_compra', 'intento_compra_firma', 'resumen_checkout',
        ]);
    }

    private function firma(User $usuario): string
    {
        return hash('sha256', $usuario->getAuthPassword());
    }
}
