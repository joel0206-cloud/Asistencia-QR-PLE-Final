<?php

/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/includes/sidebar_docente.php
 *
 * Responsabilidad: Menú lateral izquierdo (Sidebar)
 * para el Portal Docente de la PLE, con submenú desplegable (Accordion nativo)
 * de grupos activos, puente de retorno a Asistencia-QR y cierre de sesión.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../ple_backend/fachadas/Curso.php';

// 1. Identificar página actual y grupo activo en caso de estar en aula.php
$paginaActualPle        = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$esInicioActivo         = ($paginaActualPle === 'index.php');
$esAulaActiva           = ($paginaActualPle === 'aula.php');
$esModuloCalificaciones = in_array($paginaActualPle, ['lista_calificaciones.php', 'calificaciones.php'], true);
$idCursoActivoSidebar   = $esAulaActiva ? (int) (filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0) : 0;

// 2. Extraer dinámicamente los grupos activos asignados al docente
$numeroDocenteSidebar = (string) ($usuarioSesion['numero_docente'] ?? ($_SESSION['numero_docente'] ?? ''));
if (isset($cursosActivos) && is_array($cursosActivos)) {
    $misCursosSidebar = $cursosActivos;
} elseif ($numeroDocenteSidebar !== '' && isset($pdo) && $pdo instanceof PDO) {
    $misCursosSidebar = Curso::obtenerCursosActivosPorDocente($pdo, $numeroDocenteSidebar);
} else {
    $misCursosSidebar = [];
}
?>
<aside class="ple-sidebar" aria-label="Navegación principal del Portal Docente PLE">
    <nav class="ple-sidebar-nav">
        <ul class="ple-nav-list">
            <!-- 0. Puente de Retorno: Volver a Asistencia QR -->
            <li class="ple-nav-item ple-nav-item-return">
                <a href="../../docentes/panel_docente.php" class="ple-nav-link"
                    title="Volver a Asistencia QR">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                    <span>Volver a Asistencia QR</span>
                </a>
            </li>

            <!-- 1. Inicio (Casa) -->
            <li class="ple-nav-item">
                <a href="index.php" class="ple-nav-link <?= $esInicioActivo ? 'active' : '' ?>" title="Inicio">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>Inicio</span>
                </a>
            </li>

            <!-- 2. Mis Grupos (Accordion nativo con <details> y <summary>) -->
            <li class="ple-nav-item">
                <details class="ple-nav-details" <?= $esAulaActiva ? 'open' : '' ?>>
                    <summary class="ple-nav-link <?= $esAulaActiva ? 'active' : '' ?>" title="Mis Grupos">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                        <span>Mis Grupos</span>
                        <svg class="ple-nav-chevron" width="16" height="16" viewBox="0 0 24 24" fill="none"
                            stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                            aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </summary>

                    <ul class="ple-nav-sublist">
                        <?php if (empty($misCursosSidebar)): ?>
                            <li class="ple-nav-subitem-empty">Sin grupos activos</li>
                        <?php else: ?>
                            <?php foreach ($misCursosSidebar as $cursoSidebar): ?>
                                <?php
                                $idCursoItem   = (int) $cursoSidebar['id_curso'];
                                $nomGrupoItem  = trim((string) ($cursoSidebar['nombre_grupo'] ?? ''));
                                $nivelPrefSide = trim((string) preg_replace('/^nivel\s+/iu', '', trim((string) $cursoSidebar->nombreNivel)));
                                if ($nivelPrefSide !== '' && mb_stripos($nomGrupoItem, $nivelPrefSide, 0, 'UTF-8') === 0) {
                                    $recortadoSide = ltrim(mb_substr($nomGrupoItem, mb_strlen($nivelPrefSide, 'UTF-8'), null, 'UTF-8'), " \t\n\r\0\x0B-–—");
                                    if ($recortadoSide !== '') {
                                        $nomGrupoItem = $recortadoSide;
                                    }
                                }
                                $txtGrupoItem  = (stripos($nomGrupoItem, 'grupo') !== false)
                                    ? $nomGrupoItem
                                    : ('Grupo ' . $nomGrupoItem);
                                $textoSubitem  = sprintf('Nivel %s - %s', (string) $cursoSidebar->nombreNivel, $txtGrupoItem);
                                $esCursoActivo = ($esAulaActiva && $idCursoActivoSidebar === $idCursoItem);
                                ?>
                                <li>
                                    <a href="aula.php?id=<?= $idCursoItem ?>"
                                        class="ple-nav-sublink <?= $esCursoActivo ? 'active' : '' ?>"
                                        title="<?= htmlspecialchars($textoSubitem, ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($textoSubitem, ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </details>
            </li>

            <!-- 3. Calificaciones (módulo independiente: lista de grupos -> Acta) -->
            <li class="ple-nav-item">
                <a href="lista_calificaciones.php" class="ple-nav-link <?= $esModuloCalificaciones ? 'active' : '' ?>"
                    title="Calificaciones">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span>Calificaciones</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Pie del Menú con Cerrar Sesión (misma lógica de config/logout.php de Asistencia-QR) -->
    <div class="ple-sidebar-footer">
        <a href="../../config/logout.php" class="ple-logout-link" title="Cerrar sesión del sistema">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                <polyline points="16 17 21 12 16 7"></polyline>
                <line x1="21" y1="12" x2="9" y2="12"></line>
            </svg>
            <span>Cerrar sesión</span>
        </a>
    </div>
</aside>
