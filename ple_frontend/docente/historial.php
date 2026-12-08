<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/historial.php
 *
 * Responsabilidad: Módulo "Historial (PLE)" de solo lectura para el Docente.
 * - Sin ?id: Lista los cursos finalizados/concluidos del docente agrupados por
 *   periodo escolar (del más reciente al más antiguo) con tarjetas de 3 niveles.
 * - Con ?id: Muestra el detalle de solo lectura con la sábana plana de promedios
 *   por unidad y promedio final (Aprobado / Reprobado), más opción de Imprimir.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Acta.php';

$idCurso       = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$numeroDocente = trim((string) ($usuarioSesion['numero_docente'] ?? ''));

$e   = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$fmt = static fn(float $n): string => rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');

$seccionActiva = 'ple_historial';

// =============================================================================
// ESTADO B: Vista de Detalle de Solo Lectura (con ?id=...)
// =============================================================================
if ($idCurso && $idCurso > 0) {
    if ($numeroDocente === '' || !Curso::perteneceADocente($pdo, $idCurso, $numeroDocente, false)) {
        header('Location: historial.php');
        exit;
    }

    $curso = Curso::obtenerPorId($pdo, $idCurso);
    if ($curso === null) {
        header('Location: historial.php');
        exit;
    }

    $nombreGrupoRaw = trim((string) ($curso['nombre_grupo'] ?? 'A'));
    $nivelPrefijo   = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) ($curso['nivel_idioma'] ?? ''))));
    if ($nivelPrefijo !== '' && mb_stripos($nombreGrupoRaw, $nivelPrefijo, 0, 'UTF-8') === 0) {
        $recortado = ltrim(mb_substr($nombreGrupoRaw, mb_strlen($nivelPrefijo, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
        if ($recortado !== '') {
            $nombreGrupoRaw = $recortado;
        }
    }
    $etiquetaGrupo  = (stripos($nombreGrupoRaw, 'grupo') === 0)
        ? $nombreGrupoRaw
        : ('Grupo ' . $nombreGrupoRaw);

    $tituloCurso   = sprintf('%s — %s', $curso['nivel_idioma'], $etiquetaGrupo);
    $nombrePeriodo = trim((string) ($curso['nombre_periodo'] ?? 'Periodo concluido'));
    $fechaInicio   = trim((string) ($curso['fecha_inicio'] ?? ''));
    $fechaFin      = trim((string) ($curso['fecha_fin'] ?? ''));
    $rangoFechas   = ($fechaInicio !== '' && $fechaFin !== '')
        ? sprintf('%s al %s', $fechaInicio, $fechaFin)
        : '';

    $acta = Acta::construir($pdo, $idCurso, true);

    $tituloPagina    = $tituloCurso;
    $subtituloPagina = 'Historial de Calificaciones — Solo lectura';
    $migasDocente    = [
        ['texto' => 'Historial (PLE)', 'url' => 'historial.php'],
        ['texto' => $tituloCurso],
    ];

    require __DIR__ . '/partials/layout_docente_inicio.php';
    ?>
            <div class="ple-toolbar ple-no-print">
                <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <a href="historial.php" class="ple-btn-clonar" style="text-decoration: none;">
                        &larr; Volver al historial
                    </a>
                    <span class="ple-historial-readonly-pill">Solo lectura &mdash; Curso finalizado</span>
                </div>
                <button type="button" class="ple-btn-aula ple-btn-submit" onclick="window.print()">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"></polyline>
                        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                        <rect x="6" y="14" width="12" height="8"></rect>
                    </svg>
                    Imprimir
                </button>
            </div>

            <!-- Encabezado visible únicamente al imprimir -->
            <div class="ple-solo-print">
                <h2>Historial de Calificaciones — <?= $e($tituloCurso) ?></h2>
                <p>
                    Periodo: <?= $e($nombrePeriodo) ?><?= $rangoFechas !== '' ? ' (' . $e($rangoFechas) . ')' : '' ?>
                    &bull; Solo lectura — Curso finalizado
                </p>
            </div>

            <?php if (empty($acta['unidades'])): ?>
                <div class="ple-empty-state" style="background: var(--ple-bg-card, #FFFFFF); border: 1px solid var(--ple-border, #DDE7E0); border-radius: 12px; padding: 2.5rem 1.5rem; font-style: normal;">
                    <h3 style="margin: 0 0 0.5rem 0; color: var(--ple-text-main, #17251D);">Sin unidades registradas</h3>
                    <p style="margin: 0;">Este curso concluyó sin unidades o actividades registradas en la plataforma.</p>
                </div>
            <?php elseif (empty($acta['filas'])): ?>
                <div class="ple-empty-state" style="background: var(--ple-bg-card, #FFFFFF); border: 1px solid var(--ple-border, #DDE7E0); border-radius: 12px; padding: 2.5rem 1.5rem; font-style: normal;">
                    <h3 style="margin: 0 0 0.5rem 0; color: var(--ple-text-main, #17251D);">Sin alumnos registrados</h3>
                    <p style="margin: 0;">No se encontraron registros de alumnos inscritos en este curso histórico.</p>
                </div>
            <?php else: ?>
                <div class="ple-acta-wrapper">
                    <table class="ple-acta-tabla ple-historial-tabla">
                        <thead>
                            <tr>
                                <th class="ple-acta-col-alumno">Alumno</th>
                                <?php foreach ($acta['unidades'] as $idxUnidad => $unidad): ?>
                                    <th class="ple-historial-th-unidad">
                                        <?= $e((string) ($unidad['titulo'] !== '' ? $unidad['titulo'] : ('Unidad ' . ($idxUnidad + 1)))) ?>
                                    </th>
                                <?php endforeach; ?>
                                <th class="ple-acta-th-promedio">Promedio Final</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($acta['filas'] as $fila): ?>
                                <?php
                                $promedioFinal = (float) ($fila['promedio'] ?? 0.0);
                                $esAprobado    = !empty($fila['aprobado']);
                                ?>
                                <tr class="ple-acta-fila-alumno">
                                    <td class="ple-acta-col-alumno">
                                        <?= $e((string) $fila['nombre']) ?>
                                        <span class="ple-acta-alumno-matricula"><?= $e((string) $fila['matricula']) ?></span>
                                    </td>

                                    <?php foreach ($acta['unidades'] as $unidad): ?>
                                        <?php
                                        $idTemaCol      = (int) $unidad['tema_id'];
                                        $promedioUnidad = (float) ($fila['promedios_unidad'][$idTemaCol] ?? 0.0);
                                        ?>
                                        <td class="ple-acta-celda-nota">
                                            <?= $fmt($promedioUnidad) ?>
                                        </td>
                                    <?php endforeach; ?>

                                    <td class="ple-acta-col-promedio">
                                        <span class="ple-historial-promedio-wrap">
                                            <strong class="ple-historial-promedio-num"><?= $fmt($promedioFinal) ?></strong>
                                            <span class="ple-nota-badge <?= $esAprobado ? 'aprobado' : 'reprobado' ?>">
                                                <?= $esAprobado ? 'Aprobado' : 'Reprobado' ?>
                                            </span>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
    <?php
    require __DIR__ . '/partials/layout_docente_fin.php';
    exit;
}

// =============================================================================
// ESTADO A: Vista de Listado de Cursos Finalizados Agrupados por Periodo -> Nivel
// =============================================================================
require_once __DIR__ . '/partials/tarjetas_grupos_nivel.php';

$cursosFinalizados = $numeroDocente !== ''
    ? Curso::obtenerFinalizadosPorDocente($pdo, $numeroDocente)
    : [];

$periodosConcluidos = [];
foreach ($cursosFinalizados as $cursoFin) {
    $idPer = (int) ($cursoFin['id_periodo'] ?? 0);
    if (!isset($periodosConcluidos[$idPer])) {
        $periodosConcluidos[$idPer] = [
            'id_periodo'     => $idPer,
            'nombre_periodo' => (string) ($cursoFin['nombre_periodo'] ?? 'Periodo Escolar'),
            'fecha_inicio'   => (string) ($cursoFin['fecha_inicio'] ?? ''),
            'fecha_fin'      => (string) ($cursoFin['fecha_fin'] ?? ''),
            'estado_periodo' => (string) ($cursoFin['estado_periodo'] ?? ''),
        ];
    }
}

$periodoParam = filter_input(INPUT_GET, 'periodo', FILTER_VALIDATE_INT);
$filtroPeriodo = ($periodoParam !== false && $periodoParam !== null && $periodoParam > 0 && isset($periodosConcluidos[$periodoParam]))
    ? (int) $periodoParam
    : 0;

$nivelesDisponibles = [];
foreach ($cursosFinalizados as $cursoFin) {
    $idPerCurso = (int) ($cursoFin['id_periodo'] ?? 0);
    if ($filtroPeriodo > 0 && $idPerCurso !== $filtroPeriodo) {
        continue;
    }
    $idNiv = (int) ($cursoFin['id_nivel'] ?? 0);
    $nombreNiv = pleDocenteObtenerNivelRaw($cursoFin);
    if ($idNiv > 0 && !isset($nivelesDisponibles[$idNiv])) {
        $nivelesDisponibles[$idNiv] = [
            'id_nivel'     => $idNiv,
            'nombre_nivel' => $nombreNiv !== '' ? $nombreNiv : ('Nivel #' . $idNiv),
        ];
    }
}
uasort(
    $nivelesDisponibles,
    static fn(array $a, array $b): int => strnatcasecmp($a['nombre_nivel'], $b['nombre_nivel'])
);

$nivelParam = filter_input(INPUT_GET, 'nivel', FILTER_VALIDATE_INT);
$filtroNivel = ($nivelParam !== false && $nivelParam !== null && $nivelParam > 0 && isset($nivelesDisponibles[$nivelParam]))
    ? (int) $nivelParam
    : 0;

$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
if (mb_strlen($busqueda, 'UTF-8') > 100) {
    $busqueda = mb_substr($busqueda, 0, 100, 'UTF-8');
}

$hayFiltrosActivos = ($filtroPeriodo > 0 || $filtroNivel > 0 || $busqueda !== '');

$cursosFiltrados = [];
foreach ($cursosFinalizados as $cursoFin) {
    if ($filtroPeriodo > 0 && (int) ($cursoFin['id_periodo'] ?? 0) !== $filtroPeriodo) {
        continue;
    }
    if ($filtroNivel > 0 && (int) ($cursoFin['id_nivel'] ?? 0) !== $filtroNivel) {
        continue;
    }
    if ($busqueda !== '') {
        $nivelRawCurso = pleDocenteObtenerNivelRaw($cursoFin);
        $nombreGrupoLimpio = pleDocenteFormatearNombreGrupo((string) ($cursoFin['nombre_grupo'] ?? ''), $nivelRawCurso);
        $pajar = implode(' ', [
            (string) ($cursoFin['nombre_grupo'] ?? ''),
            $nombreGrupoLimpio,
            $nivelRawCurso,
            'Nivel ' . $nivelRawCurso,
            (string) ($cursoFin['nombre_periodo'] ?? ''),
        ]);
        if (mb_stripos($pajar, $busqueda, 0, 'UTF-8') === false) {
            continue;
        }
    }
    $cursosFiltrados[] = $cursoFin;
}

$cursosPorPeriodo = [];
foreach ($cursosFiltrados as $cursoFin) {
    $idPer = (int) ($cursoFin['id_periodo'] ?? 0);
    if (!isset($cursosPorPeriodo[$idPer])) {
        $cursosPorPeriodo[$idPer] = [
            'id_periodo'     => $idPer,
            'nombre_periodo' => (string) ($cursoFin['nombre_periodo'] ?? 'Periodo Escolar'),
            'fecha_inicio'   => (string) ($cursoFin['fecha_inicio'] ?? ''),
            'fecha_fin'      => (string) ($cursoFin['fecha_fin'] ?? ''),
            'cursos'         => [],
        ];
    }
    $cursosPorPeriodo[$idPer]['cursos'][] = $cursoFin;
}

$tituloPagina    = 'Historial (PLE)';
$subtituloPagina = 'Cursos concluidos y consulta de calificaciones';
$migasDocente    = [
    ['texto' => 'Historial (PLE)'],
];

require __DIR__ . '/partials/layout_docente_inicio.php';
?>
            <section class="teacher-welcome-container ple-docente-hero-banner" aria-label="Historial de cursos finalizados">
                <div class="teacher-hero-unified-card">
                    <div class="teacher-hero-bg-image" style="background-image: url('<?= $urlEdificioDocPle ?>');" aria-hidden="true"></div>
                    <div class="teacher-hero-overlay" aria-hidden="true"></div>
                    <div class="teacher-hero-brand">
                        <div class="brand-crest" aria-hidden="true">
                            <img src="<?= $urlLogoTecDocPle ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" class="brand-crest-img" width="56" height="56">
                        </div>
                        <div class="brand-headings">
                            <h2>Historial de cursos finalizados</h2>
                            <p class="brand-tagline">Consulta en modo de solo lectura las calificaciones por unidad y el promedio final de tus grupos concluidos.</p>
                        </div>
                    </div>
                </div>
            </section>

            <?php if (empty($cursosFinalizados)): ?>
                <div class="ple-empty-state">
                    <h3>Aún no tienes cursos finalizados en el historial</h3>
                    <p>Los grupos aparecerán aquí automáticamente una vez que concluya la vigencia de su periodo escolar o se cierren las asignaciones.</p>
                </div>
            <?php else: ?>
                <section class="ple-toolbar-historial" aria-label="Filtros y búsqueda del historial de actas">
                    <form method="GET" action="historial.php" class="ple-historial-filtros-form" role="search">
                        <div class="ple-campo-filtro ple-campo-filtro-periodo">
                            <label for="filtroPeriodoHistorial">Periodo escolar</label>
                            <select name="periodo" id="filtroPeriodoHistorial" onchange="this.form.submit()">
                                <option value="0" <?= $filtroPeriodo === 0 ? 'selected' : '' ?>>Todos los periodos</option>
                                <?php foreach ($periodosConcluidos as $per): ?>
                                    <option value="<?= (int) $per['id_periodo'] ?>" <?= (int) $per['id_periodo'] === $filtroPeriodo ? 'selected' : '' ?>>
                                        <?= $e($per['nombre_periodo']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ple-campo-filtro ple-campo-filtro-nivel">
                            <label for="filtroNivelHistorial">Nivel</label>
                            <select name="nivel" id="filtroNivelHistorial" onchange="this.form.submit()">
                                <option value="0" <?= $filtroNivel === 0 ? 'selected' : '' ?>>Todos los niveles</option>
                                <?php foreach ($nivelesDisponibles as $niv): ?>
                                    <option value="<?= (int) $niv['id_nivel'] ?>" <?= (int) $niv['id_nivel'] === $filtroNivel ? 'selected' : '' ?>>
                                        Nivel <?= $e($niv['nombre_nivel']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="ple-campo-filtro ple-campo-busqueda">
                            <label for="busquedaHistorial">Buscar grupo</label>
                            <div class="ple-input-busqueda-wrap">
                                <svg class="ple-input-busqueda-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <input
                                    type="text"
                                    id="busquedaHistorial"
                                    name="busqueda"
                                    value="<?= $e($busqueda) ?>"
                                    placeholder="Buscar por grupo o nivel..."
                                    maxlength="100"
                                    autocomplete="off">
                            </div>
                        </div>

                        <div class="ple-historial-filtros-acciones">
                            <button type="submit" class="ple-historial-btn-buscar">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="11" cy="11" r="8"></circle>
                                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                </svg>
                                <span>Buscar</span>
                            </button>

                            <?php if ($hayFiltrosActivos): ?>
                                <a href="historial.php" class="ple-historial-btn-limpiar" title="Restablecer filtros">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="1 4 1 10 7 10"></polyline>
                                        <path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path>
                                    </svg>
                                    <span>Limpiar</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </section>

                <?php if (empty($cursosPorPeriodo)): ?>
                    <div class="ple-empty-state">
                        <h3>No se encontraron cursos con esos filtros</h3>
                        <p>Prueba ajustando el periodo, cambiando el nivel o limpiando el término de búsqueda.</p>
                        <?php if ($hayFiltrosActivos): ?>
                            <div class="ple-empty-state-actions">
                                <a href="historial.php" class="ple-historial-btn-limpiar">Limpiar filtros</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($cursosPorPeriodo as $bloquePeriodo): ?>
                        <?php
                        $totalGruposPeriodo = count($bloquePeriodo['cursos']);
                        $rangoPeriodo       = ($bloquePeriodo['fecha_inicio'] !== '' && $bloquePeriodo['fecha_fin'] !== '')
                            ? sprintf('%s a %s', $bloquePeriodo['fecha_inicio'], $bloquePeriodo['fecha_fin'])
                            : '';
                        ?>
                        <section class="ple-historial-periodo-bloque" aria-label="Periodo <?= $e($bloquePeriodo['nombre_periodo']) ?>">
                            <header class="ple-historial-periodo-header">
                                <div class="ple-historial-periodo-titulo">
                                    <h3><?= $e($bloquePeriodo['nombre_periodo']) ?></h3>
                                    <?php if ($rangoPeriodo !== ''): ?>
                                        <span class="ple-historial-periodo-fechas">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                                <line x1="3" y1="10" x2="21" y2="10"></line>
                                            </svg>
                                            <?= $e($rangoPeriodo) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="ple-badge ple-badge-disabled">
                                    <?= $totalGruposPeriodo ?> <?= $totalGruposPeriodo === 1 ? 'grupo concluido' : 'grupos concluidos' ?>
                                </span>
                            </header>

                            <?php
                            pleDocenteRenderizarGruposPorNivel($bloquePeriodo['cursos'], [
                                'url_base'           => 'historial.php?id=',
                                'texto_boton'        => 'Ver historial',
                                'mostrar_finalizado' => true,
                                'id_prefijo'         => 'hist-' . (int) $bloquePeriodo['id_periodo'],
                            ]);
                            ?>
                        </section>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
<?php require __DIR__ . '/partials/layout_docente_fin.php'; ?>
