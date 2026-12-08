<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/fachadas/AlumnoPLE.php';
require_once __DIR__ . '/../../ple_backend/modelos/Tema.php';
require_once __DIR__ . '/../../ple_backend/modelos/Actividad.php';
require_once __DIR__ . '/../../ple_backend/modelos/Material.php';
require_once __DIR__ . '/../../ple_backend/modelos/Entrega.php';
require_once __DIR__ . '/../../ple_backend/modelos/Calificacion.php';

Actividad::asegurarEsquemaExtensiones($pdo);

$idCurso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idCurso) {
    header('Location: index.php');
    exit;
}

// Persistir en sesión para evitar enviar id_curso en inputs ocultos
$_SESSION['ple_curso_activo_id'] = $idCurso;

$curso             = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$nombreGrupoRaw    = trim((string) ($curso['nombre_grupo'] ?? 'A'));
$nivelPrefijo      = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) ($curso['nivel_idioma'] ?? ''))));
if ($nivelPrefijo !== '' && mb_stripos($nombreGrupoRaw, $nivelPrefijo, 0, 'UTF-8') === 0) {
    $recortado = ltrim(mb_substr($nombreGrupoRaw, mb_strlen($nivelPrefijo, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
    if ($recortado !== '') {
        $nombreGrupoRaw = $recortado;
    }
}
$etiquetaGrupo     = (stripos($nombreGrupoRaw, 'grupo') === 0)
    ? $nombreGrupoRaw
    : ('Grupo ' . $nombreGrupoRaw);
$tituloCurso       = $curso !== null
    ? sprintf('%s — %s', $curso['nivel_idioma'], $etiquetaGrupo)
    : 'Detalle del Curso';
$totalAlumnosGrupo = (int) ($curso['total_alumnos'] ?? 0);
$temasAula         = Tema::obtenerPorCurso($pdo, $idCurso);

// Precalcular tareas desactivadas para reutilizar en tab_trabajo_clase.php y modals_aula.php
$stmtTareasInactivas = $pdo->prepare(
    'SELECT a.actividad_id,
            a.tema_id,
            a.titulo,
            a.descripcion,
            a.ponderacion,
            (
                SELECT COUNT(*)
                  FROM entregas e
                 WHERE e.actividad_id = a.actividad_id
                   AND e.fecha_anulacion IS NULL
            ) AS total_entregas
       FROM actividades a
      WHERE a.tema_id = :id_tema
        AND a.activo = 0
      ORDER BY a.fecha_publicacion ASC, a.actividad_id ASC'
);
$tareasInactivasPorTema = [];
foreach ($temasAula as $temaPrep) {
    $idTemaPrep = (int) $temaPrep['id_tema'];
    $stmtTareasInactivas->execute([':id_tema' => $idTemaPrep]);
    $tareasInactivasPorTema[$idTemaPrep] = $stmtTareasInactivas->fetchAll(PDO::FETCH_ASSOC);
}

$stmtTemasDesactivados = $pdo->prepare(
    'SELECT t.tema_id,
            t.titulo,
            t.descripcion,
            t.orden,
            t.fecha_creacion,
            (
                SELECT COUNT(*)
                  FROM actividades a
                 WHERE a.tema_id = t.tema_id
            ) AS total_actividades,
            (
                SELECT COUNT(*)
                  FROM entregas e
                  INNER JOIN actividades a2 ON a2.actividad_id = e.actividad_id
                 WHERE a2.tema_id = t.tema_id
                   AND e.fecha_anulacion IS NULL
            ) AS total_entregas
       FROM temas t
      WHERE t.id_asignacion_docente = :curso_id
        AND t.activo = 0
      ORDER BY t.orden ASC, t.tema_id ASC'
);
$stmtTemasDesactivados->execute([':curso_id' => $idCurso]);
$temasDesactivados = $stmtTemasDesactivados->fetchAll(PDO::FETCH_ASSOC);

$numeroDocenteSesion = (string) ($usuarioSesion['numero_docente'] ?? '');
$nivelCursoActual    = (string) ($curso['nivel_idioma'] ?? '');
$temariosClonables   = Tema::obtenerTemariosClonables($pdo, $numeroDocenteSesion, $nivelCursoActual, $idCurso);

// Títulos activos en minúsculas para impedir duplicados al clonar
$stmtTitulosActuales = $pdo->prepare(
    'SELECT LOWER(TRIM(titulo)) FROM temas WHERE id_asignacion_docente = :curso_actual AND activo = 1'
);
$stmtTitulosActuales->execute([':curso_actual' => $idCurso]);
$titulosActuales = array_map(
    static fn(mixed $t): string => mb_strtolower(trim((string) $t), 'UTF-8'),
    $stmtTitulosActuales->fetchAll(PDO::FETCH_COLUMN)
);

$entregasPorCalificar    = Entrega::obtenerEntregasPorCalificar($pdo, $idCurso);
$actividadesPorCalificar = [];

foreach ($entregasPorCalificar as $entregaPendiente) {
    $idAct = (int) ($entregaPendiente['actividad_id'] ?? 0);
    if (!isset($actividadesPorCalificar[$idAct])) {
        $actividadesPorCalificar[$idAct] = [
            'actividad_id'     => $idAct,
            'actividad_titulo' => (string) ($entregaPendiente['actividad_titulo'] ?? 'Actividad'),
            'tema_titulo'      => (string) ($entregaPendiente['tema_titulo'] ?? 'Unidad'),
            'ponderacion'      => (float) ($entregaPendiente['ponderacion'] ?? 0),
            'entregas'         => [],
        ];
    }
    $actividadesPorCalificar[$idAct]['entregas'][] = $entregaPendiente;
}

$alumnosInscritosCurso = AlumnoPLE::obtenerAlumnosPorCurso($pdo, $idCurso);

$stmtMatriculasConEntrega = $pdo->prepare(
    'SELECT e.actividad_id, e.matricula
       FROM entregas e
       INNER JOIN actividades a ON a.actividad_id = e.actividad_id AND a.activo = 1
       INNER JOIN temas t ON t.tema_id = a.tema_id AND t.activo = 1
      WHERE t.id_asignacion_docente = :curso_id
        AND e.activo = 1'
);
$stmtMatriculasConEntrega->execute([':curso_id' => $idCurso]);
$mapaEntregasActivas = [];
foreach ($stmtMatriculasConEntrega->fetchAll(PDO::FETCH_ASSOC) as $filaEnt) {
    $mapaEntregasActivas[(int) $filaEnt['actividad_id']][(string) $filaEnt['matricula']] = true;
}

$stmtExtensionesCurso = $pdo->prepare(
    'SELECT et.id_tarea, et.matricula_alumno, et.nueva_fecha_limite
       FROM extensiones_tarea et
       INNER JOIN actividades a ON a.actividad_id = et.id_tarea AND a.activo = 1
       INNER JOIN temas t ON t.tema_id = a.tema_id AND t.activo = 1
      WHERE t.id_asignacion_docente = :curso_id'
);
$stmtExtensionesCurso->execute([':curso_id' => $idCurso]);
$mapaExtensionesTarea = [];
foreach ($stmtExtensionesCurso->fetchAll(PDO::FETCH_ASSOC) as $filaExt) {
    $mapaExtensionesTarea[(int) $filaExt['id_tarea']][(string) $filaExt['matricula_alumno']] = (string) $filaExt['nueva_fecha_limite'];
}

$entregasCalificadas = Calificacion::obtenerEntregasCalificadas($pdo, $idCurso);
$unidadesCalificadas = [];

foreach ($temasAula as $temaItem) {
    $idTemaItem = (int) $temaItem['id_tema'];
    $actsTema   = Actividad::obtenerPorTema($pdo, $idTemaItem);
    if (empty($actsTema)) {
        continue;
    }

    $unidadesCalificadas[$idTemaItem] = [
        'tema_id'     => $idTemaItem,
        'tema_titulo' => (string) ($temaItem['titulo'] ?? 'Unidad'),
        'tema_orden'  => (int) ($temaItem['orden'] ?? 1),
        'tareas'      => [],
    ];

    foreach ($actsTema as $actItem) {
        $idActItem          = (int) $actItem['id_actividad'];
        $alumnosSinEntregar = [];
        foreach ($alumnosInscritosCurso as $alumnoCurso) {
            if (empty($mapaEntregasActivas[$idActItem][$alumnoCurso->matricula])) {
                $alumnosSinEntregar[] = $alumnoCurso;
            }
        }

        $unidadesCalificadas[$idTemaItem]['tareas'][$idActItem] = [
            'actividad_id'     => $idActItem,
            'actividad_titulo' => (string) ($actItem['titulo'] ?? 'Actividad'),
            'ponderacion'      => (float) ($actItem['ponderacion'] ?? 0),
            'fecha_limite'     => (string) ($actItem['fecha_limite'] ?? ''),
            'entregas'         => [],
            'sin_entregar'     => $alumnosSinEntregar,
        ];
    }
}

foreach ($entregasCalificadas as $entregaCal) {
    $idTema = (int) ($entregaCal['tema_id'] ?? 0);
    $idAct  = (int) ($entregaCal['actividad_id'] ?? 0);

    if (!isset($unidadesCalificadas[$idTema])) {
        $unidadesCalificadas[$idTema] = [
            'tema_id'     => $idTema,
            'tema_titulo' => (string) ($entregaCal['tema_titulo'] ?? 'Unidad'),
            'tema_orden'  => (int) ($entregaCal['tema_orden'] ?? 1),
            'tareas'      => [],
        ];
    }

    if (!isset($unidadesCalificadas[$idTema]['tareas'][$idAct])) {
        $alumnosSinEntregar = [];
        foreach ($alumnosInscritosCurso as $alumnoCurso) {
            if (empty($mapaEntregasActivas[$idAct][$alumnoCurso->matricula])) {
                $alumnosSinEntregar[] = $alumnoCurso;
            }
        }

        $unidadesCalificadas[$idTema]['tareas'][$idAct] = [
            'actividad_id'     => $idAct,
            'actividad_titulo' => (string) ($entregaCal['actividad_titulo'] ?? 'Actividad'),
            'ponderacion'      => (float) ($entregaCal['ponderacion'] ?? 0),
            'fecha_limite'     => (string) ($entregaCal['fecha_limite'] ?? ''),
            'entregas'         => [],
            'sin_entregar'     => $alumnosSinEntregar,
        ];
    }

    $unidadesCalificadas[$idTema]['tareas'][$idAct]['entregas'][] = $entregaCal;
}

$mensajeFlashPle = isset($_SESSION['ple_flash_mensaje']) ? trim((string) $_SESSION['ple_flash_mensaje']) : '';
$tipoFlashPle    = isset($_SESSION['ple_flash_tipo']) ? trim((string) $_SESSION['ple_flash_tipo']) : 'exito';
unset($_SESSION['ple_flash_mensaje'], $_SESSION['ple_flash_tipo']);

$seccionActiva   = 'ple_cursos';
$tituloPagina    = $tituloCurso;
$subtituloPagina = 'Gestión del Aula Virtual';
$migasDocente    = [
    ['texto' => 'Mis Cursos (PLE)', 'url' => 'index.php'],
    ['texto' => $tituloCurso],
];
$cssExtrasPle    = [
    '../assets/vendor/flatpickr/flatpickr.min.css',
];

require __DIR__ . '/partials/layout_docente_inicio.php';
?>
            <?php if ($mensajeFlashPle !== ''): ?>
            <div class="ple-alert" id="alertaFlashPle"
                style="margin-bottom: 1.5rem; display: flex; justify-content: space-between; align-items: center; gap: 1rem; <?= $tipoFlashPle === 'error' ? 'background-color: #FDECEC; color: #DC2626; border: 1px solid #FECACA;' : 'background-color: #E9F7EE; color: #087A3D; border: 1px solid #BCE8CB;' ?>">
                <span><?= htmlspecialchars($mensajeFlashPle, ENT_QUOTES, 'UTF-8') ?></span>
                <button type="button" onclick="this.parentElement.remove()" aria-label="Cerrar mensaje"
                    style="background: transparent; border: none; color: inherit; font-size: 1.2rem; font-weight: 700; cursor: pointer; line-height: 1;">&times;</button>
            </div>
            <?php endif; ?>

            <div class="ple-toolbar">
                <nav class="ple-tabs-nav" aria-label="Navegación del curso">
                    <button type="button" class="ple-tab-btn active" data-tab-target="seccionTrabajoClase">
                        Trabajo de clase
                    </button>

                    <button type="button" class="ple-tab-btn" data-tab-target="seccionPorCalificar">
                        Por Calificar
                        <span class="ple-tab-count"><?= count($entregasPorCalificar) ?></span>
                    </button>

                    <button type="button" class="ple-tab-btn" data-tab-target="seccionCalificados">
                        Calificados
                        <span class="ple-tab-count"><?= count($entregasCalificadas) ?></span>
                    </button>
                </nav>

                <div class="ple-toolbar-acciones" id="accionesTrabajoClase">
                    <button type="button" id="btnTemasDesactivados" class="ple-btn-clonar"
                        title="Consultar y reactivar temas desactivados">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="21 8 21 21 3 21 3 8"></polyline>
                            <rect x="1" y="3" width="22" height="5"></rect>
                            <line x1="10" y1="12" x2="14" y2="12"></line>
                        </svg>
                        Ver temas
                        desactivados<?= !empty($temasDesactivados) ? ' (' . count($temasDesactivados) . ')' : '' ?>
                    </button>

                    <button type="button" id="btnClonarTemario" class="ple-btn-clonar">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                            <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                        </svg>
                        Clonar Temario
                    </button>

                    <button type="button" id="btnCrearTema" class="ple-btn-aula ple-btn-submit">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        Crear Tema
                    </button>
                </div>
            </div>

            <?php include __DIR__ . '/partials/tab_trabajo_clase.php'; ?>

            <div class="ple-fab-container ple-no-print" id="fabTrabajoClase">
                <div class="ple-fab-menu" id="fabMenuTrabajoClase" role="menu" aria-label="Acciones de Trabajo de clase">
                    <button type="button" class="ple-fab-item" role="menuitem" data-fab-trigger="btnCrearTema">
                        <span class="ple-fab-item-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="12" y1="5" x2="12" y2="19"></line>
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                            </svg>
                        </span>
                        <span class="ple-fab-item-label">Crear Tema</span>
                    </button>

                    <button type="button" class="ple-fab-item" role="menuitem" data-fab-trigger="btnClonarTemario">
                        <span class="ple-fab-item-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                        </span>
                        <span class="ple-fab-item-label">Clonar Temario</span>
                    </button>

                    <?php if (!empty($temasDesactivados)): ?>
                    <button type="button" class="ple-fab-item" role="menuitem" data-fab-trigger="btnTemasDesactivados">
                        <span class="ple-fab-item-icon" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="21 8 21 21 3 21 3 8"></polyline>
                                <rect x="1" y="3" width="22" height="5"></rect>
                                <line x1="10" y1="12" x2="14" y2="12"></line>
                            </svg>
                        </span>
                        <span class="ple-fab-item-label">Ver temas desactivados (<?= count($temasDesactivados) ?>)</span>
                    </button>
                    <?php endif; ?>
                </div>

                <button type="button" class="ple-fab-btn" id="btnFabTrabajoClase"
                    aria-label="Acciones de Trabajo de clase" aria-expanded="false"
                    aria-controls="fabMenuTrabajoClase">
                    <svg class="ple-fab-icon" width="24" height="24" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"
                        aria-hidden="true">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                </button>
            </div>

            <?php include __DIR__ . '/partials/tab_por_calificar.php'; ?>

            <?php include __DIR__ . '/partials/tab_calificados.php'; ?>

            <?php include __DIR__ . '/partials/modals_aula.php'; ?>

            <?php include __DIR__ . '/partials/aula_scripts.php'; ?>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>