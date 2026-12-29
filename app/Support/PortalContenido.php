<?php

namespace App\Support;

use App\Models\SiteContent;

/**
 * Catálogo de campos administrables del portal institucional.
 *
 * Qué hace: define la etiqueta, el grupo, el tipo y el valor por defecto de
 * cada texto o imagen del sitio. El panel "Sitio web" genera sus formularios
 * a partir de esta lista y las vistas del portal usan los mismos valores por
 * defecto cuando todavía no se ha guardado nada.
 * Conecta con: App\Models\SiteContent, Admin\SitioController y welcome.
 * Rutas: GET/POST /admin/sitio.
 */
class PortalContenido
{
    /** Grupos del panel y su presentación. */
    public const GRUPOS = [
        'institucion' => [
            'titulo' => 'Identidad institucional',
            'icono' => 'bi-building',
            'descripcion' => 'Datos de contacto, lema, misión, visión y valores que aparecen en el portal.',
        ],
        'historia' => [
            'titulo' => 'Nuestra historia',
            'icono' => 'bi-book-half',
            'descripcion' => 'Encabezado, relato fundacional e imagen de la sección histórica.',
        ],
        'comunidad' => [
            'titulo' => 'Comunidad educativa',
            'icono' => 'bi-people-fill',
            'descripcion' => 'Título y subtítulo de la sección. Los integrantes se administran en el menú Comunidad educativa.',
        ],
        'utiles' => [
            'titulo' => 'Lista de útiles',
            'icono' => 'bi-backpack2',
            'descripcion' => 'Encabezado de la lista de materiales escolares.',
        ],
        'descargas' => [
            'titulo' => 'Centro de descargas',
            'icono' => 'bi-cloud-arrow-down-fill',
            'descripcion' => 'Encabezado del centro de documentos oficiales.',
        ],
        'admisiones' => [
            'titulo' => 'Proceso de admisiones',
            'icono' => 'bi-pencil-square',
            'descripcion' => 'Los tres pasos que se explican en la página de inicio.',
        ],
        'preregistro' => [
            'titulo' => 'Cabecera del pre-registro',
            'icono' => 'bi-file-earmark-text',
            'descripcion' => 'Nombre de la institución, contacto y títulos que encabezan la solicitud de matrícula.',
        ],
        'login' => [
            'titulo' => 'Textos del inicio de sesión',
            'icono' => 'bi-box-arrow-in-right',
            'descripcion' => 'Título y subtítulo del formulario de acceso.',
        ],
    ];

