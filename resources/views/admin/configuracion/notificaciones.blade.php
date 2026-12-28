@extends('layouts.principal')

@section('titulo', 'Notificaciones')

{{--
    Configuración de notificaciones.

    Qué hace: permite guardar el servidor SMTP y el número de WhatsApp que usan
    las circulares y demás avisos. La contraseña y el token se cifran en la
    base; si se dejan vacíos se conserva el valor anterior.
    Conecta con: Admin\ConfiguracionController@updateNotificaciones,
    App\Support\ConfiguracionNotificaciones y layouts/principal.blade.php.
    Rutas: GET/POST /admin/configuracion/notificaciones.
--}}
@section('contenido')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="mb-1"><i class="bi bi-envelope-paper me-2"></i>Notificaciones</h4>
        <p class="text-muted small mb-0">
            Servidor de correo (SMTP) y número de WhatsApp para el envío de circulares y avisos institucionales.
        </p>
    </div>

    @include('admin.configuracion._mensajes')

    @if(($notificaciones['notif_mail_habilitado'] ?? '0') !== '1')
    <div class="alert alert-warning py-2 small">
        <i class="bi bi-info-circle me-1"></i>
        El correo está en modo de prueba: los mensajes se escriben en el registro del sistema hasta que actives el SMTP.
    </div>
    @endif

    <form method="POST" action="{{ route('admin.configuracion.notificaciones.update') }}">
        @csrf

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card shadow-sm h-100">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-envelope-at me-1"></i>Correo electrónico (SMTP)</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Datos del servidor que entrega los correos. Puedes obtenerlos del proveedor de tu correo
                            institucional (Gmail, Outlook, Zoho, hosting propio, etc.).
                        </p>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="mail_habilitado"
                                id="mail_habilitado" value="1"
                                @checked(old('mail_habilitado', $notificaciones['notif_mail_habilitado'] ?? '0') == '1')>
                            <label class="form-check-label fw-semibold" for="mail_habilitado">
                                Enviar correos por este servidor SMTP
                            </label>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="mail_host" class="form-label fw-semibold">Servidor SMTP</label>
                                <input type="text" name="mail_host" id="mail_host" class="form-control"
                                    value="{{ old('mail_host', $notificaciones['notif_mail_host'] ?? '') }}"
                                    placeholder="smtp.gmail.com" maxlength="255">
                                @error('mail_host')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label for="mail_port" class="form-label fw-semibold">Puerto</label>
                                <input type="number" name="mail_port" id="mail_port" class="form-control"
                                    value="{{ old('mail_port', $notificaciones['notif_mail_port'] ?? '587') }}"
                                    min="1" max="65535">
                                @error('mail_port')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="row g-3 mt-0">
                            <div class="col-md-6">
                                <label for="mail_cifrado" class="form-label fw-semibold">Cifrado</label>
                                <select name="mail_cifrado" id="mail_cifrado" class="form-select">
                                    @foreach(['tls' => 'TLS / STARTTLS (recomendado)', 'ssl' => 'SSL (puerto 465)', 'ninguno' => 'Sin cifrado'] as $valor => $etiqueta)
                                        <option value="{{ $valor }}"
                                            @selected(old('mail_cifrado', $notificaciones['notif_mail_cifrado'] ?? 'tls') === $valor)>
                                            {{ $etiqueta }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('mail_cifrado')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="mail_usuario" class="form-label fw-semibold">Usuario</label>
                                <input type="text" name="mail_usuario" id="mail_usuario" class="form-control"
                                    value="{{ old('mail_usuario', $notificaciones['notif_mail_usuario'] ?? '') }}"
                                    placeholder="notificaciones@colegio.edu.ec" maxlength="255" autocomplete="off">
                                @error('mail_usuario')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="mail_password" class="form-label fw-semibold">Contraseña</label>
                            <input type="password" name="mail_password" id="mail_password" class="form-control"
                                placeholder="{{ ($notificaciones['mail_password_configurada'] ?? false) ? 'Ya está configurada; déjala vacía para conservarla' : 'Contraseña o clave de aplicación' }}"
                                maxlength="255" autocomplete="new-password">
                            <div class="form-text">
                                Se guarda cifrada. Si dejas el campo vacío se conserva la contraseña actual.
                            </div>
                            @error('mail_password')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                            @if($notificaciones['mail_password_configurada'] ?? false)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="quitar_password" id="quitar_password" value="1">
                                <label class="form-check-label small" for="quitar_password">Borrar la contraseña guardada</label>
                            </div>
                            @endif
                        </div>

                        <hr class="my-4">

                        <h6 class="mb-3"><i class="bi bi-person-lines-fill me-1"></i>Remitente</h6>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="mail_remitente" class="form-label fw-semibold">Correo remitente</label>
                                <input type="email" name="mail_remitente" id="mail_remitente" class="form-control"
                                    value="{{ old('mail_remitente', $notificaciones['notif_mail_remitente'] ?? '') }}"
                                    placeholder="notificaciones@colegio.edu.ec" maxlength="255">
                                @error('mail_remitente')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="mail_remitente_nombre" class="form-label fw-semibold">Nombre visible</label>
                                <input type="text" name="mail_remitente_nombre" id="mail_remitente_nombre" class="form-control"
                                    value="{{ old('mail_remitente_nombre', $notificaciones['notif_mail_remitente_nombre'] ?? '') }}"
                                    placeholder="Unidad Educativa" maxlength="255">
                                @error('mail_remitente_nombre')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-whatsapp me-1"></i>WhatsApp</h6>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Número institucional que se usa como remitente de los avisos. Para enviarlos de verdad
                            configura la URL del servicio o pasarela de WhatsApp.
                        </p>

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" name="whatsapp_habilitado"
                                id="whatsapp_habilitado" value="1"
                                @checked(old('whatsapp_habilitado', $notificaciones['notif_whatsapp_habilitado'] ?? '0') == '1')>
                            <label class="form-check-label fw-semibold" for="whatsapp_habilitado">
                                Enviar avisos por WhatsApp
                            </label>
                        </div>

                        <div class="mb-3">
                            <label for="whatsapp_numero" class="form-label fw-semibold">Número de WhatsApp</label>
                            <input type="text" name="whatsapp_numero" id="whatsapp_numero" class="form-control"
                                value="{{ old('whatsapp_numero', $notificaciones['notif_whatsapp_numero'] ?? '') }}"
                                placeholder="+593 99 999 9999" maxlength="30">
                            <div class="form-text">Incluye el código del país, por ejemplo +593 para Ecuador.</div>
                            @error('whatsapp_numero')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="whatsapp_webhook" class="form-label fw-semibold">URL del servicio (opcional)</label>
                            <input type="url" name="whatsapp_webhook" id="whatsapp_webhook" class="form-control"
                                value="{{ old('whatsapp_webhook', $notificaciones['notif_whatsapp_webhook'] ?? '') }}"
                                placeholder="https://api.tu-proveedor.com/whatsapp" maxlength="500">
                            <div class="form-text">
                                Sin URL, los mensajes se registran en el log (modo de prueba) para que puedas validar el flujo.
                            </div>
                            @error('whatsapp_webhook')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-2">
                            <label for="whatsapp_token" class="form-label fw-semibold">Token del servicio (opcional)</label>
                            <input type="password" name="whatsapp_token" id="whatsapp_token" class="form-control"
                                placeholder="{{ ($notificaciones['whatsapp_token_configurado'] ?? false) ? 'Ya está configurado; déjalo vacío para conservarlo' : 'Token o clave de la API' }}"
                                maxlength="500" autocomplete="new-password">
                            <div class="form-text">Se guarda cifrado. Si lo dejas vacío se conserva el token actual.</div>
                            @error('whatsapp_token')<div class="text-danger small mt-1">{{ $message }}</div>@enderror

                            @if($notificaciones['whatsapp_token_configurado'] ?? false)
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="quitar_token" id="quitar_token" value="1">
                                <label class="form-check-label small" for="quitar_token">Borrar el token guardado</label>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h6 class="mb-0"><i class="bi bi-info-circle me-1"></i>Estado actual</h6>
                    </div>
                    <div class="card-body small">
                        <dl class="row mb-0">
                            <dt class="col-5">Correo SMTP</dt>
                            <dd class="col-7">
                                @if(($notificaciones['notif_mail_habilitado'] ?? '0') === '1' && ($notificaciones['notif_mail_host'] ?? '') !== '')
                                    <span class="badge text-bg-success">Activo</span>
                                @else
                                    <span class="badge text-bg-secondary">Modo de prueba</span>
                                @endif
                            </dd>

                            <dt class="col-5">WhatsApp</dt>
                            <dd class="col-7">
                                @if(($notificaciones['notif_whatsapp_habilitado'] ?? '0') === '1')
                                    @if(($notificaciones['notif_whatsapp_webhook'] ?? '') !== '')
                                        <span class="badge text-bg-success">Activo con servicio</span>
                                    @else
                                        <span class="badge text-bg-warning text-dark">Activo en modo de prueba</span>
                                    @endif
                                @else
                                    <span class="badge text-bg-secondary">Desactivado</span>
                                @endif
                            </dd>

                            <dt class="col-5">Número</dt>
                            <dd class="col-7 mb-0">{{ ($notificaciones['notif_whatsapp_numero'] ?? '') ?: 'Sin configurar' }}</dd>
                        </dl>
                    </div>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i>Guardar notificaciones
            </button>
            <a href="{{ route('admin.configuracion.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>Volver a Configuración
            </a>
        </div>
    </form>
</div>
@endsection
