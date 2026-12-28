<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\Institucion;
use App\Models\Mensaje;
use App\Models\SiteContent;
use App\Models\User;
use App\Notifications\Channels\SmsChannel;
use App\Notifications\Channels\WhatsAppChannel;
use App\Notifications\CircularRecibida;
use App\Services\WhatsApp\WhatsAppSender;
use App\Support\ConfiguracionNotificaciones;
use App\Support\Tema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

/**
 * Pruebas de la configuración de notificaciones y de la caché de consultas.
 *
 * Qué hace: valida el formulario de SMTP/WhatsApp, el cifrado de secretos, la
 * aplicación del correo en tiempo de ejecución, el canal WhatsApp y la
 * invalidación de las cachés de institución, tema y contenido del portal.
 * Conecta con: ConfiguracionNotificaciones, ConfiguracionController,
 * CircularRecibida, Institucion, Tema y SiteContent.
 * Rutas: GET/POST /admin/configuracion/notificaciones y GET /admin/sitio.
 */
class ConfiguracionNotificacionesTest extends TestCase
{
    use RefreshDatabase;

    /** Crea la institución y devuelve un administrador. */
    private function admin(): User
    {
        $institucion = Institucion::factory()->create();

        return User::factory()->admin()->create(['institucion_id' => $institucion->id]);
    }