    /**
     * Definición de cada campo.
     *
     * tipo: texto | largo | imagen | booleano | url
     *
     * @return array<string, array{grupo:string, etiqueta:string, tipo:string, por_defecto:string, ayuda?:string}>
     */
    public static function campos(): array
    {
        return [
            // Identidad institucional: valores neutros, editables para cualquier
            // escuela, colegio o unidad educativa (producto white-label).
            'institucion.nombre_corto' => [
                'grupo' => 'institucion', 'etiqueta' => 'Nombre corto', 'tipo' => 'texto',
                'por_defecto' => 'Unidad Educativa',
            ],
            'institucion.eslogan' => [
                'grupo' => 'institucion', 'etiqueta' => 'Eslogan', 'tipo' => 'texto',
                'por_defecto' => 'Educación integral para el futuro',
            ],
            'institucion.lema' => [
                'grupo' => 'institucion', 'etiqueta' => 'Lema institucional', 'tipo' => 'texto',
                'por_defecto' => 'Educación con valores, ciencia y servicio',
            ],
            'institucion.ciudad' => [
                'grupo' => 'institucion', 'etiqueta' => 'Ciudad / país', 'tipo' => 'texto',
                'por_defecto' => 'Ecuador',
            ],
            'institucion.telefono' => [
                'grupo' => 'institucion', 'etiqueta' => 'Teléfono', 'tipo' => 'texto',
                'por_defecto' => '(04) 000-0000',
            ],
            'institucion.correo' => [
                'grupo' => 'institucion', 'etiqueta' => 'Correo institucional', 'tipo' => 'texto',
                'por_defecto' => 'secretaria@institucion.edu.ec',
            ],
            'institucion.direccion' => [
                'grupo' => 'institucion', 'etiqueta' => 'Dirección', 'tipo' => 'texto',
                'por_defecto' => 'Av. Principal, Ecuador',
            ],
            'institucion.horario_atencion' => [
                'grupo' => 'institucion', 'etiqueta' => 'Horario de atención', 'tipo' => 'texto',
                'por_defecto' => 'Lunes a Viernes: 07h30 – 15h30',
            ],
            'institucion.periodo_lectivo' => [
                'grupo' => 'institucion', 'etiqueta' => 'Texto del período / admisiones', 'tipo' => 'texto',
                'por_defecto' => 'Proceso de Admisiones • Nuevo Año Lectivo',
            ],
            'institucion.mision' => [
                'grupo' => 'institucion', 'etiqueta' => 'Misión', 'tipo' => 'largo',
                'por_defecto' => 'Formar integralmente a niños, niñas y jóvenes mediante una educación de calidad, con pensamiento crítico, valores éticos y compromiso social, para construir una sociedad más justa y humana.',
            ],
            'institucion.vision' => [
                'grupo' => 'institucion', 'etiqueta' => 'Visión', 'tipo' => 'largo',
                'por_defecto' => 'Ser una comunidad educativa referente por su excelencia académica, innovación pedagógica y formación integral de estudiantes capaces de transformar su entorno con responsabilidad y solidaridad.',
            ],
            'institucion.valores' => [
                'grupo' => 'institucion', 'etiqueta' => 'Valores', 'tipo' => 'largo',
                'por_defecto' => 'Responsabilidad, Respeto, Solidaridad, Honestidad, Disciplina y Excelencia Académica.',
            ],
            'institucion.footer_descripcion' => [
                'grupo' => 'institucion', 'etiqueta' => 'Descripción del pie de página', 'tipo' => 'largo',
                'por_defecto' => 'Institución educativa comprometida con la formación integral, la excelencia académica y el servicio a la comunidad.',
            ],

            // Historia.
            'historia.titulo' => [
                'grupo' => 'historia', 'etiqueta' => 'Título', 'tipo' => 'texto',
                'por_defecto' => 'Nuestra Historia',
            ],
            'historia.subtitulo' => [
                'grupo' => 'historia', 'etiqueta' => 'Subtítulo', 'tipo' => 'texto',
                'por_defecto' => 'Trayectoria educativa, misión e hitos de nuestra institución',
            ],
            'historia.contenido' => [
                'grupo' => 'historia', 'etiqueta' => 'Relato histórico', 'tipo' => 'largo',
                'por_defecto' => 'Nuestra institución nace con el propósito de brindar una educación integral de calidad, combinando el rigor académico con la formación en valores, la cultura y el servicio a la comunidad. A lo largo de los años hemos consolidado una comunidad educativa comprometida con el aprendizaje y el bienestar de nuestros estudiantes.',
            ],
            'historia.cita_fundadora' => [
                'grupo' => 'historia', 'etiqueta' => 'Cita fundacional', 'tipo' => 'largo',
                'por_defecto' => '"Educar la mente y el corazón para formar personas íntegras y comprometidas con su comunidad."',
            ],
            'historia.imagen_principal' => [
                'grupo' => 'historia', 'etiqueta' => 'Imagen principal', 'tipo' => 'imagen',
                'por_defecto' => 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?auto=format&fit=crop&w=900&q=80',
                'ayuda' => 'Se recomienda una foto horizontal del campus o de una actividad institucional.',
            ],

            // Comunidad.
            'comunidad.titulo' => [
                'grupo' => 'comunidad', 'etiqueta' => 'Título', 'tipo' => 'texto',
                'por_defecto' => 'Comunidad Educativa',
            ],
            'comunidad.subtitulo' => [
                'grupo' => 'comunidad', 'etiqueta' => 'Subtítulo', 'tipo' => 'texto',
                'por_defecto' => 'Directivos, docentes, consejería y organismos de participación estudiantil y familiar',
            ],

            // Útiles.
            'utiles.titulo' => [
                'grupo' => 'utiles', 'etiqueta' => 'Título', 'tipo' => 'texto',
                'por_defecto' => 'Lista de Útiles Escolares',
            ],
            'utiles.subtitulo' => [
                'grupo' => 'utiles', 'etiqueta' => 'Subtítulo', 'tipo' => 'texto',
                'por_defecto' => 'Consulta y descarga los materiales requeridos por subnivel educativo',
            ],

            // Descargas.
            'descargas.titulo' => [
                'grupo' => 'descargas', 'etiqueta' => 'Título', 'tipo' => 'texto',
                'por_defecto' => 'Centro de Descargas Institucional',
            ],
            'descargas.subtitulo' => [
                'grupo' => 'descargas', 'etiqueta' => 'Subtítulo', 'tipo' => 'texto',
                'por_defecto' => 'Documentos oficiales, normativas, horarios y circulares para estudiantes y representantes',
            ],

            // Admisiones.
            'admisiones.paso1_titulo' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 1: título', 'tipo' => 'texto',
                'por_defecto' => 'Complete el formulario',
            ],
            'admisiones.paso1_desc' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 1: descripción', 'tipo' => 'largo',
                'por_defecto' => 'Llene sus datos personales, información del representante y los del aspirante en línea de forma rápida y segura.',
            ],
            'admisiones.paso2_titulo' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 2: título', 'tipo' => 'texto',
                'por_defecto' => 'Reciba su PDF',
            ],
            'admisiones.paso2_desc' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 2: descripción', 'tipo' => 'largo',
                'por_defecto' => 'Descargue e imprima su comprobante y solicitud oficial de matrícula inmediatamente después de registrar sus datos.',
            ],
            'admisiones.paso3_titulo' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 3: título', 'tipo' => 'texto',
                'por_defecto' => 'Espere la confirmación',
            ],
            'admisiones.paso3_desc' => [
                'grupo' => 'admisiones', 'etiqueta' => 'Paso 3: descripción', 'tipo' => 'largo',
                'por_defecto' => 'La institución revisará y aprobará su solicitud. Recibirá un correo electrónico con sus credenciales de acceso al portal.',
            ],

            // Pre-registro: cabecera de la solicitud de matrícula.
            'preregistro.cabecera_nombre' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Nombre de la institución (cabecera)', 'tipo' => 'texto',
                'por_defecto' => 'UNIDAD EDUCATIVA',
            ],
            'preregistro.cabecera_hermandad' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Subtítulo institucional (opcional)', 'tipo' => 'texto',
                'por_defecto' => '',
            ],
            'preregistro.cabecera_direccion' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Dirección', 'tipo' => 'texto',
                'por_defecto' => 'DIR. AVENIDA PRINCIPAL, ECUADOR',
            ],
            'preregistro.cabecera_telefono' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Teléfono', 'tipo' => 'texto',
                'por_defecto' => 'TELF. (04) 000-0000',
            ],
            'preregistro.cabecera_amie' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Código AMIE', 'tipo' => 'texto',
                'por_defecto' => 'AMIE: 00000000',
            ],
            'preregistro.cabecera_email' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Correo electrónico', 'tipo' => 'texto',
                'por_defecto' => 'EMAIL: secretaria@institucion.edu.ec',
            ],
            'preregistro.cabecera_ciudad' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Ciudad / país', 'tipo' => 'texto',
                'por_defecto' => 'Ecuador',
            ],
            'preregistro.titulo_solicitud' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Título de la solicitud', 'tipo' => 'texto',
                'por_defecto' => 'SOLICITUD DE MATRÍCULA',
            ],
            'preregistro.subtitulo_solicitud' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Subtítulo de la solicitud', 'tipo' => 'texto',
                'por_defecto' => 'DATOS GENERALES, BÁSICOS Y ACTUALIZADOS DEL ESTUDIANTE',
            ],
            'preregistro.instrucciones' => [
                'grupo' => 'preregistro', 'etiqueta' => 'Instrucciones para llenar', 'tipo' => 'texto',
                'por_defecto' => '(Debe ser llenada en computadora con letra legible, sin tachones ni enmendaduras)',
            ],

            // Login.
            'login.titulo_formulario' => [
                'grupo' => 'login', 'etiqueta' => 'Título del formulario', 'tipo' => 'texto',
                'por_defecto' => 'Iniciar sesión',
            ],
            'login.subtitulo_formulario' => [
                'grupo' => 'login', 'etiqueta' => 'Subtítulo del formulario', 'tipo' => 'texto',
                'por_defecto' => 'Ingrese sus credenciales institucionales y seleccione su perfil.',
            ],
        ];
    }

    /** Valor actual con respaldo en el valor por defecto. */
    public static function valor(string $clave): string
    {
        $defecto = self::campos()[$clave]['por_defecto'] ?? '';

        return (string) SiteContent::valor($clave, $defecto);
    }

    /** URL de una imagen, con respaldo en la imagen por defecto. */
    public static function imagen(string $clave): string
    {
        return SiteContent::imagen($clave) ?: (string) (self::campos()[$clave]['por_defecto'] ?? '');
    }

    /** Campos de un grupo, en el orden en que se muestran. */
    public static function porGrupo(string $grupo): array
    {
        return array_filter(self::campos(), fn ($campo) => $campo['grupo'] === $grupo);
    }
}
