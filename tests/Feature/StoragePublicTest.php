<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Respaldo de /storage sin enlace simbólico.
 *
 * Qué hace: comprueba que los archivos del disco público se sirvan por Laravel
 * aunque `public/storage` no exista (Windows, copias de carpeta, producción).
 * Conecta con: StoragePublicController y config/filesystems.php.
 * Ruta: GET /storage/{path}.
 */
class StoragePublicTest extends TestCase
{
    #[Test]
    public function sirve_un_archivo_publico_cuando_no_hay_enlace()
    {
        Storage::fake('public');
        Storage::disk('public')->put('portal/comunidad/prueba.txt', 'contenido de prueba');

        $this->get('/storage/portal/comunidad/prueba.txt')
            ->assertOk()
            ->assertHeader('Cache-Control', 'max-age=86400, public');
    }

    #[Test]
    public function un_archivo_inexistente_devuelve_404()
    {
        Storage::fake('public');

        $this->get('/storage/no-existe.txt')->assertNotFound();
    }
}
