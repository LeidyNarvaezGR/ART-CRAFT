<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ArtesanoController extends Controller
{
    public function perfil(Request $request): View
    {
        $cuenta = $request->user();
        $esArtesano = $cuenta?->rol === 'artesano';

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
            'productos' => $productos,
        ]);
    }

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $cuenta = $request->user();
        abort_unless($cuenta?->rol === 'artesano', 403);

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
                if (! $request->hasFile($campo)) {
                    continue;
                }

                $ruta = $request->file($campo)->store(
                    'perfiles/'.$cuenta->id,
                    'public'
                );

                if ($ruta === false) {
                    throw new \RuntimeException('No se pudo guardar el archivo: '.$campo);
                }

                $archivosNuevos[] = $ruta;
                $datos[$campo.'_url'] = '/storage/'.$ruta;
                $datos[$campo.'_public_id'] = null;
            }

            $datos['updated_at'] = now();

            DB::table('perfiles_artesanos')->upsert(
                [[
                    'user_id' => $cuenta->id,
                    'created_at' => $datos['updated_at'],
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
                'perfil' => 'No se pudo guardar el perfil. Vuelve a seleccionar las imágenes e intenta de nuevo.',
            ]);
        }

        return redirect()->route('perfil-artesano')
            ->with('mensaje', 'Tu perfil se actualizó correctamente.');
    }

    public function subirProducto(): View
    {
        return view('subir-producto', [
            'cloudinaryConfigurado' => false,
        ]);
    }

    public function guardarProducto(Request $request): RedirectResponse
    {
        $cuenta = $request->user();
        abort_unless($cuenta?->rol === 'artesano', 403);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'precio' => ['required', 'numeric', 'min:1'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $archivo = $request->file('imagen');
        $ruta = null;

        try {
            if ($archivo) {
                $ruta = $archivo->store('productos/'.$cuenta->id, 'public');

                if ($ruta === false) {
                    throw new \RuntimeException('No se pudo guardar la imagen del producto.');
                }
            }

            $producto = new Producto([
                'nombre' => $datos['nombre'],
                'descripcion' => $datos['descripcion'],
                'categoria' => $datos['categoria'],
                'precio' => (int) $datos['precio'],
                'imagen' => $archivo?->getClientOriginalName(),
                'ruta_detalle' => 'mostrar-producto',
                'destacado' => false,
            ]);

            $producto->user_id = $cuenta->id;
            $producto->cloudinary_public_id = null;
            $producto->cloudinary_imagen_url = $ruta ? '/storage/'.$ruta : null;
            $producto->save();
        } catch (\Throwable $error) {
            report($error);

            if ($ruta) {
                Storage::disk('public')->delete($ruta);
            }

            return back()->withInput()->withErrors([
                'imagen' => 'No se pudo publicar la artesanía. Si elegiste una imagen, selecciónala de nuevo e inténtalo.',
            ]);
        }

        return redirect()->route('perfil-artesano')
            ->with('mensaje', 'Artesanía publicada: '.$producto->nombre.'.');
    }
}