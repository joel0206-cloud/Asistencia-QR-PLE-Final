<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/aula.php
 *
 * Responsabilidad: Vista de detalle del curso (Aula Virtual) donde el docente
 * gestiona temas, actividades y materiales didácticos conectados a la BD.
 */

declare(strict_types=1);

// 1. Verificar sesión del docente
require_once __DIR__ . '/../../includes/auth_docente.php';

// 2. Conexión a Base de Datos, Fachada del Curso y Modelos Active Record
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';
require_once __DIR__ . '/../../ple_backend/modelos/Tema.php';
require_once __DIR__ . '/../../ple_backend/modelos/Actividad.php';
require_once __DIR__ . '/../../ple_backend/modelos/Material.php';
require_once __DIR__ . '/../../ple_backend/modelos/Entrega.php';
require_once __DIR__ . '/../../ple_backend/modelos/Calificacion.php';

// 3. Capturar y validar el ID del curso desde la URL
$idCurso = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idCurso) {
  header('Location: index.php');
  exit;
}

// Persistir en sesión del servidor el curso activo para evitar enviarlo por inputs ocultos
$_SESSION['ple_curso_activo_id'] = $idCurso;

// 4. Obtener el detalle del curso, sus temas y los temarios clonables de otros grupos del mismo nivel (RF4-8)
$curso = \Ple\Fachadas\Curso::obtenerPorId($pdo, $idCurso);
$tituloCurso = $curso !== null
  ? sprintf('%s — Grupo %s', $curso['nivel_idioma'], $curso['nombre_grupo'])
  : 'Detalle del Curso';
$totalAlumnosGrupo = (int) ($curso['total_alumnos'] ?? 0);
$temasAula = Tema::obtenerPorCurso($pdo, $idCurso);

$numeroDocenteSesion = (string) ($usuarioSesion['numero_docente'] ?? '');
$nivelCursoActual    = (string) ($curso['nivel_idioma'] ?? '');
$temariosClonables   = Tema::obtenerTemariosClonables($pdo, $numeroDocenteSesion, $nivelCursoActual, $idCurso);

// 5. Obtener las entregas pendientes de calificar y agruparlas por actividad (TAREA 2 y TAREA 4)
$entregasPorCalificar   = Entrega::obtenerEntregasPorCalificar($pdo, $idCurso);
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

// 6. Obtener las entregas ya calificadas y agruparlas por Unidad y Tarea (RF7-3)
$entregasCalificadas = Calificacion::obtenerEntregasCalificadas($pdo, $idCurso);
$unidadesCalificadas = [];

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
        $unidadesCalificadas[$idTema]['tareas'][$idAct] = [
            'actividad_id'     => $idAct,
            'actividad_titulo' => (string) ($entregaCal['actividad_titulo'] ?? 'Actividad'),
            'ponderacion'      => (float) ($entregaCal['ponderacion'] ?? 0),
            'entregas'         => [],
        ];
    }

    $unidadesCalificadas[$idTema]['tareas'][$idAct]['entregas'][] = $entregaCal;
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title><?= htmlspecialchars($tituloCurso, ENT_QUOTES, 'UTF-8') ?> | Portal Docente PLE</title>
    <link rel="stylesheet" href="../assets/css/style_docente.css">
</head>

