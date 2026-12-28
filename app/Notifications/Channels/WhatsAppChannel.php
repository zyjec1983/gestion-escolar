<?php

namespace App\Notifications\Channels;

use App\Services\WhatsApp\WhatsAppSender;
use Illuminate\Notifications\Notification;

/**
 * Canal de notificación por WhatsApp.
 *
 * Qué hace: toma el teléfono registrado del usuario y envía el texto que la
 * notificación define en `toWhatsapp()`. Si no hay teléfono, no hace nada.
 * Se activa en Configuración → Notificaciones; mientras no haya un servicio
 * configurado, el driver `log` registra el mensaje sin enviarlo.
 * Conecta con: App\Services\WhatsApp\WhatsAppSender,
 * App\Models\User::routeNotificationForWhatsapp y CircularRecibida.
 * Ruta: POST /mensajes (mensajes.store) cuando el mensaje es circular.
 */
class WhatsAppChannel
{
    public function __construct(private readonly WhatsAppSender $whatsapp) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $telefono = $notifiable->routeNotificationFor('whatsapp', $notification);

        if (! $telefono || ! method_exists($notification, 'toWhatsapp')) {
            return;
        }

        $this->whatsapp->enviar((string) $telefono, (string) $notification->toWhatsapp($notifiable));
    }
}
