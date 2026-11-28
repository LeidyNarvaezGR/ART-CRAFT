<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\User;
use App\Services\CloudinaryService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ArtesanoController extends Controller
{
    public function __construct(
        private CloudinaryService $cloudinary,
    ) {
    }

    private function obtenerArtesano(): User
    {
        $usuario = User::find(session('usuario.id'));

        abort_unless(
            $usuario && $usuario->rol === 'artesano',
            403,
            'Debes iniciar sesión como artesano.'
        );

        return $usuario;
    }

    public function perfil(): View|RedirectResponse
    {
        if (!session('usuario.id')) {
            return redirect()->route('acceso');
        }

        $artesano = $this->obtenerArtesano();
         $productos = collect();

        return view('perfil-artesano', [
            'esArtesano' => true,
            'nombre' => $artesano->name,
            'email' => $artesano->email,
            'artesano' => $artesano,
            'productos' => $productos,
            'imagenes' => [],
        ]);
    }

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $artesano = $this->obtenerArtesano();

        $datos = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string', 'max:1000'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'ubicacion' => ['nullable', 'string', 'max:255'],
        ]);

        $artesano->update($datos);

        session()->put('usuario.nombre', $artesano->name);

        return back()->with(
            'mensaje',
            'Perfil actualizado correctamente.'
        );
    }

    public function actualizarFoto(Request $request): RedirectResponse
    {
        $artesano = $this->obtenerArtesano();

        $request->validate([
            'foto_perfil' => ['required', 'image', 'max:4096'],
        ]);

        if (!$this->cloudinary->estaConfigurado()) {
            return back()->withErrors([
                'foto_perfil' => 'Cloudinary no está configurado.',
            ]);
        }

        $subida = $this->cloudinary->subirImagen(
            $request->file('foto_perfil'),
            'artcraft/perfiles'
        );

        if (
            empty($subida['secure_url']) ||
            empty($subida['public_id'])
        ) {
            return back()->withErrors([
                'foto_perfil' => 'No se pudo subir la fotografía.',
            ]);
        }

        $artesano->update([
            'foto_perfil' => $subida['secure_url'],
            'cloudinary_public_id' => $subida['public_id'],
        ]);

        session()->put(
            'usuario.foto_perfil',
            $artesano->foto_perfil
        );

        return back()->with(
            'mensaje',
            'Fotografía actualizada correctamente.'
        );
    }

    public function subirProducto(): View
    {
        $this->obtenerArtesano();

        return view('subir-producto', [
            'cloudinaryConfigurado' => $this->cloudinary->estaConfigurado(),
        ]);
    }

    public function guardarProducto(Request $request): RedirectResponse
    {
        $artesano = $this->obtenerArtesano();

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'categoria' => ['required', 'string', 'max:60'],
            'precio' => ['required', 'integer', 'min:1'],
            'descripcion' => ['required', 'string', 'max:1000'],
            'imagen' => ['required', 'image', 'max:4096'],
        ]);

        if (!$this->cloudinary->estaConfigurado()) {
            return back()->withInput()->withErrors([
                'imagen' => 'Cloudinary no está configurado.',
            ]);
        }

        $archivo = $request->file('imagen');

        $subida = $this->cloudinary->subirImagen(
            $archivo,
            'artcraft/productos'
        );

        if (
            empty($subida['secure_url']) ||
            empty($subida['public_id'])
        ) {
            return back()->withInput()->withErrors([
                'imagen' => 'No se pudo subir la imagen.',
            ]);
        }

        Producto::create([
            'nombre' => $datos['nombre'],
            'descripcion' => $datos['descripcion'],
            'categoria' => $datos['categoria'],
            'precio' => (int) $datos['precio'],
            'imagen' => $archivo->getClientOriginalName(),
            'cloudinary_public_id' => $subida['public_id'],
            'cloudinary_imagen_url' => $subida['secure_url'],
            'ruta_detalle' => 'mostrar-producto',
            'destacado' => false,
            
        ]);

        return redirect()->route('perfil-artesano')->with(
            'mensaje',
            'Producto registrado correctamente.'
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
): RedirectResponse
{
    abort(403, 'Edición de productos no disponible.');
}

public function eliminarProducto($id): RedirectResponse
{
    abort(403, 'Eliminación de productos no disponible.');
}
}