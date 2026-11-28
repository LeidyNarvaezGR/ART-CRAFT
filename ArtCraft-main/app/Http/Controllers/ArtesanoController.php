<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\User;
use App\Services\ClienteSesion;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArtesanoController extends Controller
{
    private function obtenerArtesano(): User
    {
        $cuenta = app(ClienteSesion::class)->guardiaArtesano->user();

        abort_unless(
            $cuenta && $cuenta->rol === 'artesano' && !$cuenta->bloqueado,
            403,
            'Debes iniciar sesión como artesano.'
        );

        return $cuenta;
    }

    public function perfil(): View
    {
        $cuenta = app(ClienteSesion::class)->guardiaArtesano->user();

        $esArtesano = $cuenta
            && $cuenta->rol === 'artesano'
            && !$cuenta->bloqueado;

        $perfil = $esArtesano
            ? DB::table('perfiles_artesanos')
                ->where('user_id', $cuenta->id)
                ->first()
            : null;

        $productos = $esArtesano
            ? Producto::query()
                ->where('user_id', $cuenta->id)
                ->latest('id')
                ->get()
            : collect();

        return view('perfil-artesano', [
            'esArtesano' => $esArtesano,
            'nombre' => $esArtesano ? $cuenta->name : 'María Gómez',
            'email' => $esArtesano ? $cuenta->email : null,
            'perfil' => $perfil,
            'artesano' => $esArtesano ? $cuenta : null,
            'productos' => $productos,
            'imagenes' => [],
        ]);
    }

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $cuenta = $this->obtenerArtesano();

        $datos = $request->validate([
            'biografia' => ['nullable', 'string', 'max:2000'],
            'ubicacion' => ['nullable', 'string', 'max:120'],
            'anios_oficio' => ['nullable', 'integer', 'between:0,100'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'portada' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        unset($datos['foto'], $datos['portada']);

        $archivosNuevos = [];

        try {
            foreach (['foto', 'portada'] as $campo) {

                if (!$request->hasFile($campo)) {
                    continue;
                }

                $ruta = $request->file($campo)->store(
                    'perfiles/'.$cuenta->id,
                    'public'
                );

                if ($ruta === false) {
                    throw new \RuntimeException(
                        'No se pudo guardar el archivo: '.$campo
                    );
                }

                $archivosNuevos[] = $ruta;

                $datos[$campo.'_url'] = '/storage/'.$ruta;
                $datos[$campo.'_public_id'] = null;
            }

            $datos['updated_at'] = now();

            DB::table('perfiles_artesanos')->upsert(
                [[
                    'user_id' => $cuenta->id,
                    'created_at' => now(),
                    ...$datos,
                ]],
                ['user_id'],
                array_keys($datos)
            );

        } catch (\Throwable $error) {

            report($error);

            if ($archivosNuevos !== []) {
                Storage::disk('public')->delete($archivosNuevos);
            }

            return back()->withInput()->withErrors([
                'perfil' => 'No se pudo guardar el perfil. Intenta nuevamente.',
            ]);
        }

        return redirect()->route('perfil-artesano')
            ->with('mensaje', 'Tu perfil se actualizó correctamente.');
    }

    public function actualizarFoto(Request $request): RedirectResponse
    {
        $this->obtenerArtesano();

        $request->validate([
            'foto_perfil' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],
        ]);

        $request->files->set(
            'foto',
            $request->file('foto_perfil')
        );

        return $this->actualizarPerfil($request);
    }

    public function subirProducto(): View
    {
        $this->obtenerArtesano();

        return view('subir-producto', [
            'cloudinaryConfigurado' => false,
        ]);
    }

    public function guardarProducto(Request $request): RedirectResponse
    {
        $cuenta = $this->obtenerArtesano();

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'precio' => ['required', 'integer', 'min:1'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'imagen' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:4096'
            ],
        ]);

        $archivo = $request->file('imagen');
        $ruta = null;

        try {

            $ruta = $archivo->store(
                'productos/'.$cuenta->id,
                'public'
            );

            if ($ruta === false) {
                throw new \RuntimeException(
                    'No se pudo guardar la imagen.'
                );
            }

            $producto = new Producto([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'],
                'categoria' => $datos['categoria'],
                'precio' => (int) $datos['precio'],
                'imagen' => $archivo->getClientOriginalName(),
                'ruta_detalle' => 'mostrar-producto',
                'destacado' => false,
            ]);

            $producto->user_id = $cuenta->id;
            $producto->cloudinary_public_id = null;
            $producto->cloudinary_imagen_url = '/storage/'.$ruta;

            $producto->save();

        } catch (\Throwable $error) {

            report($error);

            if ($ruta) {
                Storage::disk('public')->delete($ruta);
            }

            return back()->withInput()->withErrors([
                'imagen' => 'No se pudo publicar la artesanía.',
            ]);
        }

        return redirect()->route('perfil-artesano')
            ->with('mensaje', 'Artesanía publicada: '.$producto->nombre.'.');
    }

    public function misProductos(): RedirectResponse
    {
        $this->obtenerArtesano();

        return redirect()->route('perfil-artesano');
    }

    public function editarProducto($id): RedirectResponse
    {
        abort(403, 'Edición de productos no disponible.');
    }

    public function actualizarProducto(
        Request $request,
        $id
    ): RedirectResponse {
        abort(403, 'Edición de productos no disponible.');
    }

    public function eliminarProducto($id): RedirectResponse
    {
        abort(403, 'Eliminación de productos no disponible.');
    }
}