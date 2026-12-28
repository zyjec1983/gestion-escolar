<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Facades\Log;

/**
 * Driver WhatsApp de desarrollo.
 *
 * Qué hace: escribe el mensaje en el log en lugar de enviarlo. Permite probar
 * las circulares sin contratar un proveedor ni gastar saldo. Se usa cuando el
 * administrador activa WhatsApp pero todavía no configura una URL de servicio.
 * Conecta con: WhatsAppChannel y el binding de AppServiceProvider.
 * Ruta: POST /mensajes (mensajes.store) cuando el mensaje es circular.
 */
class LogWhatsAppSender implements WhatsAppSender
{
    public function enviar(string $telefono, string $mensaje): void
    {
        Log::info('WhatsApp simulado (sin servicio configurado).', [
            'telefono' => $telefono,
            'mensaje' => $mensaje,
        ]);
    }
}
