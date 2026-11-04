<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_docente.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/ConsultasDocente.php';

$seccionActiva = 'inicio';
$tituloPagina = 'Inicio';
$subtituloPagina = 'Tu espacio académico';
$resumen = obtenerResumenDocente($pdo, (string) $usuarioSesion['numero_docente']);

require __DIR__ . '/Cabecera.php';
?>
<section class="welcome-card" aria-label="Bienvenida al portal docente">
  <div class="welcome-content">
    <div class="welcome-badge">Portal Docente</div>
    <h2>Hola, <?= htmlspecialchars((string) $usuarioSesion['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></h2>
    <p>Consulta los grupos y alumnos que Coordinación te ha asignado. Las funciones de asistencia se habilitarán en una fase posterior.</p>
  </div>
</section>
<section class="teacher-overview" aria-labelledby="resumenDocenteTitulo">
  <div class="section-title-box"><span class="section-title-tag">Resumen</span><h3 id="resumenDocenteTitulo">Actividad académica</h3><p>Información calculada con tus asignaciones activas.</p></div>
  <div class="teacher-metrics-grid">
    <a class="teacher-metric-card" href="MisGrupos.php" aria-label="Ver <?= $resumen['grupos'] ?> grupos asignados"><span class="teacher-metric-icon" aria-hidden="true">▣</span><span><strong><?= number_format($resumen['grupos']) ?></strong><small>Grupos asignados</small></span></a>
    <a class="teacher-metric-card" href="MisGrupos.php" aria-label="Ver grupos con <?= $resumen['alumnos'] ?> alumnos activos"><span class="teacher-metric-icon" aria-hidden="true">♙</span><span><strong><?= number_format($resumen['alumnos']) ?></strong><small>Alumnos activos</small></span></a>
    <a class="teacher-metric-card" href="MisGrupos.php" aria-label="Ver <?= $resumen['periodos'] ?> periodos relacionados"><span class="teacher-metric-icon" aria-hidden="true">▤</span><span><strong><?= number_format($resumen['periodos']) ?></strong><small>Periodos relacionados</small></span></a>
  </div>
</section>
<section class="teacher-quick-card" aria-labelledby="accesoGruposTitulo"><div><span class="section-title-tag">Mis grupos</span><h3 id="accesoGruposTitulo">Consulta tus listas de alumnos</h3><p>Filtra por periodo o nivel y abre el detalle de cada grupo asignado.</p></div><a class="teacher-primary-link" href="MisGrupos.php">Ver mis grupos <span aria-hidden="true">→</span></a></section>
<?php require __DIR__ . '/Pie.php'; ?>
