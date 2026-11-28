<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Notificaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function acceso(): View
    {
        return view('acceso');
    }

    public function registro(): View
    {
        return view('registro');
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'usuario' => ['required', 'string'],
            'password' => ['required', 'string'],
            'tipo' => ['nullable', 'in:cliente,artesano'],
        ]);

        $usuario = User::where('email', $datos['usuario'])->first();

        if (
            !$usuario ||
            !Hash::check($datos['password'], $usuario->password) ||
            !in_array($usuario->rol, ['cliente', 'artesano'], true) ||
            (isset($datos['tipo']) && $usuario->rol !== $datos['tipo'])
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'mensaje' => 'Credenciales incorrectas.',
                ], 422);
            }

            return back()->withErrors([
                'usuario' => 'Correo, contraseña o tipo de usuario incorrecto.',
            ])->withInput($request->only('usuario', 'tipo'));
        }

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

        $destino = $usuario->rol === 'artesano'
            ? route('perfil-artesano')
            : route('inicio');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
                'redirect' => $destino,
            ]);
        }

        return redirect($destino)->with(
            'mensaje',
            'Sesión iniciada correctamente.'
        );
    }

    public function registrar(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'tipo' => ['nullable', 'in:cliente,artesano'],
        ]);

        $rol = $datos['tipo'] ?? 'cliente';

        $usuario = User::create([
            'name' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'rol' => $rol,
        ]);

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

        $destino = $usuario->rol === 'artesano'
            ? route('perfil-artesano')
            : route('inicio');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
                'redirect' => $destino,
            ]);
        }

        return redirect($destino)->with(
            'mensaje',
            'Cuenta creada correctamente.'
        );
    }

    public function salir(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('acceso')->with(
            'mensaje',
            'Sesión cerrada.'
        );
    }
}