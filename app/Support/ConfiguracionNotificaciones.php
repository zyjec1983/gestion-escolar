<?php

namespace App\Support;

use App\Models\Ajuste;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Configuración de los canales de notificación (SMTP y WhatsApp).
 *
 * Qué hace: guarda en la tabla `ajustes` los datos del servidor de correo y el
 * número de WhatsApp institucional. Las credenciales se cifran con la APP_KEY
 * y nunca se muestran de vuelta en el formulario. La configuración se lee con
 * caché para no consultar la base en cada petición y se aplica a `config('mail.*')`
 * en tiempo de ejecución, de modo que las notificaciones usen el SMTP elegido
 * sin editar el `.env` ni reiniciar el servidor.
 *
 * Conecta con:
 * - App\Models\Ajuste: almacén clave/valor.
 * - App\Providers\AppServiceProvider: aplica el correo al arrancar.
 * - Admin\ConfiguracionController: formulario de Configuración → Notificaciones.
 * - App\Services\WhatsApp\* y App\Notifications\Channels\WhatsAppChannel.
 *
 * Rutas:
 * - GET  /admin/configuracion/notificaciones (admin.configuracion.notificaciones)
 * - POST /admin/configuracion/notificaciones (admin.configuracion.notificaciones.update)
 */
class ConfiguracionNotificaciones
{
    /** Clave de caché con todos los valores de notificación. */
    public const CACHE_KEY = 'configuracion.notificaciones';

    /**
     * Valores por defecto de cada ajuste.
     *
     * Las claves llevan el prefijo `notif_` para no chocar con otros ajustes
     * del sistema (tema, tipos de observación, etc.).
     *
     * @var array<string, string>
     */
    public const VALORES_POR_DEFECTO = [
        'notif_mail_habilitado' => '0',
        'notif_mail_host' => '',
        'notif_mail_port' => '587',
        'notif_mail_cifrado' => 'tls',
        'notif_mail_usuario' => '',
        'notif_mail_password' => '',
        'notif_mail_remitente' => '',
        'notif_mail_remitente_nombre' => '',
        'notif_whatsapp_habilitado' => '0',
        'notif_whatsapp_numero' => '',
        'notif_whatsapp_webhook' => '',
        'notif_whatsapp_token' => '',
    ];

    /**
     * Devuelve la configuración vigente, con los secretos ya descifrados.
     *
     * La caché guarda solo los valores tal como están en la base (incluidos
     * los secretos cifrados); el descifrado se hace en memoria para que una
     * copia de la caché no exponga la contraseña en texto plano.
     *
     * @return array<string, string>
     */
    public static function datos(): array
    {
        $guardados = [];

        try {
            $guardados = Cache::rememberForever(self::CACHE_KEY, function () {
                return Ajuste::query()
                    ->whereIn('clave', array_keys(self::VALORES_POR_DEFECTO))
                    ->pluck('valor', 'clave')
                    ->all();
            });
        } catch (Throwable) {
            // La tabla `ajustes` todavía no existe (instalación nueva) o la
            // caché no está disponible: se usan los valores por defecto.
            $guardados = [];
        }

        $datos = [];

        foreach (self::VALORES_POR_DEFECTO as $clave => $defecto) {
            $datos[$clave] = (string) ($guardados[$clave] ?? $defecto);
        }

        $datos['notif_mail_password'] = self::descifrar($datos['notif_mail_password']);
        $datos['notif_whatsapp_token'] = self::descifrar($datos['notif_whatsapp_token']);

        return $datos;
    }

    /** ¿El envío de correo por SMTP está activo y tiene servidor configurado? */
    public static function correoConfigurado(): bool
    {
        $datos = self::datos();

        return $datos['notif_mail_habilitado'] === '1' && $datos['notif_mail_host'] !== '';
    }

    /** ¿El envío por WhatsApp está activo? */
    public static function whatsappConfigurado(): bool
    {
        return self::datos()['notif_whatsapp_habilitado'] === '1';
    }

