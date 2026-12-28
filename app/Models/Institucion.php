<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Datos institucionales del centro.
 *
 * Qué hace: guarda nombre, subtítulo, logo, zona horaria, sistema de
 * evaluación y preferencias del carrusel. El nombre y el logo se editan en
 * Configuración → Institución y se comparten con todas las vistas.
 * Conecta con: AppServiceProvider, ConfiguracionController y layouts.
 * Ruta: POST /admin/configuracion/institucion.
 */
class Institucion extends Model
{
    use HasFactory;

    /** Clave de caché del registro único de la institución. */
    public const CACHE_KEY = 'institucion.actual';

    protected $table = 'instituciones';

    protected $fillable = [
        'nombre', 'subtitulo', 'logo_path', 'plataforma_proveedor',
        'sistema_evaluacion', 'zona_horaria', 'pre_registro_activo', 'carousel_interval',
    ];

    /**
     * Invalida la caché cuando cambia el registro.
     *
     * Qué hace: cualquier `save()` o `delete()` desde el panel deja sin efecto
     * el valor cacheado; la próxima lectura vuelve a consultar la base.
     */
    protected static function booted(): void
    {
        static::saved(fn () => self::olvidarCache());
        static::deleted(fn () => self::olvidarCache());
    }

    /**
     * Devuelve la institución con caché persistente.
     *
     * Qué hace: evita repetir `Institucion::first()` en el arranque, en los
     * layouts y en los controladores. Si la tabla todavía no existe (por
     * ejemplo durante `artisan migrate`) devuelve null sin cachear el vacío,
     * para no dejar la aplicación sin institución en la siguiente petición.
     */
    public static function actual(): ?self
    {
        try {
            $guardada = Cache::get(self::CACHE_KEY);

            if ($guardada instanceof self) {
                return $guardada;
            }
        } catch (Throwable) {
            // Sin caché disponible se consulta la base directamente.
        }

        try {
            $institucion = static::query()->first();
        } catch (Throwable) {
            return null;
        }

        if ($institucion) {
            try {
                Cache::forever(self::CACHE_KEY, $institucion);
            } catch (Throwable) {
                // La caché no está disponible; se sigue usando la consulta.
            }
        }

        return $institucion;
    }

    /** Borra el registro cacheado de la institución. */
    public static function olvidarCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Sin caché disponible no hay nada que invalidar.
        }
    }

    protected function casts(): array
    {
        return [
            'pre_registro_activo' => 'boolean',
            'carousel_interval' => 'integer',
        ];
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * URL pública del logo, con cache-busting para que el navegador y el
     * favicon tomen la versión nueva en cuanto el administrador la cambia.
     */
    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        $version = $this->updated_at?->timestamp ?? time();

        return Storage::url($this->logo_path).'?v='.$version;
    }
}
