<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->rol === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function ingresar(Request $request): RedirectResponse
    {
        $credenciales = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credenciales, $request->boolean('recordarme'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Credenciales incorrectas o sin permisos de administrador.'
                ]);
        }

        if (auth()->user()->rol !== 'admin') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Esta cuenta no tiene permisos de administrador.'
                ]);
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard')
            ->with('mensaje', 'Bienvenido al panel de administración.');
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('mensaje', 'Sesión cerrada.');
    }

    public function productos(): View
    {
        $respuesta = Http::timeout(10)->get(
            config('services.artcraft_api.url') . '/catalogo'
        );

        $respuesta->throw();

        $lista = collect($respuesta->json())
            ->map(fn ($producto) => (object) $producto)
            ->sortByDesc('id')
            ->values();

        $pagina = LengthAwarePaginator::resolveCurrentPage();
        $porPagina = 10;

        $productos = new LengthAwarePaginator(
            $lista->forPage($pagina, $porPagina)->values(),
            $lista->count(),
            $porPagina,
            $pagina,
            ['path' => request()->url()]
        );

        return view('admin.productos', [
            'productos' => $productos,
            'total' => $lista->count(),
        ]);
    }

    public function eliminar($producto): RedirectResponse
    {
        return back()->withErrors([
            'producto' => 'La eliminación desde el backend aún no está configurada.'
        ]);
    }
}
