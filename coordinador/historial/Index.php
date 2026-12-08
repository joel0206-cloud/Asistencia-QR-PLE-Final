<?php
/**
 * ASISTENCIA QR - Panel de Control Coordinador
 * Módulo: Historial de Asistencias y Periodos Escolares
 * Archivo: Index.php
 * Responsabilidad:
 *   1. Pestaña "Ciclo Activo": Pases de lista emitidos por todos los docentes en el ciclo vigente.
 *   2. Pestaña "Historial General": Archivo histórico de periodos escolares concluidos y sus sesiones.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';

require_once __DIR__ . '/ConsultasHistorial.php';
require_once __DIR__ . '/ExportadorHistorial.php';
require_once __DIR__ . '/../../includes/reportes_academicos_helper.php';

$tabActivo = in_array($_GET['tab'] ?? '', ['activo', 'reportes', 'general', 'reportes_terminados'], true) ? (string) $_GET['tab'] : 'activo';

// Datos compartidos de periodo activo (vigente: Activo o Pausado)
$periodosVigentesCoord = obtenerPeriodosVigentesCoordinador($pdo);
$idsVigentesCoord = array_map(static fn(array $p): int => (int) $p['id_periodo'], $periodosVigentesCoord);
$idPeriodoSeleccionadoCoord = (int) ($_GET['id_periodo'] ?? 0);
if ($idPeriodoSeleccionadoCoord > 0 && !in_array($idPeriodoSeleccionadoCoord, $idsVigentesCoord, true)) {
    $idPeriodoSeleccionadoCoord = 0;
}
if ($idPeriodoSeleccionadoCoord === 0 && !empty($periodosVigentesCoord)) {
    $idPeriodoSeleccionadoCoord = (int) $periodosVigentesCoord[0]['id_periodo'];
}

$periodoActivo = null;
foreach ($periodosVigentesCoord as $pvItem) {
    if ((int) $pvItem['id_periodo'] === $idPeriodoSeleccionadoCoord) {
        $periodoActivo = $pvItem;
        break;
    }
}
if ($periodoActivo === null && empty($periodosVigentesCoord)) {
    $periodoActivo = obtenerPeriodoActivoCoordinador($pdo);
    $idPeriodoSeleccionadoCoord = $periodoActivo !== null ? (int) $periodoActivo['id_periodo'] : 0;
}

$idPeriodoActivo = $idPeriodoSeleccionadoCoord;
$nombrePeriodoActivo = $periodoActivo !== null ? (string) $periodoActivo['nombre'] : 'Sin ciclo vigente';

// Parámetros de filtro para Ciclo Activo
$busqueda = trim((string) ($_GET['busqueda'] ?? ''));
$filtroDocente = trim((string) ($_GET['docente'] ?? ''));
$filtroGrupo = (int) ($_GET['grupo'] ?? 0);
$filtroEstado = trim((string) ($_GET['estado'] ?? ''));
if (!in_array($filtroEstado, ['Iniciada', 'Finalizada'], true)) {
    $filtroEstado = '';
}

// Parámetros de filtro para Historial General (Periodos Concluidos)
$filtroAnio = trim((string) ($_GET['anio'] ?? ''));

// Parámetros de filtro para Reportes Académicos (Coordinador)
// Esta pestaña es EXCLUSIVA para el Ciclo Activo en curso con clases y niveles activos
$repPeriodoCoord = $idPeriodoActivo;
$repDocenteCoord = trim((string) ($_GET['rep_docente'] ?? ''));
$repGrupoCoord = (int) ($_GET['rep_grupo'] ?? 0);

// Catálogo y parámetros para Reportes Generales de Periodos Terminados
$periodosTerminadosDisponibles = obtenerPeriodosCerradosParaReporte($pdo);
$idPeriodoTerminado = (int) ($_GET['rep_term_periodo'] ?? 0);
$nombrePeriodoTerminado = '';
if ($idPeriodoTerminado > 0) {
    foreach ($periodosTerminadosDisponibles as $ptItem) {
        if ((int) $ptItem['id_periodo'] === $idPeriodoTerminado) {
            $nombrePeriodoTerminado = (string) $ptItem['nombre'];
            break;
        }
    }
}
$repTermDocente = trim((string) ($_GET['rep_term_docente'] ?? ($_GET['docente'] ?? '')));
$repTermGrupo = (int) ($_GET['rep_term_grupo'] ?? ($_GET['grupo'] ?? 0));
$filtroNivel = (int) ($_GET['nivel'] ?? 0);
$totalGruposTerminados = 0;
$gruposTerminados = [];
$metricasPeriodoTerminado = [
    'total_grupos'        => 0,
    'total_docentes'      => 0,
    'total_alumnos'       => 0,
    'total_clases'        => 0,
    'promedio_general'    => 0.0,
];
$docentesFiltroTerm = [];
$gruposDocenteTerm = [];
$nivelesFiltroTerm = [];
$modoDetalleGrupoTerm = false;
$alumnosReporteTerm = [];
$totalClasesReporteTerm = 0;
$metricasReporteTerm = [
    'total_clases'        => 0,
    'total_alumnos'       => 0,
    'promedio_asistencia' => 0.0,
    'alumnos_en_riesgo'   => 0,
];
$horarioReporteTerm = ['dias_texto' => 'No asignado', 'rango_24h' => '--:-- - --:-- hrs'];
$calendarioReporteTerm = [];
$nombreGrupoReporteTerm = '';
$nombreDocenteReporteTerm = '';
$totalAlumnosRepTerm = 0;
$paginacionRepTerm = ['por_pagina' => 5, 'pagina_actual' => 1, 'total_paginas' => 1, 'desplazamiento' => 0];
$paginacion = ['por_pagina' => 5, 'pagina_actual' => 1, 'total_paginas' => 1, 'desplazamiento' => 0];
$alumnosPaginadosTerm = [];
$paramsExportRepTerm = '';

// Exportaciones XLSX, PDF y CSV respetando pestaña y filtros
if (isset($_GET['exportar'])) {
    $tipoExp = strtolower(trim((string) $_GET['exportar']));

    if ($tabActivo === 'reportes_terminados') {
        $idPeriodoTermExp = (int) ($_GET['rep_term_periodo'] ?? $idPeriodoTerminado);
        $grpTermExp = (int) ($_GET['rep_term_grupo'] ?? 0);
        $docTermExp = trim((string) ($_GET['rep_term_docente'] ?? ''));

        if ($grpTermExp > 0 && $docTermExp !== '' && $idPeriodoTermExp > 0) {
            $gruposDocExp = obtenerGruposDeDocenteCoordinador($pdo, $docTermExp, $idPeriodoTermExp);
            $grupoEncontrado = null;
            foreach ($gruposDocExp as $gItem) {
                if ((int) $gItem['id_grupo'] === $grpTermExp) {
                    $grupoEncontrado = $gItem;
                    break;
                }
            }
            if ($grupoEncontrado !== null) {
                $nomGrupoExp = repAcadFormatearGrupoNivel($grupoEncontrado['nombre_grupo'], $grupoEncontrado['nombre_level']);
                $nomPeriodoExp = (string) $grupoEncontrado['nombre_periodo'];
                if ($tipoExp === 'xlsx') {
                    exportarReporteAcademicoCompartidoXlsx($pdo, $docTermExp, $grpTermExp, $idPeriodoTermExp, $nomGrupoExp, $nomPeriodoExp, 'todo', '', 'coordinador');
                } elseif ($tipoExp === 'pdf') {
                    exportarReporteAcademicoCompartidoPdf($pdo, $docTermExp, $grpTermExp, $idPeriodoTermExp, $nomGrupoExp, $nomPeriodoExp, 'todo', '', 'coordinador');
                } elseif ($tipoExp === 'csv') {
                    exportarReporteAcademicoCompartidoCsv($pdo, $docTermExp, $grpTermExp, $idPeriodoTermExp, $nomGrupoExp, $nomPeriodoExp, 'todo', '');
                }
            }
        } else {
            $busqTermExp = trim((string) ($_GET['busqueda'] ?? ''));
            $docFiltroExp = trim((string) ($_GET['rep_term_docente'] ?? ($_GET['docente'] ?? '')));
            $nivTermExp = (int) ($_GET['nivel'] ?? 0);
            $nomPerTermExp = trim((string) ($_GET['nombre_periodo'] ?? ''));

            if ($idPeriodoTermExp > 0) {
                if ($nomPerTermExp === '') {
                    $resPer = obtenerResumenPeriodoHistorial($pdo, $idPeriodoTermExp);
                    $nomPerTermExp = $resPer ? (string) $resPer['nombre'] : ('Periodo_' . $idPeriodoTermExp);
                }
                if ($tipoExp === 'xlsx') {
                    exportarReporteGeneralPeriodoTerminadoXlsx($pdo, $idPeriodoTermExp, $busqTermExp, $docFiltroExp, $nivTermExp, $nomPerTermExp);
                } elseif ($tipoExp === 'pdf') {
                    exportarReporteGeneralPeriodoTerminadoPdf($pdo, $idPeriodoTermExp, $busqTermExp, $docFiltroExp, $nivTermExp, $nomPerTermExp);
                } elseif ($tipoExp === 'csv') {
                    exportarReporteGeneralPeriodoTerminadoCsv($pdo, $idPeriodoTermExp, $busqTermExp, $docFiltroExp, $nivTermExp, $nomPerTermExp);
                }
            }
        }
    } elseif ($tabActivo === 'reportes') {
        $docExp = trim((string) ($_GET['rep_docente'] ?? ''));
        $grpExp = (int) ($_GET['rep_grupo'] ?? 0);
        $perExp = $idPeriodoActivo; // Exclusivamente Ciclo Vigente (Activo o Pausado)
        $alcanceExp = trim((string) ($_GET['alcance'] ?? 'todo'));
        $valorExp = trim((string) ($_GET['valor'] ?? ''));

        if ($docExp !== '' && $grpExp > 0 && $perExp > 0) {
            $gruposDocExp = obtenerGruposDeDocenteCoordinador($pdo, $docExp, $perExp);
            $grupoEncontrado = null;
            foreach ($gruposDocExp as $gItem) {
                if ((int) $gItem['id_grupo'] === $grpExp) {
                    $grupoEncontrado = $gItem;
                    break;
                }
            }
            if ($grupoEncontrado !== null) {
                $nomGrupoExp = repAcadFormatearGrupoNivel($grupoEncontrado['nombre_grupo'], $grupoEncontrado['nombre_level']);
                $nomPeriodoExp = (string) $grupoEncontrado['nombre_periodo'];
                if ($tipoExp === 'xlsx') {
                    exportarReporteAcademicoCompartidoXlsx($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp, 'coordinador');
                } elseif ($tipoExp === 'pdf') {
                    exportarReporteAcademicoCompartidoPdf($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp, 'coordinador');
                } elseif ($tipoExp === 'csv') {
                    exportarReporteAcademicoCompartidoCsv($pdo, $docExp, $grpExp, $perExp, $nomGrupoExp, $nomPeriodoExp, $alcanceExp, $valorExp);
                }
            }
        }
    } elseif ($tabActivo === 'general') {
        if ($tipoExp === 'xlsx') {
            exportarPeriodosHistorialXlsx($pdo, $busqueda, $filtroAnio);
        } elseif ($tipoExp === 'pdf') {
            exportarPeriodosHistorialPdf($pdo, $busqueda, $filtroAnio);
        } elseif ($tipoExp === 'csv') {
            exportarPeriodosHistorialCsv($pdo, $busqueda, $filtroAnio);
        }
    } elseif ($idPeriodoActivo > 0) {
        if ($tipoExp === 'xlsx') {
            exportarSesionesHistorialCoordinadorXlsx($pdo, 'Vigente', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        } elseif ($tipoExp === 'pdf') {
            exportarSesionesHistorialCoordinadorPdf($pdo, 'Vigente', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        } elseif ($tipoExp === 'csv') {
            exportarSesionesHistorialCoordinadorCsv($pdo, 'Vigente', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        }
    }
}

// Control estricto de caché
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

$pagina = max(1, (int) ($_GET['pagina'] ?? 1));
$paginacion = calcularParametrosPaginacion(0, $pagina, 5);

// Conteos globales para badges de pestañas
$totalSesionesActivasBadge = $idPeriodoActivo > 0
    ? contarSesionesHistorialCoordinador($pdo, 'Vigente', $idPeriodoActivo)
    : 0;
$totalPeriodosCerradosBadge = contarPeriodosHistorial($pdo);

$docentesReporteCoord = [];
$gruposReporteCoord = [];
$alumnosReporteCoord = [];
$totalClasesReporteCoord = 0;
$horarioReporteCoord = null;
$calendarioReporteCoord = ['total_sesiones' => 0, 'meses' => [], 'semanas' => [], 'clases' => []];
$nombreDocenteReporteCoord = '';
$nombreGrupoReporteCoord = '';
$nombrePeriodoReporteCoord = $nombrePeriodoActivo;
$metricasReporteCoord = [
    'total_sesiones'    => 0,
    'total_alumnos'     => 0,
    'promedio_grupal'   => 0.0,
    'alumnos_regulares' => 0,
    'alumnos_en_riesgo' => 0,
    'alumnos_criticos'  => 0,
];
$paramsExportRepCoord = '';
$totalAlumnosRepCoord = 0;
$alumnosPaginadosCoord = [];
$paginacionRepCoord = calcularParametrosPaginacion(0, 1, 5);

if ($tabActivo === 'reportes') {
    $periodos = [];
    $totalPeriodos = 0;
    $aniosDisponibles = [];
    $sesiones = [];
    $totalSesiones = 0;
    $docentesFiltro = [];
    $gruposFiltro = [];
    $paginacion = calcularParametrosPaginacion(0, 1, 5);

    if ($repPeriodoCoord > 0) {
        $docentesReporteCoord = obtenerDocentesParaReporteCoordinador($pdo, $repPeriodoCoord);
        if (!empty($docentesReporteCoord)) {
            $docenteValido = false;
            foreach ($docentesReporteCoord as $dRep) {
                if ((string) $dRep['numero_docente'] === $repDocenteCoord) {
                    $docenteValido = true;
                    $nombreDocenteReporteCoord = (string) $dRep['nombre_completo'];
                    break;
                }
            }
            if (!$docenteValido) {
                $repDocenteCoord = (string) $docentesReporteCoord[0]['numero_docente'];
                $nombreDocenteReporteCoord = (string) $docentesReporteCoord[0]['nombre_completo'];
            }

            $gruposReporteCoord = obtenerGruposDeDocenteCoordinador($pdo, $repDocenteCoord, $repPeriodoCoord);
            if (!empty($gruposReporteCoord)) {
                $grupoSeleccionadoCoord = null;
                foreach ($gruposReporteCoord as $gRep) {
                    if ((int) $gRep['id_grupo'] === $repGrupoCoord) {
                        $grupoSeleccionadoCoord = $gRep;
                        break;
                    }
                }
                if ($grupoSeleccionadoCoord === null) {
                    $grupoSeleccionadoCoord = $gruposReporteCoord[0];
                    $repGrupoCoord = (int) $grupoSeleccionadoCoord['id_grupo'];
                }

                $nombreGrupoReporteCoord = repAcadFormatearGrupoNivel($grupoSeleccionadoCoord['nombre_grupo'], $grupoSeleccionadoCoord['nombre_level']);
                $nombrePeriodoReporteCoord = (string) $grupoSeleccionadoCoord['nombre_periodo'];

                $alumnosReporteCoord = obtenerReporteAcademicoAlumnosFiltrado($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $totalClasesReporteCoord = obtenerTotalClasesGrupoFiltrado($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $metricasReporteCoord = calcularMetricasReporteCompartido($alumnosReporteCoord, $totalClasesReporteCoord);
                $horarioReporteCoord = obtenerAsignacionHorariaGrupo($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);
                $calendarioReporteCoord = obtenerCalendarioSesionesReporte($pdo, $repDocenteCoord, $repGrupoCoord, $repPeriodoCoord);

                // Paginación de 5 registros por página para el listado de alumnos
                $paginaRep = max(1, (int) ($_GET['pagina'] ?? 1));
                $totalAlumnosRepCoord = count($alumnosReporteCoord);
                $paginacionRepCoord = calcularParametrosPaginacion($totalAlumnosRepCoord, $paginaRep, 5);
                $alumnosPaginadosCoord = array_slice($alumnosReporteCoord, $paginacionRepCoord['desplazamiento'], $paginacionRepCoord['por_pagina']);

                $paramsExportRepCoord = http_build_query([
                    'tab'         => 'reportes',
                    'rep_periodo' => $repPeriodoCoord,
                    'rep_docente' => $repDocenteCoord,
                    'rep_grupo'   => $repGrupoCoord,
                ]);
            }
        }
    }
} elseif ($tabActivo === 'reportes_terminados') {
    $periodos = [];
    $totalPeriodos = 0;
    $aniosDisponibles = [];
    $sesiones = [];
    $totalSesiones = 0;
    $docentesFiltro = [];
    $gruposFiltro = [];

    if ($idPeriodoTerminado > 0) {
        $metricasPeriodoTerminado = obtenerMetricasPeriodoTerminado($pdo, $idPeriodoTerminado);
        // Lista de docentes que impartieron clases en este periodo concluido
        $docentesFiltroTerm = obtenerDocentesParaReporteCoordinador($pdo, $idPeriodoTerminado);

        // Si se seleccionó un docente, obtener sus grupos específicos en ese periodo
        if ($repTermDocente !== '') {
            $gruposDocenteTerm = obtenerGruposDeDocenteCoordinador($pdo, $repTermDocente, $idPeriodoTerminado);
            if ($repTermGrupo > 0) {
                $grupoValido = false;
                foreach ($gruposDocenteTerm as $gItem) {
                    if ((int) $gItem['id_grupo'] === $repTermGrupo) {
                        $grupoValido = true;
                        break;
                    }
                }
                if (!$grupoValido) {
                    $repTermGrupo = 0;
                }
            }
        } else {
            $gruposDocenteTerm = [];
            $repTermGrupo = 0;
        }

        // Si hay docente Y grupo seleccionados, desplegar reporte nominal de alumnos
        if ($repTermDocente !== '' && $repTermGrupo > 0) {
            $modoDetalleGrupoTerm = true;
            $alumnosReporteTerm = obtenerReporteAcademicoAlumnosFiltrado($pdo, $repTermDocente, $repTermGrupo, $idPeriodoTerminado);
            $totalClasesReporteTerm = obtenerTotalClasesGrupoFiltrado($pdo, $repTermDocente, $repTermGrupo, $idPeriodoTerminado);
            $metricasReporteTerm = calcularMetricasReporteCompartido($alumnosReporteTerm, $totalClasesReporteTerm);
            $horarioReporteTerm = obtenerAsignacionHorariaGrupo($pdo, $repTermDocente, $repTermGrupo, $idPeriodoTerminado);
            $calendarioReporteTerm = obtenerCalendarioSesionesReporte($pdo, $repTermDocente, $repTermGrupo, $idPeriodoTerminado);

            $grupoSeleccionadoTerm = null;
            foreach ($gruposDocenteTerm as $gItem) {
                if ((int) $gItem['id_grupo'] === $repTermGrupo) {
                    $grupoSeleccionadoTerm = $gItem;
                    break;
                }
            }
            $nombreGrupoReporteTerm = $grupoSeleccionadoTerm ? repAcadFormatearGrupoNivel($grupoSeleccionadoTerm['nombre_grupo'], $grupoSeleccionadoTerm['nombre_level'] ?? ($grupoSeleccionadoTerm['nombre_nivel'] ?? '')) : 'Grupo';

            $nombreDocenteReporteTerm = $repTermDocente;
            foreach ($docentesFiltroTerm as $dItem) {
                if ((string) $dItem['numero_docente'] === $repTermDocente) {
                    $nombreDocenteReporteTerm = (string) $dItem['nombre_completo'];
                    break;
                }
            }

            // Paginación de alumnos (5 por página)
            $paginaRepTerm = max(1, (int) ($_GET['pagina'] ?? 1));
            $totalAlumnosRepTerm = count($alumnosReporteTerm);
            $paginacionRepTerm = calcularParametrosPaginacion($totalAlumnosRepTerm, $paginaRepTerm, 5);
            $paginacion = $paginacionRepTerm;
            $alumnosPaginadosTerm = array_slice($alumnosReporteTerm, $paginacionRepTerm['desplazamiento'], $paginacionRepTerm['por_pagina']);

            $paramsExportRepTerm = http_build_query([
                'tab'              => 'reportes_terminados',
                'rep_term_periodo' => $idPeriodoTerminado,
                'rep_term_docente' => $repTermDocente,
                'rep_term_grupo'   => $repTermGrupo,
            ]);
        } else {
            $modoDetalleGrupoTerm = false;
            $paginacion = calcularParametrosPaginacion(0, 1, 5);
        }
    } else {
        $paginacion = calcularParametrosPaginacion(0, 1, 5);
    }
} elseif ($tabActivo === 'general') {
    $totalPeriodos = contarPeriodosHistorial($pdo, $busqueda, $filtroAnio);
    $paginacion = calcularParametrosPaginacion($totalPeriodos, $pagina, 5);
    $periodos = obtenerPeriodosHistorial($pdo, $busqueda, $filtroAnio, $paginacion['por_pagina'], $paginacion['desplazamiento']);
    $aniosDisponibles = obtenerAniosPeriodosHistorial($pdo);
    $sesiones = [];
    $totalSesiones = 0;
    $docentesFiltro = [];
    $gruposFiltro = [];
} else {
    $periodos = [];
    $totalPeriodos = 0;
    $aniosDisponibles = [];
    if ($idPeriodoActivo > 0) {
        $docentesFiltro = obtenerDocentesConSesionesHistorial($pdo, $idPeriodoActivo, 'Vigente');
        $gruposFiltro = obtenerGruposConSesionesHistorial($pdo, $idPeriodoActivo, 'Vigente');
        $totalSesiones = contarSesionesHistorialCoordinador($pdo, 'Vigente', $idPeriodoActivo, $busqueda, $filtroDocente, $filtroGrupo, $filtroEstado);
        $paginacion = calcularParametrosPaginacion($totalSesiones, $pagina, 5);
        $sesiones = obtenerSesionesHistorialCoordinador(
            $pdo,
            'Vigente',
            $idPeriodoActivo,
            $busqueda,
            $filtroDocente,
            $filtroGrupo,
            $filtroEstado,
            $paginacion['por_pagina'],
            $paginacion['desplazamiento']
        );
    } else {
        $docentesFiltro = [];
        $gruposFiltro = [];
        $totalSesiones = 0;
        $paginacion = calcularParametrosPaginacion(0, 1, 5);
        $sesiones = [];
    }
}

// Datos del usuario en sesión
$nombreCoordinador = $usuarioSesion['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? 'Coordinador');
$iniciales = $usuarioSesion['iniciales'] ?? strtoupper(substr($nombreCoordinador, 0, 2));

$tituloPagina = $tabActivo === 'reportes_terminados'
    ? 'Reportes de Periodos Terminados | ASISTENCIA QR'
    : ($tabActivo === 'general'
        ? 'Historial General de Periodos | ASISTENCIA QR'
        : ($tabActivo === 'reportes'
            ? 'Reportes Académicos Docentes | ASISTENCIA QR'
            : 'Historial de Asistencias (Ciclo Activo) | ASISTENCIA QR'));
?>
<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="description" content="Consulta y auditoría de pases de lista docentes del ciclo activo y periodos escolares concluidos.">
  <script>
    (function() {
      try {
        var k = 'asistencia_qr_tema_r' + <?= (int) ($usuarioSesion['id_rol'] ?? ($_SESSION['id_rol'] ?? 1)) ?> + '_u' + encodeURIComponent(<?= json_encode((string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? 'coord'))) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = k;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(k) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>

  <!-- Estilos Globales Oficiales del Panel y Módulo -->
  <link rel="stylesheet" href="../../assets/css/coordinador/panel_coordinador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/panel_coordinador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/menu.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/menu.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/validaciones.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/validaciones.css') ?>">
  <link rel="stylesheet" href="../../assets/css/coordinador/periodos.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/coordinador/periodos.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/modo_oscuro.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/modo_oscuro.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/filtros.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/filtros.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/reportes_exportador.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/reportes_exportador.css') ?>">
  <link rel="stylesheet" href="../../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/css/compartido/mobile.css') ?>">
</head>

<body class="preload">
  <?= renderizarContenedorNotificaciones() ?>

  <div class="dashboard-wrapper preload" id="dashboardWrapper">
    <?php
    $seccionActiva = 'historial';
    require_once __DIR__ . '/../../menu.php';
    ?>

    <!-- Contenido Principal -->
    <main class="main-content <?= (isset($_COOKIE['asistencia_qr_sidebar_collapsed']) && $_COOKIE['asistencia_qr_sidebar_collapsed'] === 'true') ? 'sidebar-collapsed' : '' ?>" id="mainContent">
      <!-- Barra Superior Header -->
      <header class="top-header">
        <div class="header-left">
          <button type="button" class="menu-toggle-btn" id="openSidebarBtn" aria-label="Alternar menú lateral"
            title="Alternar menú lateral">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <line x1="3" y1="12" x2="21" y2="12"></line>
              <line x1="3" y1="6" x2="21" y2="6"></line>
              <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
          </button>
          <div class="header-title-box">
            <h1>Historial y Métricas</h1>
            <p>Auditoría institucional, concentrado de asistencias y reportes académicos</p>
          </div>
        </div>

        <div class="header-right">
          <div class="header-user-badge" title="Coordinador en sesión: <?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?>">
            <div class="header-user-avatar" aria-hidden="true">
              <span><?= htmlspecialchars($iniciales, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="header-user-details">
              <span class="header-user-role">Coordinador(a)</span>
              <span class="header-user-name"><?= htmlspecialchars($nombreCoordinador, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
          </div>

          <div class="header-date-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span id="currentDate">--</span>
          </div>
        </div>
      </header>

      <div class="periodos-container">
        <!-- Breadcrumbs -->
        <nav class="breadcrumb-nav" aria-label="Ruta de navegación">
          <ol class="breadcrumb-list">
            <li><a href="../PanelCoordinador.php" class="breadcrumb-link">
              <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
              </svg> Inicio</a>
            </li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li><a href="Index.php" class="breadcrumb-link">Historial y Métricas</a></li>
            <li class="breadcrumb-separator" aria-hidden="true">/</li>
            <li class="breadcrumb-item active" aria-current="page">
              <?= $tabActivo === 'reportes_terminados' ? 'Reportes de Periodos Terminados' : ($tabActivo === 'general' ? 'Historial General (Periodos Concluidos)' : ($tabActivo === 'reportes' ? 'Reportes Académicos' : 'Ciclo Activo')) ?>
            </li>
          </ol>
        </nav>

        <!-- Pestañas de Navegación del Historial -->
        <nav class="historial-tabs" role="tablist" aria-label="Secciones de historial del coordinador">
          <a href="Index.php?tab=activo"
             class="historial-tab-btn <?= $tabActivo === 'activo' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'activo' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Historial del Ciclo Activo</span>
            <span class="historial-tab-badge"><?= number_format($totalSesionesActivasBadge) ?></span>
          </a>

          <a href="Index.php?tab=reportes"
             class="historial-tab-btn <?= $tabActivo === 'reportes' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'reportes' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <line x1="18" y1="20" x2="18" y2="10"></line>
              <line x1="12" y1="20" x2="12" y2="4"></line>
              <line x1="6" y1="20" x2="6" y2="14"></line>
            </svg>
            <span>Reportes Académicos</span>
          </a>

          <a href="Index.php?tab=general"
             class="historial-tab-btn <?= $tabActivo === 'general' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'general' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
            </svg>
            <span>Historial General (Periodos Concluidos)</span>
            <span class="historial-tab-badge"><?= number_format($totalPeriodosCerradosBadge) ?></span>
          </a>

          <a href="Index.php?tab=reportes_terminados"
             class="historial-tab-btn <?= $tabActivo === 'reportes_terminados' ? 'active' : '' ?>"
             role="tab"
             aria-selected="<?= $tabActivo === 'reportes_terminados' ? 'true' : 'false' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
              <polyline points="14 2 14 8 20 8"></polyline>
              <line x1="16" y1="13" x2="8" y2="13"></line>
              <line x1="16" y1="17" x2="8" y2="17"></line>
              <polyline points="10 9 9 9 8 9"></polyline>
            </svg>
            <span>Reportes de Periodos Terminados</span>
            <span class="historial-tab-badge"><?= count($periodosTerminadosDisponibles) ?></span>
          </a>
        </nav>

        <?php if ($tabActivo === 'activo'): ?>
          <!-- =================================================================
               PESTAÑA 1: HISTORIAL DE PASES DE LISTA (CICLO ACTIVO)
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">
                Pases de Lista del Ciclo Activo
              </h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                Supervisión en tiempo real de las sesiones emitidas por los docentes en el ciclo vigente (<strong><?= htmlspecialchars($nombrePeriodoActivo, ENT_QUOTES, 'UTF-8') ?></strong>).
              </p>
            </div>
            <a href="../periodos/Index.php" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: var(--color-primary, #db2777);">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
              </svg>
              <span>Ir a Periodos Escolares</span>
            </a>
          </div>

          <?php if ($idPeriodoActivo === 0): ?>
            <div class="table-card" style="padding: 3.5rem 1.5rem; text-align: center;">
              <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 520px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">No hay un ciclo escolar vigente</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">
                  Actualmente no hay un ciclo escolar activo o en pausa. Todos los pases de lista y registros de periodos concluidos se encuentran archivados en la pestaña <strong>Historial General</strong>.
                </p>
              </div>
            </div>
          <?php else: ?>
            <!-- Barra de Filtros de Sesiones Docentes -->
            <div class="toolbar-card filter-toolbar">
              <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosHistorialActivo">
                <input type="hidden" name="tab" value="activo">
                <div class="toolbar-search-group">
                  <div class="search-input-wrapper">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <circle cx="11" cy="11" r="8"></circle>
                      <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="text" name="busqueda" class="search-input"
                      placeholder="Buscar docente, grupo o nivel..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                      aria-label="Buscar sesiones activas" autocomplete="off">
                  </div>

                  <?php if (count($periodosVigentesCoord) > 1): ?>
                  <select name="id_periodo" class="filter-select" aria-label="Filtrar por periodo vigente" onchange="var d=this.form.querySelector('[name=docente]'); if(d){d.selectedIndex=0;} var g=this.form.querySelector('[name=grupo]'); if(g){g.selectedIndex=0;} this.form.submit()">
                    <?php foreach ($periodosVigentesCoord as $pv): ?>
                      <option value="<?= (int) $pv['id_periodo'] ?>" <?= $idPeriodoActivo === (int) $pv['id_periodo'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string) $pv['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $pv['estado'] === 'Pausado' ? ' (Pausado)' : '' ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php else: ?>
                  <input type="hidden" name="id_periodo" value="<?= $idPeriodoActivo ?>">
                  <?php endif; ?>

                  <?php if (!empty($docentesFiltro)): ?>
                  <select name="docente" class="filter-select" aria-label="Filtrar por docente" onchange="this.form.submit()">
                    <option value="">Todos los docentes</option>
                    <?php foreach ($docentesFiltro as $doc): ?>
                      <option value="<?= htmlspecialchars($doc['numero_identificador'], ENT_QUOTES, 'UTF-8') ?>" <?= $filtroDocente === $doc['numero_identificador'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($doc['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php endif; ?>

                  <?php if (!empty($gruposFiltro)): ?>
                  <select name="grupo" class="filter-select" aria-label="Filtrar por grupo" onchange="this.form.submit()">
                    <option value="0">Todos los grupos</option>
                    <?php foreach ($gruposFiltro as $g): ?>
                      <option value="<?= (int) $g['id_grupo'] ?>" <?= $filtroGrupo === (int) $g['id_grupo'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars(repAcadFormatearGrupoNivel($g['nombre_grupo'], $g['nombre_level'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <?php endif; ?>

                  <select name="estado" class="filter-select" aria-label="Filtrar por estado de sesión" onchange="this.form.submit()">
                    <option value="">Todos los estados</option>
                    <option value="Finalizada" <?= $filtroEstado === 'Finalizada' ? 'selected' : '' ?>>Finalizadas</option>
                    <option value="Iniciada" <?= $filtroEstado === 'Iniciada' ? 'selected' : '' ?>>En curso (Iniciadas)</option>
                  </select>

                  <?php if ($busqueda !== '' || $filtroDocente !== '' || $filtroGrupo > 0 || $filtroEstado !== ''): ?>
                  <a href="Index.php?tab=activo" class="btn-filter-reset" title="Restablecer filtros">
                    Limpiar
                  </a>
                  <?php endif; ?>
                </div>

                <!-- Exportaciones -->
                <div class="toolbar-actions">
                  <span class="export-label">Exportar:</span>
                  <a href="Index.php?tab=activo&exportar=xlsx&id_periodo=<?= (int) $idPeriodoActivo ?>&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export excel" title="Exportar a Excel (.xlsx)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                    <span>Excel</span>
                  </a>
                  <a href="Index.php?tab=activo&exportar=pdf&id_periodo=<?= (int) $idPeriodoActivo ?>&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export pdf" title="Exportar a PDF (.pdf)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                    <span>PDF</span>
                  </a>
                  <a href="Index.php?tab=activo&exportar=csv&id_periodo=<?= (int) $idPeriodoActivo ?>&busqueda=<?= urlencode($busqueda) ?>&docente=<?= urlencode($filtroDocente) ?>&grupo=<?= $filtroGrupo ?>&estado=<?= urlencode($filtroEstado) ?>" class="btn-export csv" title="Exportar a CSV (.csv)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                    <span>CSV</span>
                  </a>
                </div>
              </form>
            </div>

            <!-- Tabla de Pases de Lista Activos -->
            <div class="table-card">
              <div class="table-responsive">
                <table class="data-table" id="tablaSesionesActivas">
                  <thead>
                    <tr>
                      <th style="width: 50px;">#</th>
                      <th>Fecha de Emisión</th>
                      <th>Docente</th>
                      <th>Grupo y Nivel</th>
                      <th style="text-align: center;">Total Alumnos</th>
                      <th>Asistencias</th>
                      <th>Estado</th>
                      <th style="text-align: center; width: 110px;">Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($sesiones)): ?>
                      <tr>
                        <td colspan="8" style="text-align: center; padding: 3.5rem 1.5rem;">
                          <p style="font-size: 0.95rem; color: var(--text-muted); margin: 0;">
                            No se encontraron pases de lista en el ciclo activo con los filtros actuales.
                          </p>
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php $indice = $paginacion['desplazamiento'] + 1; foreach ($sesiones as $s): ?>
                        <tr>
                          <td class="cell-numero"><?= $indice++ ?></td>
                          <td>
                            <strong><?= htmlspecialchars(date('d/m/Y', strtotime((string) $s['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?></strong><br>
                            <small style="color: var(--text-muted);"><?= htmlspecialchars(date('H:i', strtotime((string) $s['fecha_hora_inicio'])), ENT_QUOTES, 'UTF-8') ?> hrs</small>
                          </td>
                          <td>
                            <strong><?= htmlspecialchars((string) $s['nombre_docente'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                            <small style="color: var(--text-muted);"><?= htmlspecialchars((string) $s['numero_docente'], ENT_QUOTES, 'UTF-8') ?></small>
                          </td>
                          <td>
                            <?= repAcadRenderizarBadgeGrupoNivel($s['nombre_grupo'], $s['nombre_level'], 'badge-nivel') ?>
                          </td>
                          <td style="text-align: center;">
                            <span class="badge-count"><?= (int) $s['total_alumnos'] ?></span>
                          </td>
                          <td>
                            <div class="asist-badges-row">
                              <span class="asist-mini-badge presente" title="Presentes">&check; <?= (int) $s['total_presentes'] ?></span>
                              <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=activo&filtro=Inasistencia" class="asist-mini-badge inasistencia" style="text-decoration: none;" title="Ver alumnos que faltaron">&cross; <?= (int) $s['total_inasistencias'] ?></a>
                              <span class="asist-mini-badge retardo" title="Retardos">&#9201; <?= (int) $s['total_retardos'] ?></span>
                              <span class="asist-mini-badge justificado" title="Justificados">&#8505; <?= (int) $s['total_justificados'] ?></span>
                            </div>
                          </td>
                          <td>
                            <span class="status-badge <?= $s['estado'] === 'Finalizada' ? 'status-badge-inactive' : 'status-badge-active' ?>">
                              <span class="status-dot"></span>
                              <?= htmlspecialchars((string) $s['estado'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                          </td>
                          <td style="text-align: center;">
                            <div class="table-actions-cell" style="justify-content: center;">
                              <a href="DetalleSesion.php?id=<?= (int) $s['id_sesion'] ?>&tab=activo" class="btn-table-action view" title="Ver pase de lista completo">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                  <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                              </a>
                            </div>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <div class="table-footer">
                <div class="table-footer-info">
                  Mostrando <?= count($sesiones) ?> de <?= $totalSesiones ?> sesiones emitidas
                </div>
                <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], [
                    'tab' => 'activo',
                    'busqueda' => $busqueda,
                    'docente' => $filtroDocente,
                    'grupo' => $filtroGrupo > 0 ? $filtroGrupo : '',
                    'estado' => $filtroEstado,
                ]) ?>
                <span>ASISTENCIA QR &bull; Programa de Inglés</span>
              </div>
            </div>
          <?php endif; ?>

        <?php elseif ($tabActivo === 'reportes'): ?>
          <!-- =================================================================
               PESTAÑA 2: REPORTES ACADÉMICOS POR DOCENTE Y GRUPO
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">Reportes Académicos por Docente</h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Supervisión y descarga de concentrados de asistencias por maestro, grupo y calendario real de clases (<?= htmlspecialchars($nombrePeriodoReporteCoord, ENT_QUOTES, 'UTF-8') ?>).</p>
            </div>
          </div>

          <?php if ($repPeriodoCoord <= 0): ?>
            <div class="table-card" style="padding: 3rem 1.5rem; text-align: center;">
              <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 540px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">No hay un ciclo activo en curso</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0 0 1.25rem 0;">
                  La pestaña de <strong>Reportes Académicos</strong> está reservada exclusivamente para el seguimiento y supervisión en vivo del ciclo activo con sus clases y niveles correspondientes. Para consultar el historial de ciclos concluidos, utiliza la pestaña de reportes de periodos terminados.
                </p>
                <a href="Index.php?tab=reportes_terminados" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: var(--color-primary, #db2777); color: #ffffff; padding: 0.65rem 1.25rem; border-radius: 10px; font-weight: 600;">
                  <span>Ver Reportes de Periodos Terminados</span>
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                  </svg>
                </a>
              </div>
            </div>
          <?php elseif (empty($docentesReporteCoord)): ?>
            <div class="table-card" style="padding: 2.5rem; text-align: center;">
              <strong style="display: block; font-size: 1rem; color: var(--text-main); margin-bottom: 0.35rem;">No hay docentes con grupos asignados en este periodo.</strong>
              <p style="margin: 0; font-size: 0.88rem; color: var(--text-muted);">Cuando existan asignaciones activas de docentes a grupos, podrás consultar y exportar sus reportes aquí.</p>
            </div>
          <?php else: ?>
            <!-- Barra de Filtros con Horario Expandido (24h) -->
            <section class="rep-filter-bar" aria-label="Seleccionar docente y grupo para reporte académico">
              <form method="get" action="Index.php" class="rep-filter-form" id="formReporteCoord">
                <input type="hidden" name="tab" value="reportes">
                <?php if (count($periodosVigentesCoord) <= 1): ?>
                  <input type="hidden" name="id_periodo" value="<?= (int) $repPeriodoCoord ?>">
                <?php endif; ?>
                <input type="hidden" name="rep_periodo" value="<?= (int) $repPeriodoCoord ?>">

                <div class="rep-filter-controls">
                  <?php if (count($periodosVigentesCoord) > 1): ?>
                    <div class="rep-field-group">
                      <label for="repPeriodoCoordSelect" class="rep-field-label">Periodo:</label>
                      <select id="repPeriodoCoordSelect" name="id_periodo" class="rep-field-select" onchange="var d=document.getElementById('repDocenteCoordSelect'); if(d){d.selectedIndex=-1;} var g=document.getElementById('repGrupoCoordSelect'); if(g){g.selectedIndex=-1;} this.form.submit()">
                        <?php foreach ($periodosVigentesCoord as $pv): ?>
                          <option value="<?= (int) $pv['id_periodo'] ?>" <?= $repPeriodoCoord === (int) $pv['id_periodo'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $pv['nombre'], ENT_QUOTES, 'UTF-8') ?><?= $pv['estado'] === 'Pausado' ? ' (Pausado)' : '' ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  <?php endif; ?>
                  <div class="rep-field-group">
                    <label for="repDocenteCoordSelect" class="rep-field-label">Docente:</label>
                    <select id="repDocenteCoordSelect" name="rep_docente" class="rep-field-select" onchange="var g=document.getElementById('repGrupoCoordSelect'); if(g){g.value='0';} this.form.submit();">
                      <?php foreach ($docentesReporteCoord as $docItem): ?>
                        <option value="<?= htmlspecialchars((string) $docItem['numero_docente'], ENT_QUOTES, 'UTF-8') ?>" <?= $repDocenteCoord === (string) $docItem['numero_docente'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars((string) $docItem['nombre_completo'] . ' (' . (string) $docItem['numero_docente'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="rep-field-group">
                    <label for="repGrupoCoordSelect" class="rep-field-label">Grupo Asignado:</label>
                    <select id="repGrupoCoordSelect" name="rep_grupo" class="rep-field-select" onchange="this.form.submit();">
                      <?php foreach ($gruposReporteCoord as $grpItem): ?>
                        <option value="<?= (int) $grpItem['id_grupo'] ?>" <?= $repGrupoCoord === (int) $grpItem['id_grupo'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars(repAcadFormatearGrupoNivel($grpItem['nombre_grupo'], $grpItem['nombre_level']), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <button type="submit" class="rep-btn-consultar">Consultar</button>
                </div>

                <?php if ($horarioReporteCoord !== null): ?>
                  <div class="rep-filter-divider" aria-hidden="true"></div>
                  <div class="rep-schedule-box">
                    <div class="rep-schedule-col">
                      <span class="rep-schedule-kicker">Días de Impartición:</span>
                      <strong class="rep-schedule-days"><?= htmlspecialchars($horarioReporteCoord['dias_semana'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="rep-schedule-col rep-schedule-col-right">
                      <span class="rep-schedule-kicker">Horario Oficial (24h):</span>
                      <span class="rep-schedule-hours"><?= htmlspecialchars($horarioReporteCoord['horario_24h'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                <?php endif; ?>
              </form>
            </section>

            <!-- Tarjetas KPI del Maestro Seleccionado -->
            <div class="coord-report-kpis">
              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-blue" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) $metricasReporteCoord['total_sesiones'] ?></span>
                  <span class="coord-kpi-label">Clases del Maestro</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-purple" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-3-3.87"></path><path d="M9 21v-2a4 4 0 0 1 3-3.87"></path><circle cx="9" cy="7" r="4"></circle><circle cx="17" cy="7" r="3"></circle></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) $metricasReporteCoord['total_alumnos'] ?></span>
                  <span class="coord-kpi-label">Alumnos del Grupo</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-green" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= number_format((float) $metricasReporteCoord['promedio_grupal'], 1) ?>%</span>
                  <span class="coord-kpi-label">Promedio Grupal</span>
                </div>
              </div>

              <div class="coord-kpi-card">
                <div class="coord-kpi-icon kpi-pink" aria-hidden="true">
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                </div>
                <div class="coord-kpi-data">
                  <span class="coord-kpi-value"><?= (int) ($metricasReporteCoord['alumnos_en_riesgo'] + $metricasReporteCoord['alumnos_criticos']) ?></span>
                  <span class="coord-kpi-label">Alumnos en Riesgo</span>
                </div>
              </div>
            </div>

            <!-- Tabla Nominal de Alumnos del Maestro -->
            <div class="table-card rep-table-card">
              <div class="table-header-bar" style="display: flex; justify-content: space-between; align-items: center; padding: 1rem 1.25rem; border-bottom: 1px solid var(--border-color); flex-wrap: wrap; gap: 0.75rem;">
                <div>
                  <h3 style="margin: 0; font-size: 1rem; font-weight: 700; color: var(--text-main);">
                    Reporte Académico: <?= htmlspecialchars($nombreDocenteReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  </h3>
                  <p style="margin: 0.15rem 0 0; font-size: 0.82rem; color: var(--text-muted);">
                    <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($nombrePeriodoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  </p>
                </div>

                <?php if ($paramsExportRepCoord !== ''): ?>
                  <div class="export-actions rep-export-toolbar" role="group" aria-label="Exportar reporte académico del docente">
                    <span class="export-label">Ciclo completo:</span>
                    <a href="Index.php?exportar=xlsx&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export excel btn-xlsx" title="Descargar ciclo completo en Excel (.xlsx)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="17"></line><line x1="16" y1="13" x2="8" y2="17"></line></svg>
                      <span>Excel</span>
                    </a>
                    <a href="Index.php?exportar=pdf&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export pdf btn-pdf" title="Descargar ciclo completo en PDF (.pdf)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                      <span>PDF</span>
                    </a>
                    <a href="Index.php?exportar=csv&<?= htmlspecialchars($paramsExportRepCoord, ENT_QUOTES, 'UTF-8') ?>" class="btn-export csv btn-csv" title="Descargar ciclo completo en CSV (.csv)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                      <span>CSV</span>
                    </a>
                    <?= renderizarExportadorInteligenteReporte('Index.php?' . $paramsExportRepCoord, $calendarioReporteCoord, $nombreGrupoReporteCoord) ?>
                  </div>
                <?php endif; ?>
              </div>

              <div class="table-responsive">
                <table class="data-table rep-academic-table">
                  <thead>
                    <tr>
                      <th class="rep-col-num">#</th>
                      <th class="rep-col-matricula">Matrícula</th>
                      <th class="rep-col-alumno">Alumno</th>
                      <th class="rep-col-carrera">Carrera / Grupo</th>
                      <th class="rep-col-stat">✓ Asist.</th>
                      <th class="rep-col-stat">📋 Perm.</th>
                      <th class="rep-col-stat">✗ Faltas</th>
                      <th class="rep-col-pct">% Asistencia</th>
                      <th class="rep-col-status">Estado</th>
                      <th class="rep-col-obs">Observaciones e Incidencias</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php if (empty($alumnosReporteCoord)): ?>
                      <tr>
                        <td colspan="10" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                          No hay alumnos activos inscritos en este grupo.
                        </td>
                      </tr>
                    <?php else: ?>
                      <?php foreach ($alumnosPaginadosCoord as $idxRep => $aluRep): ?>
                        <tr>
                          <td class="rep-col-num cell-numero"><strong><?= $paginacionRepCoord['desplazamiento'] + $idxRep + 1 ?></strong></td>
                          <td class="rep-col-matricula">
                            <span class="rep-matricula-text"><?= htmlspecialchars((string) $aluRep['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
                          </td>
                          <td class="rep-col-alumno">
                            <span class="rep-student-name"><?= htmlspecialchars((string) $aluRep['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                          </td>
                          <td class="rep-col-carrera">
                            <div class="rep-carrera-wrapper">
                              <span class="rep-badge-carrera" title="<?= htmlspecialchars((string) $aluRep['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(repAcadAbreviarCarrera((string) $aluRep['nombre_carrera']), ENT_QUOTES, 'UTF-8') ?></span>
                              <?php if (!empty($aluRep['grupo_academico'])): ?>
                                <span class="rep-badge-grupo"><?= htmlspecialchars((string) $aluRep['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                              <?php endif; ?>
                            </div>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-asist" title="Asistencias: <?= (int) $aluRep['total_asistencias'] ?>">✓ <?= (int) $aluRep['total_asistencias'] ?></span>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-perm" title="Permisos justificados: <?= (int) $aluRep['total_permisos'] ?>">📋 <?= (int) $aluRep['total_permisos'] ?></span>
                          </td>
                          <td class="rep-col-stat">
                            <span class="rep-breakdown-pill pill-faltas" title="Faltas injustificadas: <?= (int) $aluRep['total_faltas'] ?>">✗ <?= (int) $aluRep['total_faltas'] ?></span>
                          </td>
                          <td class="rep-col-pct">
                            <strong class="rep-plain-emphasis rep-plain-pct"><?= number_format((float) $aluRep['porcentaje_asistencia'], 1) ?>%</strong>
                          </td>
                          <td class="rep-col-status">
                            <strong class="rep-plain-emphasis rep-plain-status"><?= htmlspecialchars((string) $aluRep['estado_academico'], ENT_QUOTES, 'UTF-8') ?></strong>
                          </td>
                          <td class="rep-col-obs">
                            <?php if (!empty($aluRep['observaciones_acumuladas'])): ?>
                              <span class="rep-obs-tag" title="<?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>">
                                📝 <?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>
                              </span>
                            <?php else: ?>
                              <span class="rep-obs-empty">Sin incidencias</span>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>

              <div class="table-footer">
                <div class="table-footer-info">
                  <?php if ($totalAlumnosRepCoord > 0): ?>
                    Mostrando <?= ($paginacionRepCoord['desplazamiento'] + 1) ?>-<?= min($paginacionRepCoord['desplazamiento'] + $paginacionRepCoord['por_pagina'], $totalAlumnosRepCoord) ?> de <?= $totalAlumnosRepCoord ?> alumno(s) del grupo <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  <?php else: ?>
                    Mostrando 0 alumnos del grupo <?= htmlspecialchars($nombreGrupoReporteCoord, ENT_QUOTES, 'UTF-8') ?>
                  <?php endif; ?>
                </div>
                <?= renderizarPaginacion($paginacionRepCoord['pagina_actual'], $paginacionRepCoord['total_paginas'], [
                    'tab'         => 'reportes',
                    'rep_periodo' => $repPeriodoCoord,
                    'rep_docente' => $repDocenteCoord,
                    'rep_grupo'   => $repGrupoCoord,
                ], 'pagina') ?>
                <span>ASISTENCIA QR &bull; Reportes Académicos</span>
              </div>
            </div>
          <?php endif; ?>

        <?php elseif ($tabActivo === 'reportes_terminados'): ?>
          <!-- =================================================================
               PESTAÑA 4: REPORTES GENERALES DE PERIODOS TERMINADOS
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">
                Reportes Generales de Periodos Terminados
              </h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">
                Concentrado institucional de desempeño, asistencias y grupos de ciclos concluidos (<strong><?= htmlspecialchars($nombrePeriodoTerminado ?: 'Sin ciclos concluidos', ENT_QUOTES, 'UTF-8') ?></strong>).
              </p>
            </div>
            <a href="../periodos/Index.php" class="btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; background: var(--color-primary, #db2777);">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
              </svg>
              <span>Catálogo de Periodos</span>
            </a>
          </div>

          <?php if (empty($periodosTerminadosDisponibles)): ?>
            <div class="table-card" style="padding: 3.5rem 1.5rem; text-align: center;">
              <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 520px;">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                  <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="8" x2="12" y2="12"></line>
                    <line x1="12" y1="16" x2="12.01" y2="16"></line>
                  </svg>
                </div>
                <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">No hay ciclos concluidos para generar reportes</h3>
                <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">Cuando un periodo escolar finalice y pase a estado archivado (Cerrado), podrás consultar y exportar aquí sus concentrados generales de asistencias.</p>
              </div>
            </div>
          <?php else: ?>
            <!-- Barra de Filtros con Estilo Oficial y Horario Expandido (24h) -->
            <section class="rep-filter-bar" aria-label="Seleccionar periodo concluido, docente y grupo">
              <form method="get" action="Index.php" class="rep-filter-form" id="formReportesTerminados">
                <input type="hidden" name="tab" value="reportes_terminados">

                <div class="rep-filter-controls">
                  <?php
                  $periodosPorAnio = [];
                  foreach ($periodosTerminadosDisponibles as $pt) {
                      $anioGrupo = !empty($pt['fecha_inicio']) ? substr((string) $pt['fecha_inicio'], 0, 4) : 'Otros';
                      $periodosPorAnio[$anioGrupo][] = $pt;
                  }
                  krsort($periodosPorAnio);
                  $anioTermSeleccionado = trim((string) ($_GET['rep_term_anio'] ?? ''));
                  if ($anioTermSeleccionado === '' && $idPeriodoTerminado > 0) {
                      foreach ($periodosTerminadosDisponibles as $pt) {
                          if ((int) $pt['id_periodo'] === $idPeriodoTerminado && !empty($pt['fecha_inicio'])) {
                              $anioTermSeleccionado = substr((string) $pt['fecha_inicio'], 0, 4);
                              break;
                          }
                      }
                  }
                  $periodosFiltradosPorAnio = $anioTermSeleccionado !== ''
                      ? ($periodosPorAnio[$anioTermSeleccionado] ?? [])
                      : $periodosTerminadosDisponibles;
                  ?>

                  <!-- Selector de Año -->
                  <div class="rep-field-group" style="min-width: 170px;">
                    <label for="repTermAnioSelect" class="rep-field-label">Año:</label>
                    <select name="rep_term_anio" id="repTermAnioSelect" class="rep-field-select" onchange="var p=document.getElementById('repTermPeriodoSelect'); if(p){p.value='0';} var d=document.getElementById('repTermDocenteSelect'); if(d){d.value='';} var g=document.getElementById('repTermGrupoSelect'); if(g){g.value='0';} this.form.submit();">
                      <option value="" <?= $anioTermSeleccionado === '' ? 'selected' : '' ?>>Selecciona un año</option>
                      <?php foreach (array_keys($periodosPorAnio) as $anioOpt): ?>
                        <option value="<?= htmlspecialchars((string) $anioOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $anioTermSeleccionado === (string) $anioOpt ? 'selected' : '' ?>>
                          <?= htmlspecialchars((string) $anioOpt, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <!-- Periodo Concluido -->
                  <div class="rep-field-group" style="min-width: 240px;">
                    <label for="repTermPeriodoSelect" class="rep-field-label">Periodo Concluido:</label>
                    <select name="rep_term_periodo" id="repTermPeriodoSelect" class="rep-field-select" onchange="var d=document.getElementById('repTermDocenteSelect'); if(d){d.value='';} var g=document.getElementById('repTermGrupoSelect'); if(g){g.value='0';} this.form.submit();">
                      <option value="0" <?= $idPeriodoTerminado <= 0 ? 'selected' : '' ?>>Selecciona un periodo</option>
                      <?php foreach ($periodosFiltradosPorAnio as $pt): ?>
                        <option value="<?= (int) $pt['id_periodo'] ?>" <?= $idPeriodoTerminado === (int) $pt['id_periodo'] ? 'selected' : '' ?>>
                          📁 <?= htmlspecialchars((string) $pt['nombre'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <!-- Docente Titular -->
                  <div class="rep-field-group" style="min-width: 250px;">
                    <label for="repTermDocenteSelect" class="rep-field-label">Docente:</label>
                    <select name="rep_term_docente" id="repTermDocenteSelect" class="rep-field-select" onchange="var g=document.getElementById('repTermGrupoSelect'); if(g){g.value='0';} this.form.submit();" <?= $idPeriodoTerminado <= 0 ? 'disabled' : '' ?>>
                      <option value="" <?= empty($repTermDocente) ? 'selected' : '' ?>>Selecciona un docente</option>
                      <?php foreach ($docentesFiltroTerm as $doc): ?>
                        <option value="<?= htmlspecialchars((string) $doc['numero_docente'], ENT_QUOTES, 'UTF-8') ?>" <?= $repTermDocente === (string) $doc['numero_docente'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars((string) $doc['nombre_completo'] . ' (' . (string) $doc['numero_docente'] . ')', ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <!-- Grupo Asignado -->
                  <div class="rep-field-group" style="min-width: 220px;">
                    <label for="repTermGrupoSelect" class="rep-field-label">Grupo Asignado:</label>
                    <select name="rep_term_grupo" id="repTermGrupoSelect" class="rep-field-select" onchange="this.form.submit();" <?= ($idPeriodoTerminado <= 0 || empty($repTermDocente)) ? 'disabled' : '' ?>>
                      <option value="0" <?= $repTermGrupo <= 0 ? 'selected' : '' ?>>Selecciona un grupo</option>
                      <?php foreach ($gruposDocenteTerm as $grpItem): ?>
                        <option value="<?= (int) $grpItem['id_grupo'] ?>" <?= $repTermGrupo === (int) $grpItem['id_grupo'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars(repAcadFormatearGrupoNivel($grpItem['nombre_grupo'], $grpItem['nombre_level'] ?? ($grpItem['nombre_nivel'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <?php if ($idPeriodoTerminado > 0 || $repTermDocente !== '' || $repTermGrupo > 0): ?>
                    <a href="Index.php?tab=reportes_terminados" class="btn-filter-reset" title="Restablecer filtros" style="height: 40px; display: inline-flex; align-items: center; padding: 0 1rem; border-radius: 10px; text-decoration: none;">
                      Limpiar
                    </a>
                  <?php endif; ?>
                </div>

                <?php if ($modoDetalleGrupoTerm && $horarioReporteTerm !== null): ?>
                  <!-- Divisor y Bloque de Horario Expandido (24h) -->
                  <div class="rep-filter-divider" aria-hidden="true"></div>
                  <div class="rep-schedule-box">
                    <div class="rep-schedule-col">
                      <span class="rep-schedule-kicker">Días de Impartición:</span>
                      <strong class="rep-schedule-days"><?= htmlspecialchars((string) ($horarioReporteTerm['dias_semana'] ?? 'No asignado'), ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="rep-schedule-col rep-schedule-col-right">
                      <span class="rep-schedule-kicker">Horario Oficial (24h):</span>
                      <span class="rep-schedule-hours"><?= htmlspecialchars((string) ($horarioReporteTerm['horario_24h'] ?? '--:-- - --:-- hrs'), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                <?php endif; ?>
              </form>
            </section>

            <?php if ($modoDetalleGrupoTerm): ?>
              <!-- =============================================================
                   VISTA B: DETALLE NOMINAL DEL GRUPO EN PERIODO TERMINADO
                   ============================================================= -->
              <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
                <div>
                  <h3 style="font-size: 1.15rem; font-weight: 700; margin: 0; color: var(--text-main);">
                    Reporte Nominal: <?= htmlspecialchars($nombreDocenteReporteTerm, ENT_QUOTES, 'UTF-8') ?>
                  </h3>
                  <p style="font-size: 0.85rem; color: var(--text-muted); margin: 0.25rem 0 0 0;">
                    Grupo: <strong><?= htmlspecialchars($nombreGrupoReporteTerm, ENT_QUOTES, 'UTF-8') ?></strong> &bull; Periodo: <?= htmlspecialchars($nombrePeriodoTerminado, ENT_QUOTES, 'UTF-8') ?> <span style="background: rgba(239, 68, 68, 0.15); color: #ef4444; padding: 2px 8px; border-radius: 6px; font-size: 0.75rem; font-weight: 600; margin-left: 0.4rem;">Ciclo Concluido (Solo lectura)</span>
                  </p>
                </div>
              </div>

              <?php if ((int) ($metricasReporteTerm['total_sesiones'] ?? 0) <= 0): ?>
                <div class="table-card" style="padding: 3.5rem 1.5rem; text-align: center;">
                  <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 520px;">
                    <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                      <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                      </svg>
                    </div>
                    <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">
                      Aún no hay pases de lista finalizados
                    </h3>
                    <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">
                      El reporte nominal de asistencias para este grupo únicamente se genera cuando el docente ha finalizado al menos un pase de lista.
                    </p>
                  </div>
                </div>
              <?php else: ?>
              <!-- Tarjetas KPI del Grupo Terminado -->
              <div class="coord-report-kpis">
                <div class="coord-kpi-card">
                  <div class="coord-kpi-icon kpi-blue" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                  </div>
                  <div class="coord-kpi-data">
                    <span class="coord-kpi-value"><?= (int) ($metricasReporteTerm['total_sesiones'] ?? 0) ?></span>
                    <span class="coord-kpi-label">Clases del Maestro</span>
                  </div>
                </div>

                <div class="coord-kpi-card">
                  <div class="coord-kpi-icon kpi-purple" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                  </div>
                  <div class="coord-kpi-data">
                    <span class="coord-kpi-value"><?= (int) $metricasReporteTerm['total_alumnos'] ?></span>
                    <span class="coord-kpi-label">Alumnos del Grupo</span>
                  </div>
                </div>

                <div class="coord-kpi-card">
                  <div class="coord-kpi-icon kpi-green" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                  </div>
                  <div class="coord-kpi-data">
                    <span class="coord-kpi-value"><?= number_format((float) ($metricasReporteTerm['promedio_grupal'] ?? 0), 1) ?>%</span>
                    <span class="coord-kpi-label">Promedio Grupal</span>
                  </div>
                </div>

                <div class="coord-kpi-card">
                  <div class="coord-kpi-icon kpi-pink" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                  </div>
                  <div class="coord-kpi-data">
                    <span class="coord-kpi-value"><?= (int) (($metricasReporteTerm['alumnos_en_riesgo'] ?? 0) + ($metricasReporteTerm['alumnos_criticos'] ?? 0)) ?></span>
                    <span class="coord-kpi-label">Alumnos en Riesgo</span>
                  </div>
                </div>
              </div>

              <!-- Tabla Nominal de Alumnos y Exportaciones del Grupo -->
              <div class="table-card rep-table-card">
                <div class="rep-table-toolbar">
                  <div class="rep-table-meta">
                    <h3 class="rep-table-title">Concentrado Nominal de Asistencias</h3>
                    <span class="rep-table-subtitle"><?= htmlspecialchars($nombreGrupoReporteTerm, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($nombrePeriodoTerminado, ENT_QUOTES, 'UTF-8') ?></span>
                  </div>

                  <div class="toolbar-actions" style="margin-left: auto;">
                    <span class="export-label">Ciclo Completo:</span>
                    <a href="Index.php?<?= $paramsExportRepTerm ?>&exportar=xlsx" class="btn-export excel btn-xlsx" title="Descargar reporte en Microsoft Excel (.xlsx)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                      <span>Excel</span>
                    </a>
                    <a href="Index.php?<?= $paramsExportRepTerm ?>&exportar=pdf" class="btn-export pdf btn-pdf" title="Descargar reporte en PDF (.pdf)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                      <span>PDF</span>
                    </a>
                    <a href="Index.php?<?= $paramsExportRepTerm ?>&exportar=csv" class="btn-export csv btn-csv" title="Descargar reporte en CSV (.csv)">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                      <span>CSV</span>
                    </a>
                    <?= renderizarExportadorInteligenteReporte('Index.php?' . $paramsExportRepTerm, $calendarioReporteTerm, $nombreGrupoReporteTerm) ?>
                  </div>
                </div>

                <div class="table-responsive">
                  <table class="data-table rep-academic-table">
                    <thead>
                      <tr>
                        <th class="rep-col-num">#</th>
                        <th class="rep-col-matricula">Matrícula</th>
                        <th class="rep-col-alumno">Alumno</th>
                        <th class="rep-col-carrera">Carrera / Grupo</th>
                        <th class="rep-col-stat">✓ Asist.</th>
                        <th class="rep-col-stat">📋 Perm.</th>
                        <th class="rep-col-stat">✗ Faltas</th>
                        <th class="rep-col-pct">% Asistencia</th>
                        <th class="rep-col-status">Estado</th>
                        <th class="rep-col-obs">Observaciones e Incidencias</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($alumnosReporteTerm)): ?>
                        <tr>
                          <td colspan="10" style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted);">
                            No se encontraron alumnos registrados en este grupo para el periodo concluido seleccionado.
                          </td>
                        </tr>
                      <?php else: ?>
                        <?php foreach ($alumnosPaginadosTerm as $idxRep => $aluRep): ?>
                          <tr>
                            <td class="rep-col-num cell-numero"><strong><?= $paginacionRepTerm['desplazamiento'] + $idxRep + 1 ?></strong></td>
                            <td class="rep-col-matricula">
                              <span class="rep-matricula-text"><?= htmlspecialchars((string) $aluRep['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="rep-col-alumno">
                              <span class="rep-student-name"><?= htmlspecialchars((string) $aluRep['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td class="rep-col-carrera">
                              <div class="rep-carrera-wrapper">
                                <span class="rep-badge-carrera" title="<?= htmlspecialchars((string) $aluRep['nombre_carrera'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(repAcadAbreviarCarrera((string) $aluRep['nombre_carrera']), ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($aluRep['grupo_academico'])): ?>
                                  <span class="rep-badge-grupo"><?= htmlspecialchars((string) $aluRep['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                              </div>
                            </td>
                            <td class="rep-col-stat">
                              <span class="rep-breakdown-pill pill-asist" title="Asistencias: <?= (int) $aluRep['total_asistencias'] ?>">✓ <?= (int) $aluRep['total_asistencias'] ?></span>
                            </td>
                            <td class="rep-col-stat">
                              <span class="rep-breakdown-pill pill-perm" title="Permisos justificados: <?= (int) $aluRep['total_permisos'] ?>">📋 <?= (int) $aluRep['total_permisos'] ?></span>
                            </td>
                            <td class="rep-col-stat">
                              <span class="rep-breakdown-pill pill-faltas" title="Faltas injustificadas: <?= (int) $aluRep['total_faltas'] ?>">✗ <?= (int) $aluRep['total_faltas'] ?></span>
                            </td>
                            <td class="rep-col-pct">
                              <strong class="rep-plain-emphasis rep-plain-pct"><?= number_format((float) $aluRep['porcentaje_asistencia'], 1) ?>%</strong>
                            </td>
                            <td class="rep-col-status">
                              <strong class="rep-plain-emphasis rep-plain-status"><?= htmlspecialchars((string) $aluRep['estado_academico'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </td>
                            <td class="rep-col-obs">
                              <?php if (!empty($aluRep['observaciones_acumuladas'])): ?>
                                <span class="rep-obs-tag" title="<?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>">
                                  📝 <?= htmlspecialchars((string) $aluRep['observaciones_acumuladas'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                              <?php else: ?>
                                <span class="rep-obs-empty">Sin incidencias</span>
                              <?php endif; ?>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      <?php endif; ?>
                    </tbody>
                  </table>
                </div>

                <div class="table-footer">
                  <div class="table-footer-info">
                    <?php if ($totalAlumnosRepTerm > 0): ?>
                      Mostrando <?= ($paginacionRepTerm['desplazamiento'] + 1) ?>-<?= min($paginacionRepTerm['desplazamiento'] + $paginacionRepTerm['por_pagina'], $totalAlumnosRepTerm) ?> de <?= $totalAlumnosRepTerm ?> alumno(s) del grupo <?= htmlspecialchars($nombreGrupoReporteTerm, ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                      Mostrando 0 alumnos del grupo <?= htmlspecialchars($nombreGrupoReporteTerm, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                  </div>
                  <?= renderizarPaginacion($paginacionRepTerm['pagina_actual'], $paginacionRepTerm['total_paginas'], [
                      'tab'              => 'reportes_terminados',
                      'rep_term_periodo' => $idPeriodoTerminado,
                      'rep_term_docente' => $repTermDocente,
                      'rep_term_grupo'   => $repTermGrupo,
                  ], 'pagina') ?>
                  <span>ASISTENCIA QR &bull; Reporte Histórico</span>
                </div>
              </div>
              <?php endif; ?>

            <?php else: ?>
              <!-- =============================================================
                   ESTADO INICIAL / VACÍO: SELECCIÓN REQUERIDA
                   ============================================================= -->
              <div class="table-card" style="padding: 3.5rem 1.5rem; text-align: center;">
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; margin: 0 auto; max-width: 520px;">
                  <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.14); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                      <polyline points="14 2 14 8 20 8"></polyline>
                      <line x1="16" y1="13" x2="8" y2="13"></line>
                      <line x1="16" y1="17" x2="8" y2="17"></line>
                      <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                  </div>
                  <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">
                    <?php if ($idPeriodoTerminado <= 0): ?>
                      Selecciona un periodo concluido
                    <?php elseif (empty($repTermDocente)): ?>
                      Selecciona un docente
                    <?php else: ?>
                      Selecciona un grupo asignado
                    <?php endif; ?>
                  </h3>
                  <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">
                    <?php if ($idPeriodoTerminado <= 0): ?>
                      Por favor, selecciona un periodo, su docente y su respectivo grupo para consultar el reporte nominal de asistencias.
                    <?php elseif (empty($repTermDocente)): ?>
                      Por favor, selecciona el docente del periodo <strong><?= htmlspecialchars($nombrePeriodoTerminado, ENT_QUOTES, 'UTF-8') ?></strong> para listar sus grupos asignados.
                    <?php else: ?>
                      Por favor, selecciona el grupo asignado para desplegar el concentrado nominal de asistencias.
                    <?php endif; ?>
                  </p>
                </div>
              </div>
            <?php endif; ?>
          <?php endif; ?>

        <?php else: ?>
          <!-- =================================================================
               PESTAÑA 3: HISTORIAL GENERAL (PERIODOS CONCLUIDOS)
               ================================================================= -->
          <div class="module-header-action" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
              <h2 class="historial-detalle-titulo" style="font-size: 1.25rem; font-weight: 700; margin: 0; color: var(--text-main);">Ciclos Escolares Concluidos</h2>
              <p class="historial-detalle-subtitulo" style="font-size: 0.88rem; color: var(--text-muted); margin: 0.2rem 0 0 0;">Archivo histórico de periodos cerrados. Al abrir un ciclo podrás consultar sus docentes, alumnos y pases de lista.</p>
            </div>
          </div>

          <!-- Barra de Herramientas (Búsqueda, Filtros y Exportaciones) -->
          <div class="toolbar-card filter-toolbar">
            <form method="get" action="Index.php" class="toolbar-form" id="formFiltrosHistorial">
              <input type="hidden" name="tab" value="general">
              <div class="toolbar-search-group">
                <div class="search-input-wrapper">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                  </svg>
                  <input type="text" name="busqueda" id="buscarPeriodoInput" class="search-input"
                    placeholder="Buscar por nombre de periodo..." value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                    aria-label="Buscar periodos archivados" autocomplete="off">
                </div>

                <?php if (!empty($aniosDisponibles)): ?>
                <select name="anio" id="filtroAnioSelect" class="filter-select" aria-label="Filtrar por año" onchange="this.form.submit()">
                  <option value="">Todos los años</option>
                  <?php foreach ($aniosDisponibles as $a): ?>
                    <option value="<?= $a ?>" <?= $filtroAnio === (string) $a ? 'selected' : '' ?>><?= $a ?></option>
                  <?php endforeach; ?>
                </select>
                <?php endif; ?>

                <?php if ($busqueda !== '' || $filtroAnio !== ''): ?>
                <a href="Index.php?tab=general" class="btn-filter-reset" id="btnLimpiarPeriodos" title="Restablecer filtros">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>
                  Limpiar
                </a>
                <?php endif; ?>
              </div>

              <!-- Botones de Exportación Oficial -->
              <div class="toolbar-actions">
                <span class="export-label">Exportar:</span>
                <a href="Index.php?tab=general&exportar=xlsx&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export excel" id="btnExportXlsx" title="Exportar a Microsoft Excel (.xlsx)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="8" y1="13" x2="16" y2="13"></line><line x1="8" y1="17" x2="16" y2="17"></line></svg>
                  <span>Excel</span>
                </a>
                <a href="Index.php?tab=general&exportar=pdf&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export pdf" id="btnExportPdf" title="Exportar a formato PDF (.pdf)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="M9 15h6"></path><path d="M9 11h6"></path></svg>
                  <span>PDF</span>
                </a>
                <a href="Index.php?tab=general&exportar=csv&busqueda=<?= urlencode($busqueda) ?>&anio=<?= urlencode($filtroAnio) ?>" class="btn-export csv" id="btnExportCsv" title="Exportar a CSV (.csv)">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                  <span>CSV</span>
                </a>
              </div>
            </form>
          </div>

          <!-- Tabla de Periodos Archivados -->
          <div class="table-card">
            <div class="table-responsive">
              <table class="data-table" id="tablaPeriodos">
                <thead>
                  <tr>
                    <th style="width: 50px;">#</th>
                    <th>Periodo Escolar</th>
                    <th>Vigencia (Inicio - Fin)</th>
                    <th style="text-align: center;">Grupos</th>
                    <th style="text-align: center;">Docentes</th>
                    <th style="text-align: center;">Alumnos</th>
                    <th>Estado</th>
                    <th style="text-align: center; width: 140px;">Acciones</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($periodos)): ?>
                    <tr>
                      <td colspan="8" style="text-align: center; padding: 3.5rem 1.5rem;">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin: 0 auto; max-width: 480px;">
                          <div style="width: 56px; height: 56px; border-radius: 50%; background: rgba(219, 39, 119, 0.15); color: var(--color-primary, #db2777); display: flex; align-items: center; justify-content: center; margin-bottom: 1rem;">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                              <circle cx="12" cy="12" r="10"></circle>
                              <line x1="12" y1="8" x2="12" y2="12"></line>
                              <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                          </div>
                          <h3 style="font-size: 1.15rem; font-weight: 700; color: var(--text-main); margin: 0 0 0.5rem 0;">No se encontraron periodos en el historial</h3>
                          <p style="font-size: 0.92rem; color: var(--text-muted); line-height: 1.5; margin: 0;">Los periodos escolares terminados aparecerán en este catálogo para su consulta permanente.</p>
                        </div>
                      </td>
                    </tr>
                  <?php else: ?>
                    <?php $indice = $paginacion['desplazamiento'] + 1; foreach ($periodos as $p): ?>
                      <tr>
                        <td class="cell-numero"><?= $indice++ ?></td>
                        <td>
                          <strong class="periodo-nombre-cell"><?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </td>
                        <td>
                          <?= htmlspecialchars(date('d/m/Y', strtotime($p['fecha_inicio'])), ENT_QUOTES, 'UTF-8') ?> — 
                          <?= htmlspecialchars(date('d/m/Y', strtotime($p['fecha_fin'])), ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td style="text-align: center;">
                          <span class="badge-count"><?= (int) $p['total_grupos'] ?></span>
                        </td>
                        <td style="text-align: center;">
                          <span class="badge-count"><?= (int) $p['total_docentes'] ?></span>
                        </td>
                        <td style="text-align: center;">
                          <span class="badge-count"><?= (int) $p['total_alumnos'] ?></span>
                        </td>
                        <td>
                          <span class="status-badge status-badge-inactive">
                            <span class="status-dot"></span>
                            Archivado
                          </span>
                        </td>
                        <td style="text-align: center;">
                          <div class="table-actions-cell" style="justify-content: center;">
                            <a href="Detalle.php?id=<?= (int) $p['id_periodo'] ?>" class="btn-table-action view btn-ver-detalle" data-tooltip="Ver detalle" title="Ver detalle del periodo: <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver detalle del periodo <?= htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                              </svg>
                            </a>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <div class="table-footer">
              <div class="table-footer-info">
                Mostrando <?= count($periodos) ?> de <?= $totalPeriodos ?> periodos archivados
              </div>
              <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], ['tab' => 'general', 'busqueda' => $busqueda, 'anio' => $filtroAnio]) ?>
              <span>ASISTENCIA QR &bull; Programa de Inglés</span>
            </div>
          </div>
        <?php endif; ?>
      </div>
    </main>
  </div>

  <!-- Scripts Oficiales del Coordinador -->
  <script src="../../assets/js/coordinador/panel_coordinador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/coordinador/panel_coordinador.js') ?>"></script>
  <script src="../../assets/js/compartido/reportes_exportador.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../../assets/js/compartido/reportes_exportador.js') ?>"></script>
</body>
</html>
