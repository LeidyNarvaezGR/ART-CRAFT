<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ClienteSesion;
use App\Support\DatosCliente;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ClienteAuthController extends Controller
{
    public function acceso(Request $request, ClienteSesion $sesion): View|RedirectResponse
    {
        return $sesion->usuario($request)
            ? redirect()->route('mi-perfil')
            : view('cliente.acceso');
    }

    public function registro(Request $request, ClienteSesion $sesion): View|RedirectResponse
    {
        return $sesion->usuario($request)
            ? redirect()->route('mi-perfil')
            : view('cliente.registro');
    }

    public function login(Request $request, ClienteSesion $sesion): RedirectResponse|JsonResponse
    {
        DatosCliente::normalizarCorreo($request, 'usuario');
        $datos = $request->validate([
            'usuario' => ['required', 'string', 'email', 'max:255'],
            'password' => DatosCliente::reglasClaveActual(),
            'tipo' => ['sometimes', 'in:cliente'],
            'rol' => ['prohibited'],
        ]);

        $clave = 'cliente-acceso:'.hash('sha256', $datos['usuario'].'|'.$request->ip());
        $ip = 'cliente-acceso-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($ip, 30) || RateLimiter::tooManyAttempts($clave, 5)) {
            throw ValidationException::withMessages([
                'usuario' => 'Demasiados intentos. Inténtalo de nuevo en '.max(RateLimiter::availableIn($clave), RateLimiter::availableIn($ip)).' segundos.',
            ])->status(429);
        }

        RateLimiter::hit($ip, 60);

        $credenciales = [
            'email' => $datos['usuario'],
            'password' => $datos['password'],
            'rol' => 'cliente',
            'bloqueado' => false,
        ];

        if (! $sesion->guard->attempt($credenciales)) {
            RateLimiter::hit($clave, 60);
            throw ValidationException::withMessages(['usuario' => 'El correo o la contraseña son incorrectos.']);
        }

        RateLimiter::clear($clave);
        $sesion->activar($request, $sesion->guard->user());

        return $this->exito($request, 'Sesión iniciada correctamente.');
    }

    public function registrar(Request $request, ClienteSesion $sesion): RedirectResponse|JsonResponse
    {
        $ip = 'cliente-registro-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($ip, 10)) {
            throw ValidationException::withMessages([
                'email' => 'Demasiados intentos de registro. Inténtalo de nuevo en unos minutos.',
            ])->status(429);
        }

        RateLimiter::hit($ip, 60);
        DatosCliente::normalizarCorreo($request, 'email');
        $datos = $request->validate([
            'nombre' => DatosCliente::reglasNombre(),
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => DatosCliente::reglasClaveNueva(),
            'tipo' => ['sometimes', 'in:cliente'],
            'rol' => ['prohibited'],
        ]);

        try {
            $usuario = User::create([
                'name' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => $datos['password'],
                'rol' => 'cliente',
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ese correo electrónico ya está registrado.']);
        }

        $sesion->iniciar($request, $usuario);

        return $this->exito($request, 'Tu cuenta de cliente quedó creada.');
    }

    public function salir(Request $request, ClienteSesion $sesion): RedirectResponse
    {
        $sesion->cerrar($request);

        return redirect()->route('cliente.acceso')->with('mensaje', 'Sesión cerrada.');
    }

    private function exito(Request $request, string $mensaje): JsonResponse|RedirectResponse
    {
        $request->session()->flash('mensaje', $mensaje);

        return $request->expectsJson()
            ? response()->json([
                'ok' => true,
                'rol' => 'cliente',
                'redirect' => route('mi-perfil'),
                'csrf_token' => $request->session()->token(),
            ])
            : redirect()->route('mi-perfil');
    }
}
