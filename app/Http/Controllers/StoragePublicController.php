<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sirve los archivos públicos de `storage/app/public` en `/storage/...`.
 *
 * Qué hace: actúa como respaldo cuando `public/storage` no existe (por ejemplo,
 * en Windows sin permisos para crear enlaces simbólicos o al copiar la carpeta
 * a otro equipo). Con el enlace presente, el servidor web sirve el archivo
 * directamente y esta ruta no se ejecuta.
 *
 * Conecta con: config/filesystems.php (disco `public`) y scripts/ensure-storage-link.php.
 * Ruta: GET /storage/{path}.
 */
class StoragePublicController extends Controller
{
    public function show(string $path): Response
    {
        // La ruta debe ser relativa y no salirse de la raíz pública.
        if ($path === ''
            || str_contains($path, "\0")
            || str_contains($path, '..')
            || str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:/', $path)) {
            abort(404);
        }

        $disco = Storage::disk('public');

        if (! $disco->exists($path)) {
            abort(404);
        }

        $archivo = $disco->path($path);
        $raiz = realpath($disco->path('')) ?: dirname($archivo);
        $resuelto = realpath($archivo) ?: $archivo;

        if (! str_starts_with($resuelto, $raiz.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return response()->file($archivo, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
