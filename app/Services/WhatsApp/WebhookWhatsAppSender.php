<?php

namespace App\Services\WhatsApp;

use App\Support\ConfiguracionNotificaciones;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Driver WhatsApp por webhook.
 *
 * Qué hace: envía el mensaje a la URL configurada en Configuración →
 * Notificaciones con el número institucional como remitente, el teléfono del
 * destinatario y el texto. Sirve para conectar cualquier pasarela (Meta Cloud
 * API, Twilio, API propia, etc.) sin acoplar el sistema a un proveedor fijo.
 * Conecta con: ConfiguracionNotificaciones, WhatsAppChannel y el binding de
 * AppServiceProvider.
 * Ruta: POST /mensajes (mensajes.store) cuando el mensaje es circular.
 */
class WebhookWhatsAppSender implements WhatsAppSender
{
    public function enviar(string $telefono, string $mensaje): void
    {
        $config = ConfiguracionNotificaciones::datos();
        $url = $config['notif_whatsapp_webhook'];

        if ($url === '') {
            throw new RuntimeException('Falta configurar la URL del servicio de WhatsApp.');
        }

        $peticion = Http::timeout(10);

        if ($config['notif_whatsapp_token'] !== '') {
            $peticion = $peticion->withToken($config['notif_whatsapp_token']);
        }

        $peticion
            ->post($url, [
                'from' => $config['notif_whatsapp_numero'],
                'to' => $telefono,
                'message' => $mensaje,
            ])
            ->throw();
    }
}
