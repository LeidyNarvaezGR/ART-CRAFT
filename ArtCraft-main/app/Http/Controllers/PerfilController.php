<?php

namespace App\Http\Controllers;

use App\Services\CarritoWeb;
use App\Services\ClienteSesion;
use App\Support\DatosCliente;
use App\Support\Notificaciones;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerfilController extends Controller
{
    public function cliente(Request $request, CarritoWeb $carrito): View
    {
        $usuario = $request->attributes->get('cliente');

        return view('mi-perfil', [
            'usuario' => $usuario,
            'unidades' => array_sum($carrito->items($request)),
            'pendientes' => Notificaciones::pendientes(),
            'inicial' => mb_strtoupper(mb_substr($usuario->name, 0, 1)),
            'tieneFoto' => Storage::disk('local')->exists($this->rutaFoto($request)),
        ]);
    }

    public function foto(Request $request): StreamedResponse
    {
        $disco = Storage::disk('local');
        $ruta = $this->rutaFoto($request);
        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, null, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function actualizarFoto(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'foto' => ['required', 'file', 'image', 'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ], [
            'foto.mimetypes' => 'Elige una imagen JPG, PNG o WebP.',
            'foto.max' => 'La foto no puede pesar más de 2 MB.',
            'foto.dimensions' => 'La foto no puede superar 4096 × 4096 píxeles.',
        ]);

        $disco = Storage::disk('local');
        $ruta = $this->rutaFoto($request);
        $archivo = $datos['foto']->getContent();

        if (! $disco->put($ruta, $archivo)) {
            return back()->withErrors(['foto' => 'No se pudo guardar la foto. Inténtalo de nuevo.']);
        }

        return redirect()->route('mi-perfil')->with('mensaje', 'Tu foto de perfil se actualizó.');
    }

    private function rutaFoto(Request $request): string
    {
        $usuario = $request->attributes->get('cliente');
        $identificador = hash('sha256', $usuario->getKey().'|'.$usuario->getRawOriginal('created_at'));

        return 'clientes/fotos/'.$identificador;
    }

    public function actualizar(Request $request, ClienteSesion $sesion): RedirectResponse
    {
        $usuario = $request->attributes->get('cliente');
        DatosCliente::normalizarCorreo($request, 'email');
        $datos = $request->validate([
            'nombre' => DatosCliente::reglasNombre(),
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($usuario)],
            'current_password' => [...DatosCliente::reglasClaveActual(false), 'current_password:cliente'],
        ]);

        if ($usuario->email !== $datos['email']) {
            if (! isset($datos['current_password'])) {
                throw ValidationException::withMessages([
                    'current_password' => 'Confirma tu contraseña actual para cambiar el correo.',
                ]);
            }

            $usuario->email_verified_at = null;
        }

        $usuario->name = $datos['nombre'];
        $usuario->email = $datos['email'];

        try {
            $usuario->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ese correo electrónico ya está registrado.']);
        }

        $sesion->actualizar($request, $usuario);

        return redirect()->route('mi-perfil')->with('mensaje', 'Tus datos se actualizaron.');
    }

    public function cambiarClave(Request $request, ClienteSesion $sesion): RedirectResponse
    {
        $usuario = $request->attributes->get('cliente');
        $datos = $request->validateWithBag('clave', [
            'current_password' => [...DatosCliente::reglasClaveActual(), 'current_password:cliente'],
            'password' => [...DatosCliente::reglasClaveNueva(), 'different:current_password'],
        ]);

        $claveAnterior = $usuario->password;
        $claveNueva = Hash::make($datos['password']);
        $actualizadas = $usuario->newQuery()->whereKey($usuario->getKey())
            ->where('password', $claveAnterior)
            ->update(['password' => $claveNueva, 'remember_token' => null]);

        if (! $actualizadas) {
            return back()->withErrors(['current_password' => 'La contraseña cambió. Vuelve a iniciar sesión.'], 'clave');
        }

        $usuario->refresh();
        $sesion->actualizar($request, $usuario);
        $request->session()->regenerate(true);

        return redirect()->route('mi-perfil')->with('mensaje', 'Tu contraseña se actualizó.');
    }
}
