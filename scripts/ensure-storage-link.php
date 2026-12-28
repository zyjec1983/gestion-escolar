<?php

/**
 * Asegura que `public/storage` apunte a `storage/app/public` de forma portable.
 *
 * Lo ejecuta Composer en post-install/post-update. Nunca termina con error: si
 * no se puede crear el enlace (Windows sin modo desarrollador, permisos, etc.),
 * la aplicación sigue funcionando gracias a StoragePublicController.
 */

$public = dirname(__DIR__).'/public/storage';
$objetivo = dirname(__DIR__).'/storage/app/public';
$relativo = '../storage/app/public';

if (is_link($public)) {
    $destino = (string) readlink($public);

    if ($destino === $relativo) {
        fwrite(STDOUT, "public/storage ya apunta a storage/app/public (relativo).\n");
        exit(0);
    }

    // Enlaces absolutos dejan de servir al mover la carpeta: se recrean relativos.
    @unlink($public);
}

if (is_dir($public)) {
    $contenido = array_diff(scandir($public) ?: [], ['.', '..']);

    if ($contenido === []) {
        @rmdir($public);
    } else {
        fwrite(STDERR, "AVISO: public/storage contiene archivos; no se modificó. "
            ."Las URLs /storage se servirán mediante Laravel.\n");
        exit(0);
    }
}

if (file_exists($public)) {
    fwrite(STDERR, "AVISO: public/storage existe y no es un enlace; no se modificó. "
        ."Las URLs /storage se servirán mediante Laravel.\n");
    exit(0);
}

if (! is_dir($objetivo)) {
    fwrite(STDERR, "AVISO: no existe storage/app/public; no se creó el enlace.\n");
    exit(0);
}

if (@symlink($relativo, $public)) {
    fwrite(STDOUT, "Enlace public/storage creado (relativo) hacia storage/app/public.\n");
    exit(0);
}

fwrite(STDERR, "AVISO: no se pudo crear el enlace simbólico. "
    ."No es fatal: Laravel sirve /storage desde storage/app/public.\n");
exit(0);
