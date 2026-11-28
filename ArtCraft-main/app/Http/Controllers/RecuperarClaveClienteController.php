<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\RestablecerClaveCliente;
use App\Support\DatosCliente;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RecuperarClaveClienteController extends Controller
{
    public function solicitud(): View
    {
        return view('cliente.recuperar-clave');
    }

    public function enviar(Request $request): RedirectResponse
    {
        DatosCliente::normalizarCorreo($request, 'email');
        $datos = $request->validate(['email' => ['required', 'email', 'max:255']]);

        try {
            Password::broker('users')->sendResetLink($datos + ['rol' => 'cliente'], function (User $cliente, string $token) {
                $cliente->notify(new RestablecerClaveCliente($token));
            });
        } catch (TransportExceptionInterface) {
            Log::warning('No se pudo entregar un correo de recuperación de cliente.');
        }

        return redirect()->route('cliente.clave.solicitud')
            ->with('mensaje', 'Si el correo pertenece a una cuenta de cliente, recibirás un enlace para crear una contraseña nueva.');
    }

    public function formulario(Request $request, string $token): Response
    {
        return response()->view('cliente.restablecer-clave', [
            'token' => $token,
            'email' => $request->query('email'),
        ])->header('Referrer-Policy', 'no-referrer')->header('Cache-Control', 'private, no-store');
    }

    public function restablecer(Request $request, string $token): RedirectResponse
    {
        DatosCliente::normalizarCorreo($request, 'email');
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => DatosCliente::reglasClaveNueva(),
        ]);

        $resultado = Password::broker('users')->reset(
            $datos + ['token' => $token, 'rol' => 'cliente'],
            function (User $cliente, string $password) {
                $cliente->forceFill(['password' => $password, 'remember_token' => null])->save();
                event(new PasswordReset($cliente));
            },
        );

        if ($resultado !== Password::PASSWORD_RESET) {
            return redirect()->route('cliente.clave.solicitud')
                ->withErrors(['email' => 'El enlace venció, ya se usó o no corresponde a esta cuenta. Solicita uno nuevo.']);
        }

        return redirect()->route('cliente.acceso')
            ->with('mensaje', 'Tu contraseña se actualizó. Ya puedes iniciar sesión con la nueva.');
    }
}
