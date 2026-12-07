<?php

namespace App\Http\Controllers;

use App\Support\DatosCliente;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;

class RecuperarClaveClienteController extends Controller
{
    private function rol(Request $request): string
    {
        return $request->route('rol') ?? 'cliente';
    }

    private function acceso(Request $request): string
    {
        return match ($this->rol($request)) {
            'admin' => route('admin.login'),
            'artesano' => route('acceso', ['tipo' => 'artesano']),
            default => route('cliente.acceso'),
        };
    }

    // Mostrar formulario de recuperacion
    public function solicitud(Request $request): View
    {
        return view('cliente.recuperar-clave', [
            'prefijo' => $this->rol($request),
            'acceso' => $this->acceso($request),
        ]);
    }

    // Solicitar enlace al backend
    public function enviar(Request $request): RedirectResponse
    {
        DatosCliente::normalizarCorreo($request, 'email');

        $datos = $request->validate([
            'email' => ['required', 'email', 'max:255']
        ]);

        $destino = route(
            $this->rol($request).'.clave.solicitud'
        );

        try {
            $respuesta = Http::acceptJson()
                ->timeout(20)
                ->post(
                    rtrim(config('services.artcraft_api.url'), '/')
                    .'/auth/recuperar-clave',
                    $datos + [
                        'rol' => $this->rol($request)
                    ]
                );

        } catch (ConnectionException) {
            return redirect($destino)->withErrors([
                'email' => 'No hay conexion con el servidor.'
            ]);
        }

        if (!$respuesta->successful()) {
            return redirect($destino)->withErrors([
                'email' => 'No se pudo procesar la solicitud. Intentalo nuevamente.'
            ]);
        }

        return redirect($destino)->with(
            'mensaje',
            'Si el correo esta registrado, recibiras un enlace de recuperacion.'
        );
    }

    // Mostrar formulario de nueva contraseña
    public function formulario(
        Request $request,
        string $token
    ): Response {
        return response()->view(
            'cliente.restablecer-clave',
            [
                'token' => $token,
                'email' => $request->query('email'),
                'prefijo' => $this->rol($request),
            ]
        )
        ->header('Referrer-Policy', 'no-referrer')
        ->header('Cache-Control', 'private, no-store');
    }

    // Guardar nueva contraseña
    public function restablecer(
        Request $request,
        string $token
    ): RedirectResponse {

        DatosCliente::normalizarCorreo($request, 'email');

        $datos = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => DatosCliente::reglasClaveNueva(),
        ]);

        $destino = route(
            $this->rol($request).'.clave.solicitud'
        );

        try {
            $respuesta = Http::acceptJson()
                ->timeout(20)
                ->post(
                    rtrim(config('services.artcraft_api.url'), '/')
                    .'/auth/restablecer-clave',
                    $datos + [
                        'token' => $token,
                        'rol' => $this->rol($request),
                        'password_confirmation' =>
                            $request->input('password_confirmation')
                    ]
                );

        } catch (ConnectionException) {
            return redirect($destino)->withErrors([
                'email' => 'No hay conexion con el servidor.'
            ]);
        }

        if (!$respuesta->successful()) {

            if (!$respuesta->successful()) {

    $errores = $respuesta->json('errors');

    if (is_array($errores) && !empty($errores)) {

        return redirect($destino)->withErrors($errores);
    }

    return redirect($destino)->withErrors([
        'email' => $respuesta->json('message')
            ?? 'No se pudo procesar la solicitud.'
    ]);
}
        }

        return redirect($this->acceso($request))->with(
            'mensaje',
            'Tu contraseña se actualizo correctamente. Ya puedes iniciar sesion.'
        );
    }
}