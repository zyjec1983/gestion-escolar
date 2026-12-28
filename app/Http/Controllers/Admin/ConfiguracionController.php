<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use App\Models\Institucion;
use App\Support\ConfiguracionNotificaciones;
use App\Support\Tema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ConfiguracionController extends Controller
{
    /**
     * Configuración general del centro.
     *
     * Qué hace: muestra la zona horaria y el sistema de evaluación. Cada
     * sección de configuración vive en su propia vista; si llega un enlace
     * antiguo con ?tab= se redirige a la vista correspondiente.
     * Conecta con: layouts/app (aplica el tema) y layouts/principal (aside).
     * Ruta: GET /admin/configuracion (admin.configuracion.index).
     */
    public function index(Request $request)
    {
        $destinos = [
            'institucion' => 'admin.configuracion.institucion',
            'carrusel' => 'admin.configuracion.carrusel',
            'carrusel-login' => 'admin.configuracion.carrusel-login',
            'apariencia' => 'admin.configuracion.apariencia',
            'notificaciones' => 'admin.configuracion.notificaciones',
        ];

        $destino = $destinos[$request->query('tab')] ?? null;

        if ($destino !== null) {
            return redirect()->route($destino);
        }

        return view('admin.configuracion.index', $this->datosConfiguracion());
    }

    /**
     * Datos de la institución: nombre, subtítulo y logo.
     *
     * Ruta: GET /admin/configuracion/institucion (admin.configuracion.institucion).
     */
    public function institucion()
    {
        return view('admin.configuracion.institucion', $this->datosConfiguracion());
    }

    /**
     * Carrusel de la portada del portal.
     *
     * Ruta: GET /admin/configuracion/carrusel (admin.configuracion.carrusel).
     */
    public function carrusel()
    {
        return view('admin.configuracion.carrusel', $this->datosConfiguracion());
    }

    /**
     * Carrusel de la pantalla de inicio de sesión.
     *
     * Ruta: GET /admin/configuracion/carrusel-login (admin.configuracion.carrusel-login).
     */
    public function carruselLogin()
    {
        return view('admin.configuracion.carrusel-login', $this->datosConfiguracion());
    }

    /**
     * Paleta del menú lateral y tamaño de fuente global.
     *
     * Ruta: GET /admin/configuracion/apariencia (admin.configuracion.apariencia).
     */
    public function apariencia()
    {
        return view('admin.configuracion.apariencia', $this->datosConfiguracion());
    }

    /**
     * Servidor de correo y WhatsApp para las notificaciones.
     *
     * Qué hace: muestra el formulario que guarda el SMTP y el número de
     * WhatsApp institucional. Las credenciales se cifran y nunca se devuelven
     * al navegador; el formulario solo indica si ya están configuradas.
     * Conecta con: App\Support\ConfiguracionNotificaciones y App\Models\Ajuste.
     * Ruta: GET /admin/configuracion/notificaciones (admin.configuracion.notificaciones).
     */
    public function notificaciones()
    {
        $datos = ConfiguracionNotificaciones::datos();

        // Los secretos nunca llegan a la vista: solo se indica si existen para
        // que el formulario muestre el aviso de "ya configurada".
        $datos['mail_password_configurada'] = $datos['notif_mail_password'] !== '';
        $datos['whatsapp_token_configurado'] = $datos['notif_whatsapp_token'] !== '';
        $datos['notif_mail_password'] = '';
        $datos['notif_whatsapp_token'] = '';

        return view('admin.configuracion.notificaciones', [
            'notificaciones' => $datos,
        ]);
    }

    /**
     * Datos compartidos por las vistas de configuración.
     *
     * @return array<string, mixed>
     */
    private function datosConfiguracion(): array
    {
        $slides = HeroSlide::orderBy('orden')->orderBy('id')->get();

        return [
            'institucion' => Institucion::firstOrFail(),
            'desfases' => desfasesHorariosDisponibles(),
            'slides' => $slides,
            // El portal y el login tienen carruseles independientes; se separan
            // para que cada vista muestre sus propias imágenes.
            'slidesInicio' => $slides->whereIn('ubicacion', ['inicio', 'ambos'])->values(),
            'slidesLogin' => $slides->whereIn('ubicacion', ['login', 'ambos'])->values(),
            'tema' => Tema::actual(),
            'paletas' => Tema::paletas(),
            'fuentes' => Tema::fuentes(),
        ];
    }

    /**
     * Guarda nombre, subtítulo y logo institucional.
     *
     * Qué hace: valida los datos y reemplaza el logo en el disco público.
     * El nombre y el logo alimentan el inicio, el login, el menú lateral y el
     * favicon de las pestañas (Institucion::logoUrl con cache-busting).
     * Conecta con: App\Models\Institucion y AppServiceProvider (vista compartida).
     * Ruta: POST /admin/configuracion/institucion (admin.configuracion.institucion.update).
     */
    public function updateInstitucion(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'subtitulo' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'quitar_logo' => 'boolean',
        ], [
            'nombre.required' => 'El nombre de la institución es obligatorio.',
            'logo.image' => 'El logo debe ser una imagen PNG, JPG o WEBP.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
        ]);

        $institucion = Institucion::firstOrFail();

        $data = [
            'nombre' => $validated['nombre'],
            'subtitulo' => $validated['subtitulo'] ?? null,
        ];

        if ($request->hasFile('logo')) {
            if ($institucion->logo_path) {
                Storage::disk('public')->delete($institucion->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('institucion', 'public');
        } elseif ($request->boolean('quitar_logo') && $institucion->logo_path) {
            Storage::disk('public')->delete($institucion->logo_path);
            $data['logo_path'] = null;
        }

        $institucion->update($data);

        return back()->with(
            'success',
            'Datos de la institución actualizados. El nombre y el logo se aplican al inicio, al login y a las pestañas.'
        );
    }

    public function updateSistemaEvaluacion(Request $request)
    {
        $validated = $request->validate([
            'sistema_evaluacion' => 'required|in:quimestre,trimestre',
        ]);

        $institucion = Institucion::firstOrFail();
        $institucion->update($validated);

        $label = $validated['sistema_evaluacion'] === 'quimestre' ? 'Quimestre' : 'Trimestre';

        return back()->with('success', "Sistema de evaluación actualizado a {$label}.");
    }

    /**
     * Cambia el desfase horario del centro. Aplica a todas las fechas que
     * registra la aplicación, incluidas las horas de envío de los mensajes.
     */
    public function updateZonaHoraria(Request $request)
    {
        $permitidos = array_map(
            fn (array $d) => valorDesfaseHorario($d['minutos']),
            desfasesHorariosDisponibles()
        );

        $validated = $request->validate([
            'zona_horaria' => ['required', 'string', Rule::in($permitidos)],
        ], [
            'zona_horaria.in' => 'El desfase seleccionado no es válido.',
        ]);

        Institucion::firstOrFail()->update($validated);

        $texto = formatearDesfase(minutosDesfaseZona($validated['zona_horaria']));

        return back()->with('success', "Zona horaria actualizada a {$texto}.");
    }

    /**
     * Guarda la apariencia elegida por el administrador.
     *
     * Qué hace: valida una de las 10 paletas del aside y uno de los tamaños de
     * fuente tipo Word; luego los persiste en `ajustes` para TODOS los roles.
     * Conecta con: App\Support\Tema, App\Models\Ajuste y layouts/app.
     * Ruta: POST /admin/configuracion/apariencia (admin.configuracion.apariencia).
     */
    public function updateApariencia(Request $request)
    {
        $validated = $request->validate([
            'tema' => ['required', 'string', Rule::in(array_keys(Tema::paletas()))],
            'fuente_pt' => ['required', 'string', Rule::in(array_keys(Tema::fuentes()))],
        ], [
            'tema.in' => 'La combinación de colores seleccionada no es válida.',
            'fuente_pt.in' => 'El tamaño de fuente seleccionado no es válido.',
        ]);

        Tema::guardar($validated['tema'], $validated['fuente_pt']);

        $nombre = Tema::paletas()[$validated['tema']]['nombre'];

        return back()->with(
            'success',
            "Apariencia actualizada: {$nombre}, fuente de {$validated['fuente_pt']} pt. Se aplica a todos los roles."
        );
    }

    /**
     * Guarda el SMTP y el número de WhatsApp para las notificaciones.
     *
     * Qué hace: valida el formulario, cifra la contraseña y el token, y los
     * persiste en `ajustes`. Luego aplica el correo en esta misma petición para
     * que cualquier envío posterior use el servidor recién configurado.
     * Conecta con: App\Support\ConfiguracionNotificaciones, App\Models\Ajuste
     * y App\Services\WhatsApp\*.
     * Ruta: POST /admin/configuracion/notificaciones (admin.configuracion.notificaciones.update).
     */
    public function updateNotificaciones(Request $request)
    {
        $validated = $request->validate([
            'mail_habilitado' => 'boolean',
            'mail_host' => 'nullable|required_if:mail_habilitado,1|string|max:255',
            'mail_port' => 'nullable|required_if:mail_habilitado,1|integer|between:1,65535',
            'mail_cifrado' => 'required|in:tls,ssl,ninguno',
            'mail_usuario' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'quitar_password' => 'boolean',
            'mail_remitente' => 'nullable|required_if:mail_habilitado,1|email|max:255',
            'mail_remitente_nombre' => 'nullable|string|max:255',
            'whatsapp_habilitado' => 'boolean',
            'whatsapp_numero' => ['nullable', 'required_if:whatsapp_habilitado,1', 'string', 'max:30', 'regex:/^\+?[0-9\s\-()]{7,30}$/'],
            'whatsapp_webhook' => 'nullable|url|max:500',
            'whatsapp_token' => 'nullable|string|max:500',
            'quitar_token' => 'boolean',
        ], [
            'mail_host.required_if' => 'Indica el servidor SMTP cuando el envío de correo está activo.',
            'mail_port.required_if' => 'Indica el puerto SMTP cuando el envío de correo está activo.',
            'mail_port.integer' => 'El puerto SMTP debe ser un número.',
            'mail_port.between' => 'El puerto SMTP debe estar entre 1 y 65535.',
            'mail_remitente.required_if' => 'Indica el correo remitente cuando el envío está activo.',
            'mail_remitente.email' => 'El correo remitente no tiene un formato válido.',
            'whatsapp_numero.required_if' => 'Indica el número de WhatsApp cuando el envío está activo.',
            'whatsapp_numero.regex' => 'El número de WhatsApp solo puede tener dígitos, espacios, guiones, paréntesis y el signo +.',
            'whatsapp_webhook.url' => 'La URL del servicio de WhatsApp no es válida.',
        ]);

        ConfiguracionNotificaciones::guardarCorreo([
            'mail_habilitado' => $request->boolean('mail_habilitado'),
            'mail_host' => $validated['mail_host'] ?? '',
            'mail_port' => $validated['mail_port'] ?? '',
            'mail_cifrado' => $validated['mail_cifrado'],
            'mail_usuario' => $validated['mail_usuario'] ?? '',
            'mail_password' => $validated['mail_password'] ?? '',
            'quitar_password' => $request->boolean('quitar_password'),
            'mail_remitente' => $validated['mail_remitente'] ?? '',
            'mail_remitente_nombre' => $validated['mail_remitente_nombre'] ?? '',
        ]);

        ConfiguracionNotificaciones::guardarWhatsapp([
            'whatsapp_habilitado' => $request->boolean('whatsapp_habilitado'),
            'whatsapp_numero' => $validated['whatsapp_numero'] ?? '',
            'whatsapp_webhook' => $validated['whatsapp_webhook'] ?? '',
            'whatsapp_token' => $validated['whatsapp_token'] ?? '',
            'quitar_token' => $request->boolean('quitar_token'),
        ]);

        ConfiguracionNotificaciones::aplicarCorreo();

        return back()->with(
            'success',
            'Configuración de notificaciones guardada. Los datos se aplican al envío de correos y mensajes de WhatsApp.'
        );
    }
}
