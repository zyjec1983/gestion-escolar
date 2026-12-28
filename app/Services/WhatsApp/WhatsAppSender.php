<?php

namespace App\Services\WhatsApp;

/**
 * Contrato de envío de mensajes por WhatsApp.
 *
 * Qué hace: desacopla las notificaciones del proveedor de WhatsApp. El sistema
 * usa `log` mientras no hay un servicio contratado y `webhook` cuando el
 * administrador configura la URL de su pasarela.
 * Conecta con: App\Notifications\Channels\WhatsAppChannel y el binding de
 * AppServiceProvider.
 * Ruta: POST /mensajes (mensajes.store) cuando el mensaje es circular.
 */
interface WhatsAppSender
{
    public function enviar(string $telefono, string $mensaje): void;
}