<body>
    <div class="ple-sidebar-overlay" id="pleOverlay"></div>

    <header class="ple-topbar">
        <div class="ple-topbar-left">
            <button type="button" class="ple-menu-btn" aria-label="Alternar menú lateral">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            <div class="ple-topbar-brand" style="display: flex; align-items: center; gap: 0.75rem; margin-left: 1rem;">
                <h2 style="margin: 0; font-size: 1.25rem; color: #334155;">Plataforma PLE</h2>
                <span style="font-size: 0.85rem; color: #64748b; margin-top: 0.2rem;">Portal Docente</span>
            </div>
        </div>

        <div class="ple-topbar-right">
            <div class="ple-avatar" title="Docente PLE">
                <?= htmlspecialchars((string) ($usuarioSesion['iniciales'] ?? 'DC'), ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </header>

    <?php require_once __DIR__ . '/../includes/sidebar_docente.php'; ?>

    <div class="ple-content-area">
        <main class="ple-main-content">
            <div class="ple-aula-banner">
                <h2><?= htmlspecialchars($curso['nivel_idioma'] ?? 'Curso') ?> &mdash;
                    <?= htmlspecialchars($curso['nombre_grupo'] ?? 'A') ?></h2>
                <p><?= htmlspecialchars($curso[''] ?? 'Gestión del Aula Virtual') ?> &bull;
                    <?= htmlspecialchars($curso['nombre_periodo'] ?? 'Actual') ?></p>
            </div>

            <!-- Barra de Herramientas del Aula (TAREA 1: Menú de Pestañas "Trabajo de clase" y "Por Calificar") -->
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

            <!-- SECCIÓN 1: Pestaña "Trabajo de clase" -->
            <section id="seccionTrabajoClase" class="ple-tab-panel active">
                <!-- Listado de Temas o Empty State -->
                <?php if (empty($temasAula)): ?>
                <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
                        stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
                        <path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aquí podrás asignar trabajos
                    </h3>
                    <p style="margin: 0; color: #64748b; font-size: 0.95rem;">Puedes añadir temas, actividades y
                        material de
                        apoyo para tus alumnos.</p>
                </div>
                <?php else: ?>
                <?php foreach ($temasAula as $tema): ?>
                <?php
          $idTemaActual = (int) $tema['id_tema'];
          $actividades  = Actividad::obtenerPorTema($pdo, $idTemaActual);
          ?>
                <article class="ple-tema-card">
                    <!-- Cabecera del Tema (TAREA 2 y 3: .unidad-header-top alinea Título + Acciones; Descripción debajo) -->
                    <header class="ple-tema-header">
                        <div class="unidad-header-top"
                            style="display: flex; justify-content: space-between; align-items: flex-start;">
                            <h3><?= htmlspecialchars($tema['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?></h3>

                            <div class="ple-tema-header-acciones">
                                <button type="button" class="ple-btn-aula ple-btn-submit btn-crear-tarea desktop-only"
                                    data-id-tema="<?= $idTemaActual ?>">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    Crear tarea
                                </button>

                                <!-- Menú Contextual (Kebab Menu) de la Unidad -->
                                <div class="ple-kebab-container">
                                    <button type="button" class="ple-kebab-btn"
                                        aria-label="Opciones de la unidad">&#8942;</button>
                                    <ul class="ple-kebab-dropdown" role="menu">
                                        <li class="mobile-only" role="none">
                                            <button type="button" class="ple-kebab-item btn-crear-tarea"
                                                data-id-tema="<?= $idTemaActual ?>">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <line x1="12" y1="5" x2="12" y2="19"></line>
                                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                                </svg>
                                                Crear tarea
                                            </button>
                                        </li>

                                        <li role="none">
                                            <button type="button" class="ple-kebab-item btn-editar-tema"
                                                data-id="<?= $idTemaActual ?>"
                                                data-titulo="<?= htmlspecialchars($tema['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-descripcion="<?= htmlspecialchars((string) ($tema['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                data-orden="<?= (int) ($tema['orden'] ?? 1) ?>">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <path
                                                        d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7">
                                                    </path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z">
                                                    </path>
                                                </svg>
                                                Editar
                                            </button>
                                        </li>

                                        <li role="none">
                                            <button type="button" class="ple-kebab-item danger btn-eliminar-elemento"
                                                data-id="<?= $idTemaActual ?>" data-tipo="tema">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                    stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                    stroke-linejoin="round">
                                                    <polyline points="3 6 5 6 21 6"></polyline>
                                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                    <path d="M10 11v6"></path>
                                                    <path d="M14 11v6"></path>
                                                </svg>
                                                Eliminar
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($tema['descripcion'])): ?>
                        <p class="ple-tema-descripcion">
                            <?= htmlspecialchars((string) $tema['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <?php endif; ?>
                    </header>

                    <!-- Listado Dinámico de Actividades (Tareas) del Tema -->
                    <?php if (empty($actividades)): ?>
                    <div class="tema-vacio">
                        No hay tareas asignadas en este tema aún. Haz clic en + Crear tarea para agregar
                        una actividad.
                    </div>
                    <?php else: ?>
                    <?php foreach ($actividades as $actividad): ?>
                    <?php
                $idActividadActual = (int) $actividad['id_actividad'];
                $materiales        = Material::obtenerPorActividad($pdo, $idActividadActual);
                $entregasActividad = Entrega::obtenerPorActividad($pdo, $idActividadActual);
                $totalEntregas     = count($entregasActividad);
                ?>
                    <!-- Fila de Tarea (Grid 3fr Izquierda | 2fr Derecha) -->
                    <div class="ple-tarea-row">
                        <!-- Columna Izquierda (3/5): Información de la Tarea y Kebab Menu &#8942; -->
                        <div class="ple-tarea-info">
                            <div class="ple-tarea-header-top">
                                <h3 class="ple-tarea-titulo">
                                    <?= htmlspecialchars($actividad['titulo'] ?? 'Sin título', ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <!-- Menú Contextual (Kebab Menu) de la Tarea -->
                                <div class="ple-kebab-container">
                                    <button type="button" class="ple-kebab-btn"
                                        aria-label="Opciones de la tarea">&#8942;</button>
                                    <div class="ple-kebab-dropdown" role="menu">
                                        <button type="button" class="ple-kebab-item btn-editar-tarea"
                                            data-id="<?= $idActividadActual ?>"
                                            data-titulo="<?= htmlspecialchars($actividad['titulo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                            data-descripcion="<?= htmlspecialchars((string) ($actividad['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                            data-fecha-limite="<?= htmlspecialchars(substr(str_replace(' ', 'T', (string) ($actividad['fecha_limite'] ?? '')), 0, 16), ENT_QUOTES, 'UTF-8') ?>"
                                            data-ponderacion="<?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7">
                                                </path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z">
                                                </path>
                                            </svg>
                                            Editar
                                        </button>

                                        <button type="button" class="ple-kebab-item danger btn-eliminar-elemento"
                                            data-id="<?= $idActividadActual ?>" data-tipo="actividad">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($actividad['descripcion'])): ?>
                            <p class="ple-tarea-instrucciones">
                                <?= htmlspecialchars((string) $actividad['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                            </p>
                            <?php endif; ?>
                            <div class="ple-tarea-metricas">
                                <span class="ple-metrica-item">
                                    Valor:
                                    <strong><?= number_format((float) ($actividad['valor_porcentaje'] ?? 0), 0) ?>%</strong>
                                </span>
                                <span class="ple-metrica-item">
                                    Entregas: <strong><?= $totalEntregas ?> / <?= $totalAlumnosGrupo ?></strong> alumnos
                                </span>
                            </div>
                        </div>

                        <!-- Columna Derecha (2/5): Gestión de Material Didáctico -->
                        <div class="ple-tarea-materiales">
                            <?php if (empty($materiales)): ?>
                            <p class="ple-sin-material">
                                Sin material didáctico adjunto.
                            </p>
                            <?php else: ?>
                            <?php foreach ($materiales as $material): ?>
                            <?php
                        $extRaw = strtolower(trim((string) ($material['tipo_archivo'] ?? pathinfo((string) $material['nombre_archivo'], PATHINFO_EXTENSION))));
                        $esPdf  = ($extRaw === 'pdf');
                        $claseIcono = $esPdf ? 'ple-icono-pdf' : 'ple-icono-word';
                        $etiquetaTipo = match ($extRaw) {
                          'pdf'          => 'PDF',
                          'doc', 'docx'  => 'Documento Word',
                          'ppt', 'pptx'  => 'Presentación PPT',
                          'xls', 'xlsx'  => 'Hoja de Cálculo',
                          default        => strtoupper($extRaw !== '' ? $extRaw : 'ARCHIVO'),
                        };
                        ?>
                            <div class="ple-material-item">
                                <div class="ple-material-icono <?= $claseIcono ?>" aria-hidden="true">
                                    <?php if ($esPdf): ?>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                    </svg>
                                    <?php else: ?>
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                        <line x1="12" y1="18" x2="12" y2="12"></line>
                                        <line x1="9" y1="15" x2="15" y2="15"></line>
                                    </svg>
                                    <?php endif; ?>
                                </div>
                                <div class="ple-material-info">
                                    <p class="ple-material-nombre"
                                        title="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                    <p class="ple-material-tipo">
                                        <?= htmlspecialchars($etiquetaTipo, ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($material['comentario'])): ?>
                                            &bull; <span title="<?= htmlspecialchars((string) $material['comentario'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $material['comentario'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </p>
                                </div>

                                <!-- Menú Contextual (Kebab Menu) del Material -->
                                <div class="ple-kebab-container" style="margin-left: auto;">
                                    <button type="button" class="ple-kebab-btn"
                                        aria-label="Opciones del material">&#8942;</button>
                                    <div class="ple-kebab-dropdown" role="menu">
                                        <button type="button" class="ple-kebab-item btn-editar-material"
                                            data-material-id="<?= (int) $material['id_material'] ?>"
                                            data-nombre="<?= htmlspecialchars((string) $material['nombre_archivo'], ENT_QUOTES, 'UTF-8') ?>"
                                            data-comentario="<?= htmlspecialchars((string) ($material['comentario'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7">
                                                </path>
                                                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z">
                                                </path>
                                            </svg>
                                            Editar
                                        </button>

                                        <button type="button" class="ple-kebab-item danger btn-eliminar-elemento"
                                            data-material-id="<?= (int) $material['id_material'] ?>"
                                            data-id="<?= (int) $material['id_material'] ?>"
                                            data-tipo="material">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                                stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                                stroke-linejoin="round">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                                <path d="M10 11v6"></path>
                                                <path d="M14 11v6"></path>
                                            </svg>
                                            Eliminar
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Botón Subir Material -->
                            <div class="ple-material-acciones">
                                <button type="button" class="ple-btn-subir-sm btn-subir-material"
                                    data-id-actividad="<?= $idActividadActual ?>">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                        stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <line x1="12" y1="5" x2="12" y2="19"></line>
                                        <line x1="5" y1="12" x2="19" y2="12"></line>
                                    </svg>
                                    Subir material
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </article>
                <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- =========================================================================
                 SECCIÓN 2: Pestaña "Por Calificar" (TAREA 2: Acordeones <details>/<summary>)
                 ========================================================================= -->
            <section id="seccionPorCalificar" class="ple-tab-panel">
                <?php if (empty($actividadesPorCalificar)): ?>
                <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
                        stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">¡Todo al día! No hay entregas
                        pendientes</h3>
                    <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
                        Todas las entregas enviadas por los alumnos en este curso ya han sido revisadas y calificadas.
                    </p>
                </div>
                <?php else: ?>
                <?php foreach ($actividadesPorCalificar as $grupoAct): ?>
                <?php
                        $conteoPendientes = count($grupoAct['entregas']);
                        ?>
                <details class="ple-acordeon-calificar" open>
                    <summary class="ple-acordeon-summary">
                        <div class="ple-acordeon-titulo-wrap">
                            <svg class="ple-acordeon-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                            <div>
                                <h3 class="ple-acordeon-titulo">
                                    <?= htmlspecialchars($grupoAct['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>
                                </h3>
                                <span class="ple-acordeon-sub">
                                    <?= htmlspecialchars($grupoAct['tema_titulo'], ENT_QUOTES, 'UTF-8') ?> &bull;
                                    Ponderación: <?= number_format($grupoAct['ponderacion'], 0) ?>%
                                </span>
                            </div>
                        </div>

                        <span class="ple-badge-pendientes">
                            <?= $conteoPendientes ?>
                            <?= $conteoPendientes === 1 ? 'entrega pendiente' : 'entregas pendientes' ?>
                        </span>
                    </summary>

                    <div class="ple-entregas-tabla">
                        <div class="ple-entrega-header">
                            <span>Alumno</span>
                            <span>Fecha de entrega</span>
                            <span>Estado de envío</span>
                            <span>Acción</span>
                        </div>

                        <?php foreach ($grupoAct['entregas'] as $itemEntrega): ?>
                        <?php
                                    $idEntregaItem  = (int) ($itemEntrega['entrega_id'] ?? 0);
                                    $nombreAlumno   = (string) ($itemEntrega['nombre_alumno'] ?? 'Alumno');
                                    $matriculaItem  = (string) ($itemEntrega['matricula'] ?? '');
                                    $fechaEnvio     = (string) ($itemEntrega['fecha_entrega'] ?? '');
                                    $rutaDbPend     = trim((string) ($itemEntrega['archivos_ruta'] ?? ''));
                                    $archivoRuta    = '';
                                    if ($rutaDbPend !== '' && $rutaDbPend !== 'null') {
                                        $rutaNormalizada = preg_replace('#^(\.\./)+#', '', ltrim($rutaDbPend, '/'));
                                        if ($rutaNormalizada !== '') {
                                            $archivoRuta = '../../' . $rutaNormalizada;
                                        }
                                    }
                                    $esTardio       = ((int) ($itemEntrega['tardio'] ?? 0)) === 1;
                                    ?>
                        <div class="ple-entrega-fila">
                            <div class="ple-entrega-alumno">
                                <span class="ple-entrega-alumno-nombre">
                                    <?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="ple-entrega-alumno-matricula">
                                    Matrícula: <?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <div class="ple-entrega-fecha">
                                <?= htmlspecialchars($fechaEnvio, ENT_QUOTES, 'UTF-8') ?>
                            </div>

                            <div>
                                <?php if ($esTardio): ?>
                                <span class="ple-badge-entrega con-retraso">Con retraso</span>
                                <?php else: ?>
                                <span class="ple-badge-entrega en-tiempo">En tiempo</span>
                                <?php endif; ?>
                            </div>

                            <div>
                                <button type="button" class="ple-btn-aula ple-btn-submit btn-revisar-entrega"
                                    data-entrega-id="<?= $idEntregaItem ?>"
                                    data-alumno="<?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>"
                                    data-matricula="<?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>"
                                    data-actividad="<?= htmlspecialchars($grupoAct['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-archivo-ruta="<?= htmlspecialchars($archivoRuta, ENT_QUOTES, 'UTF-8') ?>"
                                    data-tardio="<?= $esTardio ? '1' : '0' ?>">
                                    Revisar
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </details>
                <?php endforeach; ?>
                <?php endif; ?>
            </section>

            <!-- =========================================================================
                 SECCIÓN 3: Pestaña "Calificados" (RF7-3: Acordeones por Unidad y Tarea)
                 ========================================================================= -->
            <section id="seccionCalificados" class="ple-tab-panel">
                <?php if (empty($unidadesCalificadas)): ?>
                <div class="ple-empty-state" style="margin-top: 4rem; font-style: normal;">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"
                        stroke-linecap="round" stroke-linejoin="round" style="margin-bottom: 1rem;">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <h3 style="margin: 0 0 0.5rem 0; color: #334155; font-size: 1.15rem;">Aún no hay actividades calificadas</h3>
                    <p style="margin: 0; color: #64748b; font-size: 0.95rem;">
                        Las entregas revisadas en "Por Calificar" aparecerán aquí agrupadas por unidad para su consulta o edición de nota.
                    </p>
                </div>
                <?php else: ?>
                <?php foreach ($unidadesCalificadas as $unidadCalificada): ?>
                <div class="ple-unidad-calificados-bloque">
                    <div class="ple-unidad-calificados-header">
                        <span class="ple-badge-unidad">Unidad <?= (int) $unidadCalificada['tema_orden'] ?></span>
                        <h3><?= htmlspecialchars((string) $unidadCalificada['tema_titulo'], ENT_QUOTES, 'UTF-8') ?></h3>
                    </div>

                    <?php foreach ($unidadCalificada['tareas'] as $tareaCalificada): ?>
                    <?php $totalCalificadas = count($tareaCalificada['entregas']); ?>
                    <details class="ple-acordeon-calificar" open>
                        <summary class="ple-acordeon-summary">
                            <div class="ple-acordeon-titulo-wrap">
                                <svg class="ple-acordeon-chevron" width="18" height="18" viewBox="0 0 24 24" fill="none"
                                    stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                                <div>
                                    <h3 class="ple-acordeon-titulo">
                                        <?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <span class="ple-acordeon-sub">
                                        Ponderación: <?= number_format($tareaCalificada['ponderacion'], 0) ?>% &bull;
                                        <?= $totalCalificadas ?> <?= $totalCalificadas === 1 ? 'alumno calificado' : 'alumnos calificados' ?>
                                    </span>
                                </div>
                            </div>

                            <span class="ple-badge-calificados">
                                <?= $totalCalificadas ?> evaluada<?= $totalCalificadas === 1 ? '' : 's' ?>
                            </span>
                        </summary>

                        <div class="ple-entregas-tabla">
                            <div class="ple-entrega-header">
                                <span>Nombre del Alumno</span>
                                <span>Fecha de Entrega</span>
                                <span>Calificación (Base 100)</span>
                                <span>Acción</span>
                            </div>

                            <?php foreach ($tareaCalificada['entregas'] as $entregaCal): ?>
                            <?php
                            $idCalificacion = (int) ($entregaCal['calificacion_id'] ?? 0);
                            $idEntregaItem  = (int) ($entregaCal['entrega_id'] ?? 0);
                            $nombreAlumno   = (string) ($entregaCal['nombre_alumno'] ?? 'Alumno');
                            $matriculaItem  = (string) ($entregaCal['matricula'] ?? '');
                            $fechaEnvio     = (string) ($entregaCal['fecha_entrega'] ?? '');
                            $notaAsignada   = (float) ($entregaCal['nota'] ?? 0);
                            $comentarioDoc  = (string) ($entregaCal['comentario'] ?? '');
                            $rutaDbCal      = trim((string) ($entregaCal['archivos_ruta'] ?? ''));
                            $archivoRuta    = '';
                            if ($rutaDbCal !== '' && $rutaDbCal !== 'null') {
                                $rutaNormalizada = preg_replace('#^(\.\./)+#', '', ltrim($rutaDbCal, '/'));
                                if ($rutaNormalizada !== '') {
                                    $archivoRuta = '../../' . $rutaNormalizada;
                                }
                            }
                            $esTardio       = ((int) ($entregaCal['tardio'] ?? 0)) === 1;
                            ?>
                            <div class="ple-entrega-fila">
                                <div class="ple-entrega-alumno">
                                    <span class="ple-entrega-alumno-nombre">
                                        <?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="ple-entrega-alumno-matricula">
                                        Matrícula: <?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>

                                <div class="ple-entrega-fecha">
                                    <?= htmlspecialchars($fechaEnvio, ENT_QUOTES, 'UTF-8') ?>
                                    <?php if ($esTardio): ?>
                                        <span class="ple-tag-retraso">(Con retraso)</span>
                                    <?php endif; ?>
                                </div>

                                <div class="ple-entrega-nota-col">
                                    <span class="ple-nota-badge <?= $notaAsignada >= 70 ? 'aprobado' : 'reprobado' ?>">
                                        <?= number_format($notaAsignada, 0) ?> / 100
                                    </span>
                                    <?php if ($comentarioDoc !== ''): ?>
                                        <small class="ple-comentario-snippet" title="<?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>
                                        </small>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <button type="button" class="ple-btn-secundario btn-editar-nota"
                                        data-calificacion-id="<?= $idCalificacion ?>"
                                        data-entrega-id="<?= $idEntregaItem ?>"
                                        data-nota="<?= number_format($notaAsignada, 0) ?>"
                                        data-comentario="<?= htmlspecialchars($comentarioDoc, ENT_QUOTES, 'UTF-8') ?>"
                                        data-alumno="<?= htmlspecialchars($nombreAlumno, ENT_QUOTES, 'UTF-8') ?>"
                                        data-matricula="<?= htmlspecialchars($matriculaItem, ENT_QUOTES, 'UTF-8') ?>"
                                        data-actividad="<?= htmlspecialchars((string) $tareaCalificada['actividad_titulo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-archivo-ruta="<?= htmlspecialchars($archivoRuta, ENT_QUOTES, 'UTF-8') ?>"
                                        data-tardio="<?= $esTardio ? '1' : '0' ?>">
                                        Editar Nota
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </details>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <!-- Modal 1: Crear Nuevo Tema (Sin inputs ocultos de curso_id o usuario_id) -->
    <div class="ple-modal-overlay" id="modalTema">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Crear nuevo tema</h3>
            <form action="../../ple_backend/controladores/TemaControlador.php" method="POST">
                <div class="ple-form-group">
                    <label for="orden">Orden de la unidad <span class="ple-required">*</span></label>
                    <input type="number" id="orden" name="orden" min="1" step="1" value="<?= count($temasAula) + 1 ?>"
                        required class="ple-input ple-input-number">
                </div>

                <div class="ple-form-group">
                    <label for="titulo">Título del tema <span class="ple-required">*</span></label>
                    <input type="text" id="titulo" name="titulo" maxlength="150" required class="ple-input"
                        placeholder="Ej. Unidad 1: Simple Present &amp; Routines">
                </div>

                <div class="ple-form-group">
                    <label for="descripcion">Descripción del tema</label>
                    <textarea id="descripcion" name="descripcion" rows="3" class="ple-input ple-textarea"
                        placeholder="Describe brevemente los objetivos o el alcance de esta unidad..."></textarea>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModal" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tema</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 2: Crear Nueva Tarea (Sin inputs ocultos de curso_id o usuario_id) -->
    <div class="ple-modal-overlay" id="modalTarea">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Crear nueva tarea</h3>
            <form id="formCrearTarea" action="../../ple_backend/controladores/ActividadControlador.php" method="POST">
                <div class="ple-form-group">
                    <label for="titulo_tarea">Título de la tarea <span class="ple-required">*</span></label>
                    <input type="text" id="titulo_tarea" name="titulo" maxlength="150" required class="ple-input"
                        placeholder="Ej. Actividad 1: Redacción de Rutina Diaria">
                </div>

                <div class="ple-form-group">
                    <label for="descripcion_tarea">Instrucciones / Descripción</label>
                    <textarea id="descripcion_tarea" name="descripcion" rows="3" class="ple-input ple-textarea"
                        placeholder="Detalla las instrucciones para los alumnos..."></textarea>
                </div>

                <div class="ple-form-row-2col">
                    <div class="ple-form-group">
                        <label for="fecha_limite">Fecha límite <span class="ple-required">*</span></label>
                        <input type="datetime-local" id="fecha_limite" name="fecha_limite" required class="ple-input">
                    </div>

                    <div class="ple-form-group">
                        <label for="ponderacion">Ponderación (%) <span class="ple-required">*</span></label>
                        <input type="number" id="ponderacion" name="ponderacion" min="0" max="100" step="1" value="15"
                            required class="ple-input">
                    </div>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalTarea" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Tarea</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 3: Subir Material Didáctico (Sin inputs ocultos de curso_id o usuario_id) -->
    <div class="ple-modal-overlay" id="modalMaterial">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Subir Material Didáctico</h3>
            <form id="formSubirMaterial" action="../../ple_backend/controladores/MaterialControlador.php" method="POST"
                enctype="multipart/form-data">
                <div class="ple-form-group">
                    <label for="nombre_material">Nombre del material <span class="ple-required">*</span></label>
                    <input type="text" id="nombre_material" name="nombre_material" maxlength="150" required
                        class="ple-input" placeholder="Ej. Presentación Verbo To Be (PDF)">
                </div>

                <div class="ple-form-group">
                    <label for="archivo_material">Archivo del recurso (PDF, PPTX, DOCX) <span
                            class="ple-required">*</span></label>
                    <label for="archivo_material" class="ple-file-dropzone">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                        <span>Seleccionar archivo de apoyo</span>
                        <input type="file" id="archivo_material" name="archivo_material"
                            accept=".pdf,.pptx,.ppt,.docx,.doc,.xlsx,.xls,.zip" required class="ple-file-input">
                    </label>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalMaterial" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Subir Material</button>
                </div>
            </form>
        </div>
    </div>

    <!-- =========================================================================
       TAREA 3: Nuevos Modales (Edición, Confirmación de Eliminación y Clonar)
       REGLA ESTRICTA: Cero <input type="hidden"> para IDs
       ========================================================================= -->

    <!-- Modal 4: Edición de Tema -->
    <div class="ple-modal-overlay" id="modalEditarTema">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Editar tema</h3>
            <form id="formEditarTema" action="../../ple_backend/controladores/TemaControlador.php" method="POST">
                <div class="ple-form-group">
                    <label for="edit_orden_tema">Orden de la unidad <span class="ple-required">*</span></label>
                    <input type="number" id="edit_orden_tema" name="orden" min="1" step="1" value="1" required
                        class="ple-input ple-input-number">
                </div>

                <div class="ple-form-group">
                    <label for="edit_titulo_tema">Título del tema <span class="ple-required">*</span></label>
                    <input type="text" id="edit_titulo_tema" name="titulo" maxlength="150" required class="ple-input"
                        placeholder="Ej. Unidad 1: Simple Present &amp; Routines">
                </div>

                <div class="ple-form-group">
                    <label for="edit_descripcion_tema">Descripción del tema</label>
                    <textarea id="edit_descripcion_tema" name="descripcion" rows="3" class="ple-input ple-textarea"
                        placeholder="Describe brevemente los objetivos o el alcance de esta unidad..."></textarea>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalEditarTema" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 5: Edición de Tarea -->
    <div class="ple-modal-overlay" id="modalEditarTarea">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Editar tarea</h3>
            <form id="formEditarTarea" action="../../ple_backend/controladores/ActividadControlador.php" method="POST">
                <div class="ple-form-group">
                    <label for="edit_titulo_tarea">Título de la tarea <span class="ple-required">*</span></label>
                    <input type="text" id="edit_titulo_tarea" name="titulo" maxlength="150" required class="ple-input"
                        placeholder="Ej. Actividad 1: Redacción de Rutina Diaria">
                </div>

                <div class="ple-form-group">
                    <label for="edit_descripcion_tarea">Instrucciones / Descripción</label>
                    <textarea id="edit_descripcion_tarea" name="descripcion" rows="3" class="ple-input ple-textarea"
                        placeholder="Detalla las instrucciones para los alumnos..."></textarea>
                </div>

                <div class="ple-form-row-2col">
                    <div class="ple-form-group">
                        <label for="edit_fecha_limite">Fecha límite <span class="ple-required">*</span></label>
                        <input type="datetime-local" id="edit_fecha_limite" name="fecha_limite" required
                            class="ple-input">
                    </div>

                    <div class="ple-form-group">
                        <label for="edit_ponderacion">Ponderación (%) <span class="ple-required">*</span></label>
                        <input type="number" id="edit_ponderacion" name="ponderacion" min="0" max="100" step="1"
                            value="15" required class="ple-input">
                    </div>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalEditarTarea" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 6: Confirmación de Eliminación Lógica (RF4-4) -->
    <div class="ple-modal-overlay" id="modalConfirmarEliminar">
        <div class="ple-modal">
            <div class="ple-modal-warning-box">
                <div class="ple-modal-warning-icon" aria-hidden="true">
                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path
                            d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z">
                        </path>
                        <line x1="12" y1="9" x2="12" y2="13"></line>
                        <line x1="12" y1="17" x2="12.01" y2="17"></line>
                    </svg>
                </div>
                <h3 class="ple-modal-title" style="margin-bottom: 0.5rem;">Confirmar desactivación</h3>
                <p style="margin: 0; color: #475569; font-size: 0.95rem; line-height: 1.5;">
                    ¿Estás seguro de que deseas desactivar este elemento?
                </p>
            </div>

            <form id="formConfirmarEliminar" action="#" method="POST">
                <div class="ple-modal-actions" style="justify-content: center;">
                    <button type="button" id="btnCancelarEliminar" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-danger">Confirmar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Editar Material Didáctico (RF5: Solo metadatos nombre_archivo y comentario) -->
    <div class="ple-modal-overlay" id="modalEditarMaterial">
        <div class="ple-modal">
            <h3 class="ple-modal-title">Editar material didáctico</h3>
            <form id="formEditarMaterial" action="../../ple_backend/controladores/MaterialControlador.php" method="POST">
                <div class="ple-form-group">
                    <label for="edit_nombre_material">Nombre o título del material <span class="ple-required">*</span></label>
                    <input type="text" id="edit_nombre_material" name="nombre_material" maxlength="150" required
                        class="ple-input" placeholder="Ej. Guía de estudio Gramática Unidad 1">
                </div>

                <div class="ple-form-group">
                    <label for="edit_comentario_material">Comentario u observaciones (opcional)</label>
                    <textarea id="edit_comentario_material" name="comentario" rows="3" class="ple-input ple-textarea"
                        placeholder="Instrucciones breves o notas sobre este recurso..."></textarea>
                </div>

                <div class="ple-modal-actions">
                    <button type="button" id="btnCerrarModalEditarMaterial" class="ple-btn-secondary">Cancelar</button>
                    <button type="submit" class="ple-btn-aula ple-btn-submit">Guardar Cambios</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal 7: Clonar Temario conectado a BD y TemaControlador (RF4-8) -->
    <div class="ple-modal-overlay" id="modalClonarTemario">
        <div class="ple-modal">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h3 class="ple-modal-title" style="margin: 0;">Clonar Temario</h3>
            </div>

            <?php if (!empty($temariosClonables)): ?>
            <!-- ESTADO A: Con Datos Reales de BD (Lista de temas previos con checkboxes) -->
            <div id="clonarEstadoDatos">
                <p style="margin: 0 0 0.75rem 0; color: #475569; font-size: 0.9rem;">
                    Selecciona las unidades de otros grupos del nivel
                    <strong><?= htmlspecialchars($nivelCursoActual, ENT_QUOTES, 'UTF-8') ?></strong> que deseas importar
                    a este curso:
                </p>

                <form id="formClonarTemario" action="../../ple_backend/controladores/TemaControlador.php?accion=clonar"
                    method="POST">
                    <div class="ple-clonar-lista">
                        <?php foreach ($temariosClonables as $temaClon): ?>
                        <?php
                $idTemaClon     = (int) ($temaClon['tema_id'] ?? 0);
                $tituloClon     = (string) ($temaClon['titulo'] ?? 'Sin título');
                $grupoOrigen    = (string) ($temaClon['nombre_grupo'] ?? 'Grupo previo');
                $periodoOrigen  = (string) ($temaClon['nombre_periodo'] ?? 'Periodo previo');
                $totalActOrigen = (int) ($temaClon['total_actividades'] ?? 0);
                ?>
                        <label class="ple-clonar-item">
                            <input type="checkbox" name="temas_clonar[]" value="<?= $idTemaClon ?>" checked>
                            <div class="ple-clonar-item-texto">
                                <span
                                    class="ple-clonar-item-titulo"><?= htmlspecialchars($tituloClon, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="ple-clonar-item-sub">
                                    Grupo <?= htmlspecialchars($grupoOrigen, ENT_QUOTES, 'UTF-8') ?>
                                    (<?= htmlspecialchars($periodoOrigen, ENT_QUOTES, 'UTF-8') ?>) &bull;
                                    <?= $totalActOrigen ?>
                                    <?= $totalActOrigen === 1 ? 'actividad registrada' : 'actividades registradas' ?>
                                </span>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="ple-modal-actions">
                        <button type="button" class="ple-btn-secondary btn-cerrar-clonar">Cancelar</button>
                        <button type="submit" class="ple-btn-aula ple-btn-submit">Clonar Selección</button>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <!-- ESTADO B: Vacío (Sin temarios previos en este nivel) -->
            <div id="clonarEstadoVacio">
                <div class="ple-modal-warning-box">
                    <div class="ple-modal-warning-icon amber" aria-hidden="true">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="12"></line>
                            <line x1="12" y1="16" x2="12.01" y2="16"></line>
                        </svg>
                    </div>
                    <p style="margin: 0; color: #334155; font-size: 0.95rem; font-weight: 500;">
                        No tienes temarios previos en este nivel para clonar
                    </p>
                </div>

                <div class="ple-modal-actions" style="justify-content: center;">
                    <button type="button" class="ple-btn-secondary btn-cerrar-clonar">Cerrar</button>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- =========================================================================
         Modal 8: Revisión y Calificación de Entrega (TAREA 3 - Cero inputs ocultos)
         ========================================================================= -->
    <div class="ple-modal-overlay" id="modalCalificar">
        <div class="ple-modal ple-modal-calificar">
            <h3 class="ple-modal-title" id="calificarTituloActividad">Revisar Entrega</h3>
            <div class="ple-calificar-meta">
                <span>Alumno: <strong id="calificarNombreAlumno">&mdash;</strong></span>
                <span id="calificarBadgeEstado" class="ple-badge-entrega en-tiempo">En tiempo</span>
            </div>

            <div class="ple-calificar-layout">
                <!-- Columna Izquierda: Previsualizador iframe o Botón de descarga si es ZIP -->
                <div class="ple-calificar-visor">
                    <iframe id="iframePreviewEntrega" class="ple-preview-iframe"
                        title="Previsualización de archivo entregado" src="about:blank" style="display: none;"></iframe>

                    <div id="boxDescargaEntrega" class="ple-preview-descarga-box" style="display: none;">
                        <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="7 10 12 15 17 10"></polyline>
                            <line x1="12" y1="15" x2="12" y2="3"></line>
                        </svg>
                        <p id="msgDescargaEntrega" style="margin: 0; color: #334155; font-size: 0.92rem; font-weight: 600;">
                            Archivo comprimido (ZIP) o formato de descarga directa
                        </p>
                        <a id="btnDescargarArchivoEntrega" href="#" download class="ple-btn-aula">
                            Descargar archivo del alumno
                        </a>
                    </div>
                </div>

                <!-- Columna Derecha: Mini-formulario de Calificación (Sin inputs ocultos de IDs) -->
                <form id="formCalificarEntrega" action="#" method="POST">
                    <div class="ple-form-group">
                        <label for="nota_calificacion">Calificación (Base 100) <span
                                class="ple-required">*</span></label>
                        <input type="number" id="nota_calificacion" name="nota" min="0" max="100" step="1" required
                            class="ple-input" placeholder="Ej. 95">
                    </div>

                    <div class="ple-form-group">
                        <label for="comentario_calificacion">Retroalimentación / Comentarios</label>
                        <textarea id="comentario_calificacion" name="comentario" rows="5" class="ple-input ple-textarea"
                            placeholder="Escribe observaciones o sugerencias de mejora para el alumno..."></textarea>
                    </div>

                    <div class="ple-modal-actions">
                        <button type="button" id="btnCerrarModalCalificar" class="ple-btn-secondary">Cancelar</button>
                        <button type="submit" class="ple-btn-aula ple-btn-submit">Asentar Calificación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    const menuBtn = document.querySelector('.ple-menu-btn');
    const sidebar = document.querySelector('.ple-sidebar');
    const overlay = document.getElementById('pleOverlay');
    const body = document.body;

    function toggleMenu() {
        if (window.innerWidth <= 992) {
            sidebar.classList.toggle('open');
            overlay.classList.toggle('open');
        } else {
            body.classList.toggle('sidebar-collapsed');
        }
    }

    menuBtn.addEventListener('click', toggleMenu);
    overlay.addEventListener('click', () => {
        sidebar.classList.remove('open');
        overlay.classList.remove('open');
    });

    // Helper genérico para cerrar un modal al hacer clic en su fondo oscuro
    function configurarCierreOverlay(modalElemento) {
        if (!modalElemento) return;
        modalElemento.addEventListener('click', (e) => {
            if (e.target === modalElemento) modalElemento.classList.remove('active');
        });
    }

    // =========================================================================
    // TAREA 1: Menú Contextual (Kebab Menu &#8942;) con Event Delegation
    // =========================================================================
    document.addEventListener('click', (e) => {
        const botonKebab = e.target.closest('.ple-kebab-btn');

        if (botonKebab) {
            e.stopPropagation();
            const contenedor = botonKebab.closest('.ple-kebab-container');
            const dropdownActual = contenedor ? contenedor.querySelector('.ple-kebab-dropdown') : null;
            const estabaAbierto = dropdownActual && dropdownActual.classList.contains('open');

            // Cerrar todos los menús desplegables abiertos antes de alternar el actual
            document.querySelectorAll('.ple-kebab-dropdown.open').forEach((menu) => {
                menu.classList.remove('open');
            });
            document.querySelectorAll('.ple-kebab-btn.active').forEach((btn) => {
                btn.classList.remove('active');
            });

            if (dropdownActual && !estabaAbierto) {
                dropdownActual.classList.add('open');
                botonKebab.classList.add('active');
            }
            return;
        }

        // Si el usuario hace clic en cualquier otro lugar (o en una opción del menú), cerrar todos los Kebab Menus
        document.querySelectorAll('.ple-kebab-dropdown.open').forEach((menu) => {
            menu.classList.remove('open');
        });
        document.querySelectorAll('.ple-kebab-btn.active').forEach((btn) => {
            btn.classList.remove('active');
        });
    });

    // Modal 1: Crear Tema
    const btnCrearTema = document.getElementById('btnCrearTema');
    const modalTema = document.getElementById('modalTema');
    const btnCerrarModal = document.getElementById('btnCerrarModal');

    if (btnCrearTema && modalTema && btnCerrarModal) {
        btnCrearTema.addEventListener('click', () => modalTema.classList.add('active'));
        btnCerrarModal.addEventListener('click', () => modalTema.classList.remove('active'));
        configurarCierreOverlay(modalTema);
    }

    // Modal 2: Crear Tarea
    const botonesCrearTarea = document.querySelectorAll('.btn-crear-tarea');
    const modalTarea = document.getElementById('modalTarea');
    const formCrearTarea = document.getElementById('formCrearTarea');
    const btnCerrarModalTarea = document.getElementById('btnCerrarModalTarea');

    if (modalTarea && formCrearTarea && btnCerrarModalTarea) {
        botonesCrearTarea.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idTema = btn.getAttribute('data-id-tema') || '';
                formCrearTarea.action =
                    '../../ple_backend/controladores/ActividadControlador.php?id_tema=' +
                    encodeURIComponent(idTema);
                modalTarea.classList.add('active');
            });
        });

        btnCerrarModalTarea.addEventListener('click', () => modalTarea.classList.remove('active'));
        configurarCierreOverlay(modalTarea);
    }

    // Modal 3: Subir Material Didáctico
    const botonesSubirMaterial = document.querySelectorAll('.btn-subir-material');
    const modalMaterial = document.getElementById('modalMaterial');
    const formSubirMaterial = document.getElementById('formSubirMaterial');
    const btnCerrarModalMaterial = document.getElementById('btnCerrarModalMaterial');

    if (modalMaterial && formSubirMaterial && btnCerrarModalMaterial) {
        botonesSubirMaterial.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idActividad = btn.getAttribute('data-id-actividad') || '';
                formSubirMaterial.action =
                    '../../ple_backend/controladores/MaterialControlador.php?id_actividad=' +
                    encodeURIComponent(idActividad);
                modalMaterial.classList.add('active');
            });
        });

        btnCerrarModalMaterial.addEventListener('click', () => modalMaterial.classList.remove('active'));
        configurarCierreOverlay(modalMaterial);
    }

    // Modal 4: Editar Tema (precarga datos y apunta action a TemaControlador.php?accion=editar&id_tema=...)
    const botonesEditarTema = document.querySelectorAll('.btn-editar-tema');
    const modalEditarTema = document.getElementById('modalEditarTema');
    const formEditarTema = document.getElementById('formEditarTema');
    const btnCerrarModalEditarTema = document.getElementById('btnCerrarModalEditarTema');
    const inputEditTituloTema = document.getElementById('edit_titulo_tema');
    const inputEditDescTema = document.getElementById('edit_descripcion_tema');
    const inputEditOrdenTema = document.getElementById('edit_orden_tema');

    if (modalEditarTema && formEditarTema && btnCerrarModalEditarTema) {
        botonesEditarTema.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idTema = btn.getAttribute('data-id') || '';
                formEditarTema.action =
                    '../../ple_backend/controladores/TemaControlador.php?accion=editar&id_tema=' +
                    encodeURIComponent(idTema);
                if (inputEditTituloTema) inputEditTituloTema.value = btn.getAttribute('data-titulo') ||
                    '';
                if (inputEditDescTema) inputEditDescTema.value = btn.getAttribute('data-descripcion') ||
                    '';
                if (inputEditOrdenTema) inputEditOrdenTema.value = btn.getAttribute('data-orden') ||
                    '1';
                modalEditarTema.classList.add('active');
            });
        });

        btnCerrarModalEditarTema.addEventListener('click', () => modalEditarTema.classList.remove('active'));
        configurarCierreOverlay(modalEditarTema);
    }

    // Modal 5: Editar Tarea (precarga datos y apunta action a ActividadControlador.php?accion=editar&id_actividad=...)
    const botonesEditarTarea = document.querySelectorAll('.btn-editar-tarea');
    const modalEditarTarea = document.getElementById('modalEditarTarea');
    const formEditarTarea = document.getElementById('formEditarTarea');
    const btnCerrarModalEditarTarea = document.getElementById('btnCerrarModalEditarTarea');
    const inputEditTituloTarea = document.getElementById('edit_titulo_tarea');
    const inputEditDescTarea = document.getElementById('edit_descripcion_tarea');
    const inputEditFechaLimite = document.getElementById('edit_fecha_limite');
    const inputEditPonderacion = document.getElementById('edit_ponderacion');

    if (modalEditarTarea && formEditarTarea && btnCerrarModalEditarTarea) {
        botonesEditarTarea.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idActividad = btn.getAttribute('data-id') || '';
                formEditarTarea.action =
                    '../../ple_backend/controladores/ActividadControlador.php?accion=editar&id_actividad=' +
                    encodeURIComponent(idActividad);
                if (inputEditTituloTarea) inputEditTituloTarea.value = btn.getAttribute(
                    'data-titulo') || '';
                if (inputEditDescTarea) inputEditDescTarea.value = btn.getAttribute(
                    'data-descripcion') || '';
                if (inputEditFechaLimite) inputEditFechaLimite.value = btn.getAttribute(
                    'data-fecha-limite') || '';
                if (inputEditPonderacion) inputEditPonderacion.value = btn.getAttribute(
                    'data-ponderacion') || '15';
                modalEditarTarea.classList.add('active');
            });
        });

        btnCerrarModalEditarTarea.addEventListener('click', () => modalEditarTarea.classList.remove('active'));
        configurarCierreOverlay(modalEditarTarea);
    }

    // Modal 6: Confirmación de Eliminación Lógica (Tema o Tarea sin inputs ocultos)
    const botonesEliminarElemento = document.querySelectorAll('.btn-eliminar-elemento');
    const modalConfirmarEliminar = document.getElementById('modalConfirmarEliminar');
    const formConfirmarEliminar = document.getElementById('formConfirmarEliminar');
    const btnCancelarEliminar = document.getElementById('btnCancelarEliminar');

    if (modalConfirmarEliminar && formConfirmarEliminar && btnCancelarEliminar) {
        botonesEliminarElemento.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idElemento = btn.getAttribute('data-id') || '';
                const tipo = btn.getAttribute('data-tipo') || '';

                if (tipo === 'tema') {
                    formConfirmarEliminar.action =
                        '../../ple_backend/controladores/TemaControlador.php?accion=eliminar&id_tema=' +
                        encodeURIComponent(idElemento);
                } else if (tipo === 'actividad') {
                    formConfirmarEliminar.action =
                        '../../ple_backend/controladores/ActividadControlador.php?accion=eliminar&id_actividad=' +
                        encodeURIComponent(idElemento);
                } else if (tipo === 'material') {
                    const idMaterial = btn.getAttribute('data-material-id') || idElemento;
                    formConfirmarEliminar.action =
                        '../../ple_backend/controladores/MaterialControlador.php?accion=eliminar&id_material=' +
                        encodeURIComponent(idMaterial);
                }

                modalConfirmarEliminar.classList.add('active');
            });
        });

        btnCancelarEliminar.addEventListener('click', () => modalConfirmarEliminar.classList.remove('active'));
        configurarCierreOverlay(modalConfirmarEliminar);
    }

    // Modal: Editar Material Didáctico
    const botonesEditarMaterial = document.querySelectorAll('.btn-editar-material');
    const modalEditarMaterial = document.getElementById('modalEditarMaterial');
    const formEditarMaterial = document.getElementById('formEditarMaterial');
    const btnCerrarModalEditarMaterial = document.getElementById('btnCerrarModalEditarMaterial');
    const inputEditNombreMaterial = document.getElementById('edit_nombre_material');
    const inputEditComentarioMaterial = document.getElementById('edit_comentario_material');

    if (modalEditarMaterial && formEditarMaterial && btnCerrarModalEditarMaterial) {
        botonesEditarMaterial.forEach((btn) => {
            btn.addEventListener('click', () => {
                const idMaterial = btn.getAttribute('data-material-id') || '';
                formEditarMaterial.action =
                    '../../ple_backend/controladores/MaterialControlador.php?accion=editar&id_material=' +
                    encodeURIComponent(idMaterial);
                if (inputEditNombreMaterial) {
                    inputEditNombreMaterial.value = btn.getAttribute('data-nombre') || '';
                }
                if (inputEditComentarioMaterial) {
                    inputEditComentarioMaterial.value = btn.getAttribute('data-comentario') || '';
                }
                modalEditarMaterial.classList.add('active');
            });
        });

        btnCerrarModalEditarMaterial.addEventListener('click', () => modalEditarMaterial.classList.remove('active'));
        configurarCierreOverlay(modalEditarMaterial);
    }

    // Modal 7: Clonar Temario
    const btnClonarTemario = document.getElementById('btnClonarTemario');
    const modalClonarTemario = document.getElementById('modalClonarTemario');
    const botonesCerrarClonar = document.querySelectorAll('.btn-cerrar-clonar');

    if (btnClonarTemario && modalClonarTemario) {
        btnClonarTemario.addEventListener('click', () => modalClonarTemario.classList.add('active'));
        botonesCerrarClonar.forEach((btn) => {
            btn.addEventListener('click', () => modalClonarTemario.classList.remove('active'));
        });
        configurarCierreOverlay(modalClonarTemario);
    }

    // =========================================================================
    // TAREA 1: Navegación de Pestañas ("Trabajo de clase" vs "Por Calificar")
    // =========================================================================
    const botonesTab = document.querySelectorAll('.ple-tab-btn');
    const panelesTab = document.querySelectorAll('.ple-tab-panel');
    const accionesTrabajoClase = document.getElementById('accionesTrabajoClase');

    botonesTab.forEach((tabBtn) => {
        tabBtn.addEventListener('click', () => {
            const targetId = tabBtn.getAttribute('data-tab-target') || '';

            botonesTab.forEach((b) => b.classList.remove('active'));
            panelesTab.forEach((p) => p.classList.remove('active'));

            tabBtn.classList.add('active');
            const panelDestino = document.getElementById(targetId);
            if (panelDestino) {
                panelDestino.classList.add('active');
            }

            if (accionesTrabajoClase) {
                accionesTrabajoClase.style.display = targetId === 'seccionTrabajoClase' ? '' : 'none';
            }
        });
    });

    // =========================================================================
    // TAREA 3: Modal de Calificación (Lectura de atributos data-* sin inputs ocultos)
    // =========================================================================
    const botonesRevisarEntrega = document.querySelectorAll('.btn-revisar-entrega');
    const modalCalificar = document.getElementById('modalCalificar');
    const formCalificarEntrega = document.getElementById('formCalificarEntrega');
    const btnCerrarModalCalificar = document.getElementById('btnCerrarModalCalificar');
    const calificarTituloActividad = document.getElementById('calificarTituloActividad');
    const calificarNombreAlumno = document.getElementById('calificarNombreAlumno');
    const calificarBadgeEstado = document.getElementById('calificarBadgeEstado');
    const iframePreviewEntrega = document.getElementById('iframePreviewEntrega');
    const boxDescargaEntrega = document.getElementById('boxDescargaEntrega');
    const msgDescargaEntrega = document.getElementById('msgDescargaEntrega');
    const btnDescargarArchivoEntrega = document.getElementById('btnDescargarArchivoEntrega');
    const inputNotaCalificacion = document.getElementById('nota_calificacion');
    const inputComentarioCalificacion = document.getElementById('comentario_calificacion');

    if (modalCalificar && formCalificarEntrega && btnCerrarModalCalificar) {
        // Blindaje del visor: previene Efecto Inception y administra previsualización vs descarga/aviso
        function configurarVisorEntrega(archivoRuta) {
            const ruta = (archivoRuta || '').trim();
            const tieneArchivo = ruta !== '' && ruta !== '../../' && ruta !== '#' && ruta !== 'about:blank';
            const esPrevisualizable = tieneArchivo && /\.(pdf|png|jpe?g|gif|webp|txt)$/i.test(ruta);

            if (esPrevisualizable) {
                if (boxDescargaEntrega) boxDescargaEntrega.style.display = 'none';
                if (iframePreviewEntrega) {
                    iframePreviewEntrega.style.display = 'block';
                    iframePreviewEntrega.src = ruta;
                }
            } else if (tieneArchivo) {
                if (iframePreviewEntrega) {
                    iframePreviewEntrega.style.display = 'none';
                    iframePreviewEntrega.src = 'about:blank';
                }
                if (boxDescargaEntrega) {
                    boxDescargaEntrega.style.display = 'flex';
                    if (msgDescargaEntrega) {
                        msgDescargaEntrega.textContent = 'Archivo comprimido (ZIP) o formato de descarga directa';
                    }
                    if (btnDescargarArchivoEntrega) {
                        btnDescargarArchivoEntrega.style.display = 'inline-flex';
                        btnDescargarArchivoEntrega.href = ruta;
                    }
                }
            } else {
                // Sin archivo adjunto o ruta vacía
                if (iframePreviewEntrega) {
                    iframePreviewEntrega.style.display = 'none';
                    iframePreviewEntrega.src = 'about:blank';
                }
                if (boxDescargaEntrega) {
                    boxDescargaEntrega.style.display = 'flex';
                    if (msgDescargaEntrega) {
                        msgDescargaEntrega.textContent = 'El alumno no adjuntó un archivo válido para previsualizar.';
                    }
                    if (btnDescargarArchivoEntrega) {
                        btnDescargarArchivoEntrega.style.display = 'none';
                        btnDescargarArchivoEntrega.href = '#';
                    }
                }
            }
        }

        function cerrarModalCalificar() {
            modalCalificar.classList.remove('active');
            if (iframePreviewEntrega) {
                iframePreviewEntrega.style.display = 'none';
                iframePreviewEntrega.src = 'about:blank';
            }
            if (boxDescargaEntrega) {
                boxDescargaEntrega.style.display = 'none';
            }
        }

        // Listener para Botón "Revisar" (Pestaña "Por Calificar")
        botonesRevisarEntrega.forEach((btn) => {
            btn.addEventListener('click', () => {
                const entregaId = btn.getAttribute('data-entrega-id') || '';
                const alumnoNombre = btn.getAttribute('data-alumno') || '';
                const actividadTitulo = btn.getAttribute('data-actividad') || 'Revisar Entrega';
                const archivoRuta = btn.getAttribute('data-archivo-ruta') || '';
                const esTardio = btn.getAttribute('data-tardio') === '1';

                formCalificarEntrega.action =
                    '../../ple_backend/controladores/CalificacionControlador.php?accion=asentar&id_entrega=' +
                    encodeURIComponent(entregaId);

                if (calificarTituloActividad) calificarTituloActividad.textContent = actividadTitulo;
                if (calificarNombreAlumno) calificarNombreAlumno.textContent = alumnoNombre;

                if (calificarBadgeEstado) {
                    calificarBadgeEstado.textContent = esTardio ? 'Con retraso' : 'En tiempo';
                    calificarBadgeEstado.className =
                        'ple-badge-entrega ' + (esTardio ? 'con-retraso' : 'en-tiempo');
                }

                configurarVisorEntrega(archivoRuta);

                if (inputNotaCalificacion) inputNotaCalificacion.value = '';
                if (inputComentarioCalificacion) inputComentarioCalificacion.value = '';

                const btnSubmitCalificar = formCalificarEntrega.querySelector('button[type="submit"]');
                if (btnSubmitCalificar) {
                    btnSubmitCalificar.textContent = 'Asentar Calificación';
                }

                modalCalificar.classList.add('active');
            });
        });

        // TAREA 2: Listener para Botón "Editar Nota" (Pestaña "Calificados")
        const botonesEditarNota = document.querySelectorAll('.btn-editar-nota');
        botonesEditarNota.forEach((btn) => {
            btn.addEventListener('click', () => {
                const calificacionId = btn.getAttribute('data-calificacion-id') || '';
                const entregaId = btn.getAttribute('data-entrega-id') || '';
                const nota = btn.getAttribute('data-nota') || '';
                const comentario = btn.getAttribute('data-comentario') || '';
                const alumnoNombre = btn.getAttribute('data-alumno') || '';
                const actividadTitulo = btn.getAttribute('data-actividad') || 'Revisar Entrega';
                const archivoRuta = btn.getAttribute('data-archivo-ruta') || '';
                const esTardio = btn.getAttribute('data-tardio') === '1';

                formCalificarEntrega.action =
                    '../../ple_backend/controladores/CalificacionControlador.php?accion=asentar&id_entrega=' +
                    encodeURIComponent(entregaId) +
                    '&id_calificacion=' +
                    encodeURIComponent(calificacionId);

                if (calificarTituloActividad) {
                    calificarTituloActividad.textContent = 'Editar Calificación — ' + actividadTitulo;
                }
                if (calificarNombreAlumno) {
                    calificarNombreAlumno.textContent = alumnoNombre;
                }

                if (calificarBadgeEstado) {
                    calificarBadgeEstado.textContent = esTardio ? 'Con retraso' : 'En tiempo';
                    calificarBadgeEstado.className =
                        'ple-badge-entrega ' + (esTardio ? 'con-retraso' : 'en-tiempo');
                }

                configurarVisorEntrega(archivoRuta);

                if (inputNotaCalificacion) inputNotaCalificacion.value = nota;
                if (inputComentarioCalificacion) inputComentarioCalificacion.value = comentario;

                const btnSubmitCalificar = formCalificarEntrega.querySelector('button[type="submit"]');
                if (btnSubmitCalificar) {
                    btnSubmitCalificar.textContent = 'Actualizar Calificación';
                }

                modalCalificar.classList.add('active');
            });
        });

        btnCerrarModalCalificar.addEventListener('click', cerrarModalCalificar);
        modalCalificar.addEventListener('click', (e) => {
            if (e.target === modalCalificar) {
                cerrarModalCalificar();
            }
        });
    }
    </script>
</body>

</html>