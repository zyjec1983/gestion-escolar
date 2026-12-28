@extends('layouts.principal')

@section('titulo', 'Mensajes')

@section('contenido')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h4 class="mb-0"><i class="bi bi-envelope me-2"></i>Mensajes</h4>
        <p class="text-muted mb-0">Bandeja de mensajes con docentes, estudiantes y representantes.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-danger btn-sm" type="button" id="btnEliminarSel" disabled>
            <i class="bi bi-trash me-1"></i> Eliminar seleccionados
        </button>
        <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#modalNuevo">
            <i class="bi bi-pencil-square me-1"></i> Redactar
        </button>
    </div>
</div>

@if(session('exito'))
    <div id="swal-success" data-message="{{ session('exito') }}" class="d-none"></div>
@endif

<ul class="nav nav-pills mb-2">
    <li class="nav-item">
        <span class="nav-link active">
            Conversaciones
            @if($no_leidos_total > 0)
                <span class="badge bg-danger ms-1">{{ $no_leidos_total }}</span>
            @endif
        </span>
    </li>
    <li class="nav-item align-self-center ms-3">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="selTodos">
            <label class="form-check-label small" for="selTodos">Seleccionar todos</label>
        </div>
    </li>
</ul>

<div class="card shadow-sm">
    <div class="row g-0">
        <div class="col-12 col-lg-5 col-xl-4 border-end" id="colLista">
            <div class="lista-hilos" style="max-height: 72vh; overflow-y: auto; display: grid; grid-template-columns: 40px minmax(0, 1fr); align-content: start;">
                @forelse($hilos as $hilo)
                    <div class="thread-cell text-center py-3 {{ $hilo['no_leidos'] > 0 ? 'bg-light' : '' }} {{ request()->query('hilo') == $hilo['id'] ? 'thread-active' : '' }}" style="grid-column: 1;">
                        <input type="checkbox" class="form-check-input sel-hilo" value="{{ $hilo['id'] }}" onclick="event.stopPropagation()">
                    </div>
                    <div class="thread-cell py-2 thread-click {{ request()->query('hilo') == $hilo['id'] ? 'thread-active' : '' }} {{ $hilo['no_leidos'] > 0 ? 'bg-light' : '' }}"
                         data-id="{{ $hilo['id'] }}" data-url="{{ route('mensajes.conversacion', $hilo['id']) }}" style="grid-column: 2; cursor: pointer; min-width: 0;">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-person-circle fs-4 me-2 text-secondary"></i>
                            <div class="flex-grow-1 overflow-hidden">
                                <div class="small text-muted mb-1">{{ $hilo['fecha'] }}</div>
                                <div class="d-flex justify-content-between">
                                    <strong class="text-truncate {{ $hilo['no_leidos'] > 0 ? 'fw-bold' : 'fw-normal' }}">{{ $hilo['interlocutor'] }}</strong>
                                </div>
                                <div class="text-truncate small">
                                    <span class="{{ $hilo['no_leidos'] > 0 ? 'fw-bold' : 'fw-normal' }}">{{ $hilo['ultimo_asunto'] }}</span>
                                    @if($hilo['contexto_nombre']) <span class="badge bg-light text-dark border ms-1">Sobre {{ $hilo['contexto_nombre'] }}</span> @endif
                                </div>
                                @if($hilo['ultimo_cuerpo'])
                                    <div class="text-truncate text-muted small">{{ $hilo['ultimo_cuerpo'] }}</div>
                                @endif
                            </div>
                            @if($hilo['no_leidos'] > 0)
                                <span class="badge rounded-pill bg-danger ms-2">{{ $hilo['no_leidos'] }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="text-center text-muted py-5" style="grid-column: 1 / -1;">
                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                        No hay mensajes en esta carpeta.
                    </div>
                @endforelse
            </div>
        </div>
        <div class="col-12 col-lg-7 col-xl-8 d-none d-lg-flex flex-column border-start" id="colPanel" data-hilo-abierto="{{ $datosHilo ? '1' : '0' }}" style="height: 72vh;">
            <div class="border-bottom p-1 bg-light d-lg-none">
                <button type="button" class="btn btn-sm btn-outline-secondary" id="btnVolverLista">
                    <i class="bi bi-arrow-left me-1"></i> Conversaciones
                </button>
            </div>
            <div id="panelLectura" class="flex-grow-1 d-flex flex-column overflow-hidden" style="min-height: 0;">
                @if($datosHilo)
                    @include('mensajes._conversacion', $datosHilo + ['retorno' => route('mensajes.index', ['hilo' => $datosHilo['anchor_id']])])
                @else
                    <div class="flex-grow-1 d-flex align-items-center justify-content-center text-muted p-4">
                        <div class="text-center">
                            <i class="bi bi-envelope-open fs-1 mb-2 d-block"></i>
                            Seleccione un mensaje para leer la conversación.
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<form id="frmEliminar" method="POST" action="{{ route('mensajes.destroy') }}">
    @csrf
    @method('DELETE')
</form>

<div class="modal fade" id="modalNuevo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('mensajes.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-pencil-square me-1"></i>Nuevo mensaje</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($compositor['rol'] === 'DOCENTE')
                        <div class="row g-2 mb-2">
                            <div class="col-md-5">
                                <label class="form-label">Curso / Nivel</label>
                                <select id="compClase" class="form-select">
                                    <option value="">Seleccione curso...</option>
                                    @foreach($compositor['clases'] as $clase)
                                        <option value="{{ $clase['id'] }}">{{ $clase['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Estudiante</label>
                                <select id="compEstudiante" class="form-select" disabled>
                                    <option value="">Seleccione estudiante...</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Representante legal</label>
                                <div id="compRepresentanteBox" class="border rounded px-2 py-1 bg-light small" style="min-height: 38px;">
                                    <strong id="compRepresentanteNombre" class="text-muted">—</strong>
                                </div>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Enviar a:</label>
                            <div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" class="form-check-input" name="tipo_destinatario" id="compARep" value="representante" checked>
                                    <label class="form-check-label" for="compARep">Representante legal</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input type="radio" class="form-check-input" name="tipo_destinatario" id="compAEst" value="estudiante">
                                    <label class="form-check-label" for="compAEst">Estudiante</label>
                                </div>
                            </div>
                        </div>
                    @elseif(in_array($compositor['rol'], ['RECTORA', 'VICERRECTORA', 'SECRETARIA', 'INSPECCION']))
                        @php $esDirectivoCompositor = in_array($compositor['rol'], ['RECTORA', 'VICERRECTORA'], true); @endphp
                        @if($esDirectivoCompositor)
                            <div id="boxDirectivoIndividual" class="mb-2">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-5">
                                        <label for="dirCurso" class="form-label">Curso</label>
                                        <select id="dirCurso" class="form-select">
                                            <option value="">Seleccione curso...</option>
                                            @foreach($compositor['cursos'] as $curso)
                                                <option value="{{ $curso['id'] }}">{{ $curso['nombre'] }} ({{ $curso['alumnos']->count() }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="dirAlumno" class="form-label">Estudiante</label>
                                        <select id="dirAlumno" class="form-select" disabled>
                                            <option value="">Seleccione estudiante...</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Representante legal</label>
                                        <div class="border rounded px-2 py-1 bg-light small" style="min-height: 38px;">
                                            <strong id="dirRepresentante" class="text-muted">—</strong>
                                        </div>
                                    </div>
                                </div>
                                <input type="hidden" name="alumno_id" id="dirAlumnoId" value="">
                                <div class="alert alert-info py-2 px-3 small mb-0">
                                    <i class="bi bi-info-circle me-1"></i>
                                    Rectorado y Vicerrectorado envían mensajes únicamente al representante legal del estudiante seleccionado.
                                </div>
                            </div>
                        @endif

                        <div class="mb-2">
                            <label for="compAlcance" class="form-label fw-semibold">Alcance de envío</label>
                            <select name="alcance" id="compAlcance" class="form-select">
                                @if($esDirectivoCompositor)
                                    <option value="">Un representante legal (por estudiante)</option>
                                @else
                                    <option value="">Seleccione alcance...</option>
                                    <option value="estudiante">Un estudiante y su representante</option>
                                @endif
                                <option value="curso">Todos los de un curso</option>
                                <option value="nivel">Todos de un nivel educativo</option>
                                <option value="comunidad">Toda la comunidad educativa</option>
                            </select>
                        </div>

                        <div id="boxEstudianteIns" class="d-none">
                            <div class="row g-2 mb-2">
                                <div class="col-md-4">
                                    <label for="insCurso" class="form-label">Curso</label>
                                    <select id="insCurso" class="form-select"></select>
                                </div>
                                <div class="col-md-4">
                                    <label for="insParalelo" class="form-label">Paralelo</label>
                                    <select id="insParalelo" class="form-select" disabled></select>
                                </div>
                                <div class="col-md-4">
                                    <label for="insAlumno" class="form-label">Estudiante</label>
                                    <select name="alumno_id" id="insAlumno" class="form-select" disabled></select>
                                </div>
                            </div>
                        </div>

                        <div id="boxCursoIns" class="d-none mb-2">
                            <label for="insCursoBatch" class="form-label">Curso</label>
                            <select name="curso_id" id="insCursoBatch" class="form-select">
                                <option value="">Seleccione curso...</option>
                                @foreach($compositor['cursos'] as $c)
                                    <option value="{{ $c['id'] }}">{{ $c['nombre'] }} ({{ $c['total_alumnos'] }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div id="boxNivelIns" class="d-none mb-2">
                            <label for="insNivel" class="form-label">Nivel educativo</label>
                            <select name="nivel_educativo" id="insNivel" class="form-select">
                                <option value="basica">Básica ({{ $compositor['cursos']->where('es_bachillerato', false)->sum('total_alumnos') }} estudiantes)</option>
                                <option value="bachillerato">Bachillerato ({{ $compositor['cursos']->where('es_bachillerato', true)->sum('total_alumnos') }} estudiantes)</option>
                            </select>
                        </div>

                        <div id="boxComunidadIns" class="d-none mb-2">
                            <div class="alert alert-info py-2 px-3 small mb-0">
                                @if($esDirectivoCompositor)
                                    Llegará a todos los representantes legales del centro.
                                @else
                                    Llegará a todos los estudiantes, representantes, docentes y autoridades del centro.
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label">Estudiante / Curso</label>
                                <select id="compCurso" class="form-select">
                                    <option value="">Seleccione estudiante...</option>
                                    @foreach($compositor['cursos'] as $curso)
                                        <option value="{{ $curso['id'] }}">{{ $curso['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Materia</label>
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary w-100 text-start text-truncate dropdown-toggle"
                                            type="button" id="compDestinoBtn"
                                            data-bs-toggle="dropdown" data-bs-auto-close="true" aria-expanded="false">
                                        Seleccione materia...
                                    </button>
                                    <ul class="dropdown-menu w-100 shadow" id="compDestinoMenu"
                                        style="max-height: 320px; overflow-y: auto;"></ul>
                                </div>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <label class="form-label">Docente</label>
                                <select id="compNombre" class="form-select" disabled>
                                    <option value="">Seleccione materia...</option>
                                </select>
                            </div>
                        </div>
                    @endif
                    <input type="hidden" name="destinatario_id" id="composerDestinatario" value="">
                    <input type="hidden" name="contexto_estudiante_id" id="composerContexto" value="">
                    <input type="hidden" name="retorno" value="{{ route('mensajes.index', ['hilo' => request()->query('hilo')]) }}">
                    <small class="text-muted" id="compAyuda"></small>
                    <hr>
                    <div class="mb-3">
                        <label class="form-label">Asunto</label>
                        <input type="text" name="asunto" class="form-control" maxlength="255" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mensaje</label>
                        <textarea name="cuerpo_contenido" rows="4" class="form-control"></textarea>
                    </div>
                    {{-- Solo las autoridades pueden enviar circulares con aviso por correo y SMS. --}}
                    @if(in_array($compositor['rol'], ['RECTORA', 'VICERRECTORA', 'SECRETARIA', 'INSPECCION'], true))
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="es_circular" id="esCircular" value="1">
                            <label class="form-check-label fw-semibold" for="esCircular">
                                Enviar como circular (correo y SMS)
                            </label>
                            <div class="form-text">
                                Se enviará el aviso institucional al correo y al celular registrados del destinatario.
                            </div>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">Adjunto (opcional, imágenes o PDF, máx. 5 MB)</label>
                        <input type="file" name="adjunto" class="form-control" accept=".pdf,image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i> Enviar</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var panel = document.getElementById('panelLectura');

    function reiniciarDestinatario() {
        document.getElementById('composerDestinatario').value = '';
        document.getElementById('composerContexto').value = '';
        var ayuda = document.getElementById('compAyuda');
        if (ayuda) ayuda.textContent = '';
    }

    function esMovil() {
        return window.matchMedia('(max-width: 991.98px)').matches;
    }

    function mostrarPanel() {
        if (!esMovil()) return;
        document.getElementById('colLista').classList.add('d-none');
        var pane = document.getElementById('colPanel');
        pane.classList.remove('d-none');
        pane.classList.add('d-flex');
    }

    function volverALista() {
        var pane = document.getElementById('colPanel');
        pane.classList.add('d-none');
        pane.classList.remove('d-flex');
        document.getElementById('colLista').classList.remove('d-none');
    }

    function abrirConversacion(info) {
        var cell = info.closest ? info.closest('.thread-click') : info;
        if (!cell) return;
        var url = cell.dataset.url;
        var hiloId = cell.dataset.id || '';

        document.querySelectorAll('.thread-active').forEach(function (el) { el.classList.remove('thread-active'); });

        fetch(url)
            .then(function (r) { if (!r.ok) throw new Error(); return r.text(); })
            .then(function (html) {
                panel.innerHTML = html;
                document.querySelectorAll('.thread-cell').forEach(function (celda) {
                    var cb = celda.querySelector('input.sel-hilo');
                    if (cb && String(cb.value) === String(hiloId)) celda.classList.add('thread-active');
                });
                if (window.history && window.history.replaceState) {
                    var urlObj = new URL(window.location.href);
                    urlObj.searchParams.set('hilo', hiloId);
                    window.history.replaceState({}, '', urlObj.toString());
                }
                mostrarPanel();
            })
            .catch(function () {
                panel.innerHTML = '<div class="text-center text-muted p-5"><i class="bi bi-exclamation-triangle fs-2 d-block mb-2"></i>No se pudo cargar la conversación.</div>';
                mostrarPanel();
            });
    }

    document.querySelectorAll('.thread-click').forEach(function (cell) {
        cell.addEventListener('click', function (e) {
            if (e.target.closest('a') || e.target.closest('input')) return;
            abrirConversacion(cell);
        });
    });

    var eliminarHiloForm = document.getElementById('frmEliminar');
    document.getElementById('btnEliminarSel').addEventListener('click', function () {
        var seleccion = document.querySelectorAll('.sel-hilo:checked');
        if (!seleccion.length) return;

        window.confirmarAccion('¿Eliminar ' + seleccion.length + ' mensaje(s) de tu bandeja? El otro participante conservará su copia.')
            .then(function (confirmado) {
                if (!confirmado) return;

                eliminarHiloForm.querySelectorAll('input[name="ids[]"]').forEach(function (i) { i.remove(); });
                seleccion.forEach(function (cb) {
                    var inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'ids[]';
                    inp.value = cb.value;
                    eliminarHiloForm.appendChild(inp);
                });
                eliminarHiloForm.submit();
            });
    });

    var selTodos = document.getElementById('selTodos');
    selTodos.addEventListener('change', function () {
        document.querySelectorAll('.sel-hilo').forEach(function (cb) { cb.checked = selTodos.checked; });
        actualizarBotonEliminar();
    });

    document.querySelectorAll('.sel-hilo').forEach(function (cb) {
        cb.addEventListener('change', actualizarBotonEliminar);
    });

    function actualizarBotonEliminar() {
        var n = document.querySelectorAll('.sel-hilo:checked').length;
        document.getElementById('btnEliminarSel').disabled = n === 0;
    }

    var btnVolver = document.getElementById('btnVolverLista');
    if (btnVolver) btnVolver.addEventListener('click', volverALista);

    if (document.getElementById('colPanel').dataset.hiloAbierto === '1') {
        mostrarPanel();
    }

    var comp = @json($compositor);
    var esDirectivoComp = ['RECTORA', 'VICERRECTORA'].indexOf(comp.rol) !== -1;
    var selClase = document.getElementById('compClase');
    if (selClase) {
        var selEstudiante = document.getElementById('compEstudiante');
        var repNombre = document.getElementById('compRepresentanteNombre');
        var radioRep = document.getElementById('compARep');
        var radioEst = document.getElementById('compAEst');
        var estudianteActual = null;

        function claseSeleccionada() {
            return (comp.clases || []).find(function (c) { return String(c.id) === selClase.value; });
        }

        function actualizarDestinatario() {
            if (!estudianteActual) return reiniciarDestinatario();
            var esRep = radioRep.checked;
            var id = esRep ? estudianteActual.representante_id : estudianteActual.estudiante_user_id;
            if (!id) {
                if (esRep) {
                    radioEst.checked = true;
                    id = estudianteActual.estudiante_user_id;
                } else {
                    radioRep.checked = true;
                    id = estudianteActual.representante_id;
                }
            }
            document.getElementById('composerDestinatario').value = id || '';
            document.getElementById('composerContexto').value = estudianteActual.id;
            var ayuda = document.getElementById('compAyuda');
            if (ayuda) {
                ayuda.textContent = id
                    ? 'Se enviará a: ' + (radioRep.checked ? (estudianteActual.representante_nombre || 'Representante') : estudianteActual.label) + ' (Estudiante)'
                    : 'Este contacto no tiene usuario registrado para recibir mensajes.';
            }
        }

        selClase.addEventListener('change', function () {
            selEstudiante.innerHTML = '<option value="">Seleccione estudiante...</option>';
            selEstudiante.disabled = true;
            selEstudiante.value = '';
            repNombre.textContent = '—';
            repNombre.classList.add('text-muted');
            estudianteActual = null;
            reiniciarDestinatario();
            var clase = claseSeleccionada();
            if (!clase) return;
            (clase.estudiantes || []).forEach(function (est) {
                var opt = document.createElement('option');
                opt.value = est.id;
                opt.textContent = est.label;
                selEstudiante.appendChild(opt);
            });
            selEstudiante.disabled = false;
            var ayuda = document.getElementById('compAyuda');
            if (ayuda) ayuda.textContent = 'Seleccione un estudiante para elegir destinatario.';
        });

        selEstudiante.addEventListener('change', function () {
            if (!selEstudiante.value) {
                estudianteActual = null;
                return reiniciarDestinatario();
            }
            var clase = claseSeleccionada();
            estudianteActual = (clase.estudiantes || []).find(function (e) { return String(e.id) === selEstudiante.value; }) || null;
            repNombre.textContent = estudianteActual.representante_nombre || 'Sin representante registrado';
            repNombre.classList.toggle('text-muted', !estudianteActual.representante_nombre);
            radioEst.disabled = !estudianteActual.estudiante_user_id;
            if (!radioEst.disabled && !radioRep.checked && !estudianteActual.representante_id) {
                radioEst.checked = true;
            }
            actualizarDestinatario();
        });

        radioRep.addEventListener('change', actualizarDestinatario);
        radioEst.addEventListener('change', actualizarDestinatario);
    }

    var dirCurso = document.getElementById('dirCurso');
    if (dirCurso) {
        var dirAlumno = document.getElementById('dirAlumno');
        var dirRepresentante = document.getElementById('dirRepresentante');
        var dirAlumnoId = document.getElementById('dirAlumnoId');

        function cursoDirectivo() {
            return (comp.cursos || []).find(function (c) { return String(c.id) === dirCurso.value; }) || null;
        }

        dirCurso.addEventListener('change', function () {
            dirAlumno.innerHTML = '<option value="">Seleccione estudiante...</option>';
            dirAlumno.value = '';
            dirAlumno.disabled = true;
            dirAlumnoId.value = '';
            dirRepresentante.textContent = '—';
            dirRepresentante.classList.add('text-muted');
            reiniciarDestinatario();

            var curso = cursoDirectivo();
            if (!curso) return;

            (curso.alumnos || []).forEach(function (alumno) {
                var opt = document.createElement('option');
                opt.value = alumno.id;
                opt.textContent = alumno.label;
                dirAlumno.appendChild(opt);
            });
            dirAlumno.disabled = !(curso.alumnos || []).length;

            var ayuda = document.getElementById('compAyuda');
            if (ayuda) ayuda.textContent = 'Seleccione un estudiante para ver a su representante legal.';
        });

        dirAlumno.addEventListener('change', function () {
            var curso = cursoDirectivo();
            var alumno = curso
                ? (curso.alumnos || []).find(function (a) { return String(a.id) === dirAlumno.value; })
                : null;

            if (!alumno) {
                dirAlumnoId.value = '';
                dirRepresentante.textContent = '—';
                dirRepresentante.classList.add('text-muted');
                reiniciarDestinatario();
                return;
            }

            dirAlumnoId.value = alumno.id;
            dirRepresentante.textContent = alumno.representante_nombre || 'Sin representante registrado';
            dirRepresentante.classList.toggle('text-muted', !alumno.representante_nombre);

            document.getElementById('composerDestinatario').value = alumno.representante_id || '';
            document.getElementById('composerContexto').value = alumno.id;

            var ayuda = document.getElementById('compAyuda');
            if (ayuda) {
                ayuda.textContent = alumno.representante_id
                    ? 'Se enviará a: ' + alumno.representante_nombre + ' (representante legal)'
                    : 'Este estudiante no tiene representante registrado; no se puede enviar el mensaje.';
            }
        });
    }

    var selAlcanceIns = document.getElementById('compAlcance');
    if (selAlcanceIns) {
        var insCurso = document.getElementById('insCurso');
        var insParalelo = document.getElementById('insParalelo');
        var insAlumno = document.getElementById('insAlumno');
        var boxesIns = {
            estudiante: document.getElementById('boxEstudianteIns'),
            curso: document.getElementById('boxCursoIns'),
            nivel: document.getElementById('boxNivelIns'),
            comunidad: document.getElementById('boxComunidadIns'),
        };

        function llenarOpciones(select, items, textoVacio) {
            select.innerHTML = '';
            var vacia = document.createElement('option');
            vacia.value = '';
            vacia.textContent = textoVacio;
            select.appendChild(vacia);
            items.forEach(function (it) {
                var opt = document.createElement('option');
                opt.value = it.id;
                opt.textContent = it.nombre;
                select.appendChild(opt);
            });
        }

        function cursoIns() {
            return (comp.cursos || []).find(function (c) { return String(c.id) === insCurso.value; }) || null;
        }

        selAlcanceIns.addEventListener('change', function () {
            var alcance = selAlcanceIns.value;
            Object.keys(boxesIns).forEach(function (k) {
                if (boxesIns[k]) boxesIns[k].classList.add('d-none');
            });
            if (boxesIns[alcance]) boxesIns[alcance].classList.remove('d-none');

            var boxDirectivo = document.getElementById('boxDirectivoIndividual');
            if (boxDirectivo) boxDirectivo.classList.toggle('d-none', alcance !== '');

            reiniciarDestinatario();
            var dirAlumnoId = document.getElementById('dirAlumnoId');
            if (dirAlumnoId && alcance !== '') dirAlumnoId.value = '';

            var ayuda = document.getElementById('compAyuda');
            var textos = esDirectivoComp ? {
                '': 'Seleccione un estudiante para escribir a su representante legal.',
                curso: 'Se enviará a los representantes legales de todos los alumnos del curso.',
                nivel: 'Se enviará a los representantes legales de todos los alumnos del nivel.',
                comunidad: 'Se enviará a todos los representantes legales del centro.',
            } : {
                estudiante: 'Seleccione el estudiante: el mensaje llegará a él y a su representante.',
                curso: 'Se enviará a todos los alumnos del curso y a sus representantes.',
                nivel: 'Se enviará a todos los alumnos del nivel y a sus representantes.',
                comunidad: 'Se enviará a toda la comunidad educativa del centro.',
            };
            if (ayuda) ayuda.textContent = textos[alcance] || '';

            if (alcance === 'estudiante') {
                if (!insCurso.options.length) {
                    llenarOpciones(insCurso, (comp.cursos || []).filter(function (c) { return c.total_alumnos > 0; }), 'Seleccione curso...');
                }
                insParalelo.disabled = true;
                insAlumno.disabled = true;
            }
        });

        insCurso.addEventListener('change', function () {
            insParalelo.innerHTML = '<option value="">Todos los paralelos</option>';
            insAlumno.innerHTML = '<option value="">Todos los estudiantes</option>';
            insAlumno.disabled = true;
            var curso = cursoIns();
            if (!curso) { insParalelo.disabled = true; return; }

            llenarOpciones(insParalelo, curso.paralelos.filter(function (p) { return p.alumnos.length; }), 'Todos los paralelos');
            insParalelo.disabled = false;
        });

        insParalelo.addEventListener('change', function () {
            var curso = cursoIns();
            if (!curso) return;
            var paralelos = curso.paralelos.filter(function (p) { return p.alumnos.length; });
            var elegido = paralelos.find(function (p) { return String(p.id) === insParalelo.value; });
            var alumnos = elegido ? elegido.alumnos : [].concat.apply([], paralelos.map(function (p) { return p.alumnos; }));

            insAlumno.innerHTML = '<option value="">Seleccione estudiante...</option>';
            alumnos.forEach(function (a) {
                var opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = a.label;
                insAlumno.appendChild(opt);
            });
            insAlumno.disabled = alumnos.length === 0;
        });
    }

    var selCursoComp = document.getElementById('compCurso');
    if (selCursoComp) {
        var btnDestino = document.getElementById('compDestinoBtn');
        var menuDestino = document.getElementById('compDestinoMenu');
        var selNombre = document.getElementById('compNombre');
        var cursoActual = null;

        function cursoCompPorId(id) {
            return (comp.cursos || []).find(function (c) { return String(c.id) === String(id); }) || null;
        }

        function crearItemMenu(texto, deshabilitado, alElegir) {
            var li = document.createElement('li');
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'dropdown-item' + (deshabilitado ? ' disabled' : '');
            btn.textContent = texto;
            if (deshabilitado) {
                btn.disabled = true;
            } else {
                btn.addEventListener('click', alElegir);
            }
            li.appendChild(btn);
            return li;
        }

        function crearEncabezadoMenu(texto) {
            var li = document.createElement('li');
            var h = document.createElement('h6');
            h.className = 'dropdown-header';
            h.textContent = texto;
            li.appendChild(h);
            return li;
        }

        function reiniciarNombre() {
            selNombre.innerHTML = '<option value="">Seleccione materia...</option>';
            selNombre.disabled = true;
            reiniciarDestinatario();
        }

        function pintarMenuDestino() {
            menuDestino.innerHTML = '';

            if (!cursoActual) {
                menuDestino.appendChild(crearItemMenu('Seleccione primero estudiante / curso.', true));
            } else if (!(cursoActual.materias || []).length) {
                menuDestino.appendChild(crearItemMenu('Este curso no tiene materias registradas.', true));
            } else {
                menuDestino.appendChild(crearEncabezadoMenu('Materias'));
                cursoActual.materias.forEach(function (m) {
                    menuDestino.appendChild(crearItemMenu(m.nombre, false, function () { elegirMateriaComp(m); }));
                });
            }
        }

        function elegirMateriaComp(materia) {
            btnDestino.textContent = materia.nombre;
            selNombre.innerHTML = '<option value="">Seleccione docente...</option>';
            (materia.docentes || []).forEach(function (d) {
                var opt = document.createElement('option');
                opt.value = d.id;
                opt.textContent = d.nombre;
                opt.dataset.contexto = cursoActual ? cursoActual.alumno_id : '';
                selNombre.appendChild(opt);
            });
            selNombre.disabled = !(materia.docentes || []).length;
            if ((materia.docentes || []).length === 1) {
                selNombre.value = materia.docentes[0].id;
            }
            actualizarNombreComp();
        }

        function actualizarNombreComp() {
            var ayuda = document.getElementById('compAyuda');
            if (!selNombre.value) {
                reiniciarDestinatario();
                if (ayuda) ayuda.textContent = '';
                return;
            }
            var opt = selNombre.options[selNombre.selectedIndex];
            document.getElementById('composerDestinatario').value = selNombre.value;
            document.getElementById('composerContexto').value = opt.dataset.contexto || '';
            if (ayuda) {
                ayuda.textContent = 'Se enviará a: ' + opt.textContent
                    + (cursoActual ? ' · sobre ' + cursoActual.alumno_nombre : '');
            }
        }

        selCursoComp.addEventListener('change', function () {
            cursoActual = cursoCompPorId(selCursoComp.value);
            btnDestino.textContent = 'Seleccione materia...';
            reiniciarNombre();
            pintarMenuDestino();
            var ayuda = document.getElementById('compAyuda');
            if (ayuda) ayuda.textContent = cursoActual ? 'Seleccione la materia.' : '';
        });

        selNombre.addEventListener('change', actualizarNombreComp);

        // Con un solo hijo/curso se deja elegido para ahorrar un clic.
        if ((comp.cursos || []).length === 1) {
            selCursoComp.value = comp.cursos[0].id;
            cursoActual = comp.cursos[0];
        }
        pintarMenuDestino();
    }

    window.abrirConversacion = abrirConversacion;
});
</script>
<style>
    .thread-active { background-color: #e7f1ff !important; }
</style>
@endpush