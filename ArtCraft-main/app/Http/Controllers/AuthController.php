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
use Illuminate\Validation\ValidationException;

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
            'usuario' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([
            'email' => $datos['usuario'],
            'password' => $datos['password'],
        ])) {
            throw ValidationException::withMessages([
                'usuario' => 'El correo o la contraseña son incorrectos.',
            ]);
        }

        $cuenta = Auth::user();

        $this->guardarSesion($request, $cuenta);

        Notificaciones::registrar(
            'cuenta',
            'Sesión iniciada',
            'Ingresaste como '.$cuenta->email.' ('.$cuenta->rol.').',
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $cuenta->email,
                'rol' => $cuenta->rol,
            ]);
        }

        return back()->with('mensaje', 'Sesión iniciada correctamente.');
    }

    public function registrar(Request $request): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72'],
            'tipo' => ['nullable', 'in:cliente,artesano'],
        ]);

        $cuenta = new User();
        $cuenta->name = $datos['nombre'];
        $cuenta->email = $datos['email'];
        $cuenta->password = Hash::make($datos['password']);
        $cuenta->rol = $datos['tipo'] ?? 'cliente';
        $cuenta->save();

        Auth::login($cuenta);

        $this->guardarSesion($request, $cuenta);

        Notificaciones::registrar(
            'cuenta',
            'Cuenta creada',
            'Tu cuenta de Art Craft quedó lista, '.$cuenta->name.' ('.$cuenta->rol.').',
            route('inicio')
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'usuario' => $cuenta->name,
                'rol' => $cuenta->rol,
            ]);
        }

        return back()->with('mensaje', 'Cuenta creada correctamente.');
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('acceso')->with('mensaje', 'Sesión cerrada.');
    }

    private function guardarSesion(Request $request, User $cuenta): void
    {
        $request->session()->regenerate();

        $request->session()->put('usuario', [
            'id' => $cuenta->id,
            'nombre' => $cuenta->name,
            'email' => $cuenta->email,
            'rol' => $cuenta->rol,
        ]);
    }
}