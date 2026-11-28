<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ClienteSesion;
use App\Support\DatosCliente;
use App\Support\Notificaciones;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function acceso(Request $request): View|RedirectResponse
    {
        return $request->query('tipo') === 'artesano'
            ? view('acceso')
            : redirect()->route('cliente.acceso');
    }

    public function registro(Request $request): View|RedirectResponse
    {
        return $request->query('tipo') === 'artesano'
            ? view('registro')
            : redirect()->route('cliente.registro');
    }

    public function login(
        Request $request,
        ClienteAuthController $cliente,
        ClienteSesion $sesion
    ): RedirectResponse|JsonResponse
    {
        if ($request->input('tipo') !== 'artesano') {
            return $cliente->login($request, $sesion);
        }

        DatosCliente::normalizarCorreo($request, 'usuario');

        $datos = $request->validate([
            'usuario' => ['required', 'email', 'max:255'],
            'password' => DatosCliente::reglasClaveActual(),
        ]);

        $guardia = $sesion->guardiaArtesano;

        if (!$guardia->attempt([
            'email' => $datos['usuario'],
            'password' => $datos['password'],
            'rol' => 'artesano',
            'bloqueado' => false,
        ])) {
            throw ValidationException::withMessages([
                'usuario' => 'El correo o la contraseña son incorrectos, o la cuenta no está disponible.',
            ]);
        }

        $usuario = $guardia->user();

        $sesion->cambiarAArtesano($request);

        $request->session()->regenerate();

        $request->session()->put('usuario', [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
            'foto_perfil' => $usuario->foto_perfil,
        ]);

        Notificaciones::registrar(
            'cuenta',
            'Sesión iniciada',
            'Bienvenido a Art Craft, '.$usuario->name.'.',
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
                'redirect' => route('perfil-artesano'),
                'csrf_token' => $request->session()->token(),
            ]);
        }

        return redirect()->route('perfil-artesano')->with(
            'mensaje',
            'Bienvenido artesano.'
        );
    }

    public function registrar(
        Request $request,
        ClienteAuthController $cliente,
        ClienteSesion $sesion
    ): RedirectResponse|JsonResponse
    {
        if ($request->input('tipo') !== 'artesano') {
            return $cliente->registrar($request, $sesion);
        }

        DatosCliente::normalizarCorreo($request, 'email');

        $datos = $request->validate([
            'nombre' => DatosCliente::reglasNombre(),
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email'
            ],
            'password' => [
                ...DatosCliente::reglasClaveActual(),
                'min:8'
            ],
        ]);

        try {
            $usuario = User::create([
                'name' => $datos['nombre'],
                'email' => $datos['email'],
                'password' => Hash::make($datos['password']),
                'rol' => 'artesano',
            ]);

        } catch (UniqueConstraintViolationException) {

            throw ValidationException::withMessages([
                'email' => 'Ese correo electrónico ya está registrado.',
            ]);
        }

        $sesion->guardiaArtesano->login($usuario);

        $sesion->cambiarAArtesano($request);

        $request->session()->regenerate();

        $request->session()->put('usuario', [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
            'foto_perfil' => $usuario->foto_perfil,
        ]);

        Notificaciones::registrar(
            'cuenta',
            'Cuenta creada',
            'Tu cuenta de Art Craft quedó lista, '.$usuario->name.'.',
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
                'redirect' => route('perfil-artesano'),
                'csrf_token' => $request->session()->token(),
            ], 201);
        }

        return redirect()->route('perfil-artesano')->with(
            'mensaje',
            'Cuenta de artesano creada correctamente.'
        );
    }

    public function salir(
        Request $request,
        ClienteAuthController $cliente,
        ClienteSesion $sesion
    ): RedirectResponse
    {
        if ($request->session()->get('usuario.rol') !== 'artesano') {
            return $cliente->salir($request, $sesion);
        }

        $sesion->guardiaArtesano->logoutCurrentDevice();

        $sesion->cerrarProyeccionArtesano($request);

        $request->session()->regenerate(true);

        return redirect()->route('inicio')->with(
            'mensaje',
            'Sesión cerrada.'
        );
    }
}
