<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Notificaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'usuario' => ['required', 'email'],
            'password' => ['required', 'string'],
            'tipo' => ['nullable', 'in:cliente,artesano'],
        ]);

        $usuario = User::where('email', $datos['usuario'])->first();

        if (!$usuario || !Hash::check($datos['password'], $usuario->password)) {
            return back()->withErrors([
                'usuario' => 'Correo o contraseña incorrectos.'
            ])->withInput($request->only('usuario'));
        }

        if (!in_array($usuario->rol, ['cliente', 'artesano'], true)) {
            return back()->withErrors([
                'usuario' => 'Esta cuenta no puede ingresar desde aquí.'
            ]);
        }

        if (!empty($datos['tipo']) && $usuario->rol !== $datos['tipo']) {
            return back()->withErrors([
                'usuario' => 'El tipo de usuario seleccionado no corresponde a tu cuenta.'
            ]);
        }

        Auth::login($usuario);

        $request->session()->regenerate();

        $request->session()->put('usuario', [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
        ]);

        Notificaciones::registrar(
            'cuenta',
            'Sesión iniciada',
            'Bienvenido a Art Craft, '.$usuario->name,
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
            ]);
        }

        if ($usuario->rol === 'artesano') {
            return redirect()->route('perfil-artesano')
                ->with('mensaje', 'Bienvenido artesano.');
        }

        return redirect()->route('inicio')
            ->with('mensaje', 'Sesión iniciada correctamente.');
    }

    public function registrar(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'tipo' => ['nullable', 'in:cliente,artesano'],
        ]);

        $usuario = User::create([
            'name' => $datos['nombre'],
            'email' => $datos['email'],
            'password' => Hash::make($datos['password']),
            'rol' => $datos['tipo'] ?? 'cliente',
        ]);

        Auth::login($usuario);

        $request->session()->regenerate();

        $request->session()->put('usuario', [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'email' => $usuario->email,
            'rol' => $usuario->rol,
        ]);

        Notificaciones::registrar(
            'cuenta',
            'Cuenta creada',
            'Tu cuenta de Art Craft quedó lista.',
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $usuario->name,
                'rol' => $usuario->rol,
            ], 201);
        }

        if ($usuario->rol === 'artesano') {
            return redirect()->route('perfil-artesano')
                ->with('mensaje', 'Cuenta de artesano creada correctamente.');
        }

        return redirect()->route('inicio')
            ->with('mensaje', 'Cuenta creada correctamente.');
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect()->route('inicio')
            ->with('mensaje', 'Sesión cerrada.');
    }
}