    public function test_admin_guarda_smtp_y_whatsapp_con_secretos_cifrados(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.configuracion.notificaciones.update'), [
                'mail_habilitado' => '1',
                'mail_host' => 'smtp.ejemplo.com',
                'mail_port' => '587',
                'mail_cifrado' => 'tls',
                'mail_usuario' => 'avisos@ejemplo.com',
                'mail_password' => 'clave-secreta',
                'mail_remitente' => 'avisos@ejemplo.com',
                'mail_remitente_nombre' => 'Colegio Ejemplo',
                'whatsapp_habilitado' => '1',
                'whatsapp_numero' => '+593 99 123 4567',
                'whatsapp_webhook' => 'https://api.ejemplo.com/whatsapp',
                'whatsapp_token' => 'token-secreto',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ajustes', [
            'clave' => 'notif_mail_host',
            'valor' => 'smtp.ejemplo.com',
        ]);
        $this->assertDatabaseHas('ajustes', [
            'clave' => 'notif_whatsapp_numero',
            'valor' => '+593 99 123 4567',
        ]);

        $password = (string) Ajuste::obtener('notif_mail_password');
        $token = (string) Ajuste::obtener('notif_whatsapp_token');

        $this->assertNotSame('clave-secreta', $password);
        $this->assertNotSame('token-secreto', $token);
        $this->assertSame('clave-secreta', Crypt::decryptString($password));
        $this->assertSame('token-secreto', Crypt::decryptString($token));
    }

    public function test_el_formulario_no_expone_los_secretos_y_muestra_el_numero(): void
    {
        $admin = $this->admin();

        ConfiguracionNotificaciones::guardarCorreo([
            'mail_habilitado' => true,
            'mail_host' => 'smtp.ejemplo.com',
            'mail_port' => '587',
            'mail_cifrado' => 'tls',
            'mail_usuario' => 'avisos@ejemplo.com',
            'mail_password' => 'clave-secreta',
            'mail_remitente' => 'avisos@ejemplo.com',
        ]);
        ConfiguracionNotificaciones::guardarWhatsapp([
            'whatsapp_habilitado' => true,
            'whatsapp_numero' => '+593 99 123 4567',
            'whatsapp_webhook' => 'https://api.ejemplo.com/whatsapp',
            'whatsapp_token' => 'token-secreto',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.configuracion.notificaciones'))
            ->assertOk()
            ->assertSee('Notificaciones')
            ->assertSee('+593 99 123 4567')
            ->assertSee('Ya está configurada')
            ->assertDontSee('clave-secreta')
            ->assertDontSee('token-secreto');
    }

    public function test_dejar_vacio_el_password_conserva_el_anterior(): void
    {
        ConfiguracionNotificaciones::guardarCorreo([
            'mail_habilitado' => true,
            'mail_host' => 'smtp.ejemplo.com',
            'mail_password' => 'primera-clave',
        ]);

        ConfiguracionNotificaciones::guardarCorreo([
            'mail_habilitado' => true,
            'mail_host' => 'smtp.ejemplo.com',
            'mail_password' => '',
        ]);

        $this->assertSame('primera-clave', ConfiguracionNotificaciones::datos()['notif_mail_password']);
    }

    public function test_valida_los_datos_obligatorios_al_activar_el_correo(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.configuracion.notificaciones.update'), [
                'mail_habilitado' => '1',
                'mail_cifrado' => 'tls',
            ])
            ->assertSessionHasErrors(['mail_host', 'mail_port', 'mail_remitente']);

        $this->assertDatabaseMissing('ajustes', ['clave' => 'notif_mail_host']);
    }

    public function test_la_configuracion_smtp_se_aplica_al_mailer(): void
    {
        ConfiguracionNotificaciones::guardarCorreo([
            'mail_habilitado' => true,
            'mail_host' => 'smtp.ejemplo.com',
            'mail_port' => '465',
            'mail_cifrado' => 'ssl',
            'mail_usuario' => 'usuario',
            'mail_password' => 'clave',
            'mail_remitente' => 'remitente@ejemplo.com',
            'mail_remitente_nombre' => 'Colegio Ejemplo',
        ]);

        ConfiguracionNotificaciones::aplicarCorreo();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.ejemplo.com', config('mail.mailers.smtp.host'));
        $this->assertSame(465, config('mail.mailers.smtp.port'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('remitente@ejemplo.com', config('mail.from.address'));
        $this->assertSame('Colegio Ejemplo', config('mail.from.name'));
    }

    public function test_whatsapp_reemplaza_al_sms_cuando_esta_activo(): void
    {
        ConfiguracionNotificaciones::guardarWhatsapp([
            'whatsapp_habilitado' => true,
            'whatsapp_numero' => '+593 99 123 4567',
            'whatsapp_webhook' => 'https://api.ejemplo.com/whatsapp',
        ]);

        $estudiante = User::factory()->estudiante()->create(['telefono' => '0999999999']);
        $notificacion = new CircularRecibida(new Mensaje);

        $canales = $notificacion->via($estudiante);

        $this->assertContains('mail', $canales);
        $this->assertContains(WhatsAppChannel::class, $canales);
        $this->assertNotContains(SmsChannel::class, $canales);
    }

    public function test_sin_whatsapp_activo_se_mantiene_el_sms(): void
    {
        $estudiante = User::factory()->estudiante()->create(['telefono' => '0999999999']);
        $notificacion = new CircularRecibida(new Mensaje);

        $canales = $notificacion->via($estudiante);

        $this->assertContains(SmsChannel::class, $canales);
        $this->assertNotContains(WhatsAppChannel::class, $canales);
    }

    public function test_el_canal_whatsapp_usa_el_telefono_y_el_texto_institucional(): void
    {
        $estudiante = User::factory()->estudiante()->create(['telefono' => '0966666666']);

        $fake = new class implements WhatsAppSender
        {
            public array $enviados = [];

            public function enviar(string $telefono, string $mensaje): void
            {
                $this->enviados[] = compact('telefono', 'mensaje');
            }
        };

        (new WhatsAppChannel($fake))->send($estudiante, new CircularRecibida(new Mensaje));

        $this->assertCount(1, $fake->enviados);
        $this->assertSame('0966666666', $fake->enviados[0]['telefono']);
        $this->assertSame(CircularRecibida::TEXTO, $fake->enviados[0]['mensaje']);
    }

    public function test_el_formulario_del_sitio_usa_lema_institucional(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.sitio.index'))
            ->assertOk()
            ->assertSee('Lema institucional')
            ->assertDontSee('Lema franciscano');
    }

    public function test_la_institucion_y_el_tema_se_cachean_y_se_invalidan(): void
    {
        $institucion = Institucion::factory()->create(['nombre' => 'Primer nombre']);

        $this->assertSame('Primer nombre', Institucion::actual()?->nombre);

        $institucion->update(['nombre' => 'Segundo nombre']);

        $this->assertSame('Segundo nombre', Institucion::actual()?->nombre);

        Tema::guardar('verde', '14');
        $this->assertSame('verde', Tema::actual()['clave']);
        $this->assertSame('14', Tema::actual()['fuente_pt']);

        Tema::guardar('vino', '16');
        $this->assertSame('vino', Tema::actual()['clave']);
        $this->assertSame('16', Tema::actual()['fuente_pt']);
    }

    public function test_el_contenido_del_portal_se_invalida_al_guardar(): void
    {
        SiteContent::guardar('institucion.lema_franciscano', 'Lema uno');

        $this->assertSame('Lema uno', SiteContent::valor('institucion.lema_franciscano'));

        SiteContent::guardar('institucion.lema_franciscano', 'Lema dos');

        $this->assertSame('Lema dos', SiteContent::valor('institucion.lema_franciscano'));
    }

    public function test_solo_el_admin_accede_a_la_configuracion_de_notificaciones(): void
    {
        $docente = User::factory()->docente()->create();

        $this->actingAs($docente)
            ->get(route('admin.configuracion.notificaciones'))
            ->assertForbidden();
    }
}
