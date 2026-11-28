<?php

namespace App\Services;

use Cloudinary\Cloudinary;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;

class CloudinaryService
{
    private ?Cloudinary $cloudinary = null;

    public function __construct()
    {
        if ($this->estaConfigurado()) {
            $config = config('services.cloudinary');

            $this->cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => $config['cloud_name'],
                    'api_key' => $config['api_key'],
                    'api_secret' => $config['api_secret'],
                    'secure' => true,
                ],
            ]);
        }
    }

    public function estaConfigurado(): bool
    {
        $config = config('services.cloudinary');

        return ! empty($config['cloud_name'])
            && ! empty($config['api_key'])
            && ! empty($config['api_secret']);
    }

    public function subirImagen(
        UploadedFile|string $file,
        string $folder = 'artcraft/productos'
    ): ?array {
        if ($this->cloudinary === null) {
            Log::warning('Cloudinary no está configurado.');

            return null;
        }

        try {
            if ($file instanceof UploadedFile) {
                $mime = $file->getMimeType();
                $contenido = $file->get();

                if (! $mime || ! str_starts_with($mime, 'image/') || ! $contenido) {
                    Log::warning('No se pudo leer la imagen temporal para Cloudinary.');

                    return null;
                }

                $file = 'data:'.$mime.';base64,'.base64_encode($contenido);
            }

            $respuesta = $this->cloudinary->uploadApi()->upload($file, [
                'folder' => $folder,
                'resource_type' => 'image',
                'transformation' => [
                    'quality' => 'auto:good',
                    'fetch_format' => 'auto',
                ],
            ]);

            $publicId = $respuesta['public_id'] ?? null;
            $secureUrl = $respuesta['secure_url'] ?? null;

            if (! $publicId || ! $secureUrl) {
                Log::error('Cloudinary respondió sin public_id ni secure_url.');

                return null;
            }

            return [
                'public_id' => $publicId,
                'secure_url' => $secureUrl,
                'version' => $respuesta['version'] ?? null,
            ];
        } catch (\Throwable $e) {
            Log::error('Error subiendo imagen a Cloudinary: '.$e->getMessage());

            return null;
        }
    }

    public function obtenerUrl(string $publicId, array $transformaciones = []): string
    {
        if (! $this->estaConfigurado()) {
            return asset('imagenes/sin-imagen.png');
        }

        $cloudName = config('services.cloudinary.cloud_name');
        $transformacion = $transformaciones
            ? implode('/', $transformaciones).'/'
            : '';

        return 'https://res.cloudinary.com/'.$cloudName
            .'/image/upload/'.$transformacion.$publicId;
    }

    public function eliminarImagen(string $publicId): bool
    {
        if ($this->cloudinary === null) {
            return false;
        }

        try {
            $this->cloudinary->uploadApi()->destroy($publicId);

            return true;
        } catch (\Throwable $e) {
            Log::error('Error eliminando imagen de Cloudinary: '.$e->getMessage());

            return false;
        }
    }
}