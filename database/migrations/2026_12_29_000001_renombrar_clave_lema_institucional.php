<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renombra la clave histórica del lema del portal por una genérica.
 *
 * Qué hace: migra `institucion.lema_franciscano` a `institucion.lema` en
 * site_contents, conservando el valor personalizado de cada institución y
 * actualizando la etiqueta a "Lema institucional". El sistema es white-label
 * y no debe conservar claves ligadas a una congregación concreta.
 * Conecta con: App\Support\PortalContenido y App\Models\SiteContent.
 */
return new class extends Migration
{
    public function up(): void
    {
        $fila = DB::table('site_contents')->where('clave', 'institucion.lema_franciscano')->first();

        if (! $fila) {
            return;
        }

        $existeNueva = DB::table('site_contents')->where('clave', 'institucion.lema')->exists();

        if ($existeNueva) {
            DB::table('site_contents')->where('id', $fila->id)->delete();

            return;
        }

        DB::table('site_contents')->where('id', $fila->id)->update([
            'clave' => 'institucion.lema',
            'etiqueta' => 'Lema institucional',
        ]);

        try {
            \Illuminate\Support\Facades\Cache::forget(\App\Models\SiteContent::CACHE_KEY);
        } catch (\Throwable) {
            // Sin caché disponible no hay nada que invalidar.
        }
    }

    public function down(): void
    {
        DB::table('site_contents')
            ->where('clave', 'institucion.lema')
            ->update(['clave' => 'institucion.lema_franciscano']);
    }
};