    /**
     * Guarda los datos del servidor SMTP.
     *
     * Si `mail_password` llega vacío se conserva la contraseña anterior; para
     * borrarla hay que enviar `quitar_password` en verdadero. Así el formulario
     * nunca obliga a reescribir la clave al cambiar solo el puerto o el host.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function guardarCorreo(array $datos): void
    {
        self::guardarValores([
            'notif_mail_habilitado' => ! empty($datos['mail_habilitado']) ? '1' : '0',
            'notif_mail_host' => trim((string) ($datos['mail_host'] ?? '')),
            'notif_mail_port' => (string) ($datos['mail_port'] ?? self::VALORES_POR_DEFECTO['notif_mail_port']),
            'notif_mail_cifrado' => (string) ($datos['mail_cifrado'] ?? 'tls'),
            'notif_mail_usuario' => trim((string) ($datos['mail_usuario'] ?? '')),
            'notif_mail_remitente' => trim((string) ($datos['mail_remitente'] ?? '')),
            'notif_mail_remitente_nombre' => trim((string) ($datos['mail_remitente_nombre'] ?? '')),
        ]);

        if (! empty($datos['quitar_password'])) {
            self::guardarValores(['notif_mail_password' => '']);
        } elseif (filled($datos['mail_password'] ?? null)) {
            self::guardarValores([
                'notif_mail_password' => Crypt::encryptString((string) $datos['mail_password']),
            ]);
        }
    }

    /**
     * Guarda el número y el servicio de WhatsApp.
     *
     * El token del servicio se conserva si llega vacío, igual que la
     * contraseña del correo. `quitar_token` permite borrarlo.
     *
     * @param  array<string, mixed>  $datos
     */
    public static function guardarWhatsapp(array $datos): void
    {
        self::guardarValores([
            'notif_whatsapp_habilitado' => ! empty($datos['whatsapp_habilitado']) ? '1' : '0',
            'notif_whatsapp_numero' => trim((string) ($datos['whatsapp_numero'] ?? '')),
            'notif_whatsapp_webhook' => trim((string) ($datos['whatsapp_webhook'] ?? '')),
        ]);

        if (! empty($datos['quitar_token'])) {
            self::guardarValores(['notif_whatsapp_token' => '']);
        } elseif (filled($datos['whatsapp_token'] ?? null)) {
            self::guardarValores([
                'notif_whatsapp_token' => Crypt::encryptString((string) $datos['whatsapp_token']),
            ]);
        }
    }

    /**
     * Aplica el SMTP guardado a la configuración de correo de Laravel.
     *
     * Se llama al arrancar la aplicación para que cualquier notificación use
     * el servidor elegido en Configuración. Si el correo no está habilitado o
     * falta el host, se respeta el mailer del `.env` (por ejemplo `log`).
     */
    public static function aplicarCorreo(): void
    {
        $datos = self::datos();

        if ($datos['notif_mail_habilitado'] !== '1' || $datos['notif_mail_host'] === '') {
            return;
        }

        $cifrado = $datos['notif_mail_cifrado'] === 'ssl' ? 'smtps' : 'smtp';

        Config::set('mail.default', 'smtp');
        Config::set('mail.mailers.smtp.host', $datos['notif_mail_host']);
        Config::set('mail.mailers.smtp.port', (int) $datos['notif_mail_port']);
        Config::set('mail.mailers.smtp.username', $datos['notif_mail_usuario'] ?: null);
        Config::set('mail.mailers.smtp.password', $datos['notif_mail_password'] ?: null);
        // Laravel 12 elige el transporte por `scheme`: `smtp` usa STARTTLS y
        // `smtps` usa TLS implícito (normalmente en el puerto 465).
        Config::set('mail.mailers.smtp.scheme', $cifrado);
        // "Sin cifrado" desactiva STARTTLS; con TLS/SSL se deja el valor
        // automático del transporte.
        Config::set('mail.mailers.smtp.auto_tls', $datos['notif_mail_cifrado'] !== 'ninguno');

        if ($datos['notif_mail_remitente'] !== '') {
            Config::set('mail.from.address', $datos['notif_mail_remitente']);
        }

        if ($datos['notif_mail_remitente_nombre'] !== '') {
            Config::set('mail.from.name', $datos['notif_mail_remitente_nombre']);
        }
    }

    /** Borra la caché para que el próximo formulario y envío lean la base. */
    public static function olvidarCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Sin caché disponible no hay nada que invalidar.
        }
    }

    /**
     * Guarda un conjunto de ajustes y refresca la caché una sola vez.
     *
     * @param  array<string, string>  $valores
     */
    private static function guardarValores(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            Ajuste::guardar($clave, $valor);
        }

        self::olvidarCache();
    }

    /** Descifra un secreto; si la APP_KEY cambió o el valor no es válido, devuelve vacío. */
    private static function descifrar(string $valor): string
    {
        if ($valor === '') {
            return '';
        }

        try {
            return Crypt::decryptString($valor);
        } catch (Throwable) {
            return '';
        }
    }
}
