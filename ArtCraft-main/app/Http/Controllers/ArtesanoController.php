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
use App\Services\CloudinaryService;
use Illuminate\Support\Facades\Http;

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

   public function perfil(): View|RedirectResponse
{
    $cuenta = app(ClienteSesion::class)->artesanoActivo(request());

    if (!$cuenta) {
        return redirect()->route('acceso', [
            'tipo' => 'artesano'
        ]);
    }

    $esArtesano = true;

        $perfil = $esArtesano
            ? DB::table('perfiles_artesanos')
                ->where('user_id', $cuenta->id)
                ->first()
            : null;

       $productos = collect();

if ($esArtesano) {
    try {
        $respuesta = Http::withToken(
            config('services.artcraft_api.token')
        )
            ->acceptJson()
            ->timeout(10)
            ->get(
                rtrim(config('services.artcraft_api.url'), '/')
                .'/artesanos/'.$cuenta->id.'/productos'
            )
            ->throw();

        $productos = Producto::hydrate(
            $respuesta->json()
        );

    } catch (\Throwable $error) {
        report($error);

        session()->flash(
            'error',
            'No se pudieron consultar tus artesanías.'
        );
    }
}

        return view('perfil-artesano', [
            'esArtesano' => $esArtesano,
            'nombre' => $cuenta->name,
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
        'cloudinaryConfigurado' => app(
            CloudinaryService::class
        )->estaConfigurado(),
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
            'max:4096',
        ],
    ]);

    $cloudinary = app(CloudinaryService::class);

    if (!$cloudinary->estaConfigurado()) {
        return back()->withInput()->withErrors([
            'imagen' => 'Cloudinary no está configurado.',
        ]);
    }

    $url = config('services.artcraft_api.url');
    $token = config('services.artcraft_api.token');

    if (!$url || !$token) {
        return back()->withInput()->withErrors([
            'producto' => 'La conexión con el backend no está configurada.',
        ]);
    }

    $archivo = $request->file('imagen');

    $subida = $cloudinary->subirImagen(
        $archivo,
        'artcraft/productos/'.$cuenta->id
    );

    if (!$subida) {
        return back()->withInput()->withErrors([
            'imagen' => 'No se pudo subir la imagen a Cloudinary.',
        ]);
    }

    try {
        $respuesta = Http::withToken($token)
            ->acceptJson()
            ->timeout(30)
            ->post(
                rtrim($url, '/').'/productos/remoto',
                [
                    'user_id' => $cuenta->id,
                    'nombre' => $datos['nombre'],
                    'descripcion' => $datos['descripcion'],
                    'categoria' => $datos['categoria'],
                    'precio' => (int) $datos['precio'],
                    'imagen' => $archivo->getClientOriginalName(),
                    'cloudinary_public_id' => $subida['public_id'],
                    'cloudinary_imagen_url' => $subida['secure_url'],
                ]
            );

    } catch (\Throwable $error) {

        report($error);

        return back()->withInput()->withErrors([
            'producto' => 'No se pudo confirmar el registro en el backend. Verifica antes de volver a publicar.',
        ]);
    }

    if (!$respuesta->successful()) {

        if (in_array($respuesta->status(), [401, 403, 422])) {
            $cloudinary->eliminarImagen($subida['public_id']);
        }

        return back()->withInput()->withErrors([
            'producto' => 'El backend rechazó la solicitud. Código HTTP: '
                .$respuesta->status(),
        ]);
    }

    return redirect()->route('perfil-artesano')
        ->with(
            'mensaje',
            'Artesanía publicada: '.$datos['nombre'].'.'
        );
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