<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';

$seccionActiva = 'grupos';
$tituloPagina = 'Detalle de grupo';
$subtituloPagina = 'Alumnos inscritos';
$numeroDocente = (string) $usuarioSesion['numero_docente'];
$idAsignacion = normalizarIdDocente($_GET['id'] ?? null);
$grupo = obtenerGrupoDocente($pdo, $numeroDocente, $idAsignacion);

if ($grupo === null) {
    http_response_code(404);
    $tituloPagina = 'Grupo no disponible';
    $subtituloPagina = 'No tienes acceso a este recurso';
    $migasDocente = [['texto' => 'Mis grupos', 'url' => 'Index.php'], ['texto' => 'Grupo no disponible']];
    require __DIR__ . '/../Cabecera.php';
    echo '<section class="teacher-empty-state teacher-error-state"><strong>Grupo no disponible.</strong><p>El grupo solicitado no existe o no pertenece a tus asignaciones activas.</p><a class="teacher-primary-link" href="Index.php">Volver a mis grupos</a></section>';
    require __DIR__ . '/../Pie.php';
    exit;
}

$migasDocente = [['texto' => 'Mis grupos', 'url' => 'Index.php'], ['texto' => (string) $grupo['nombre_grupo']]];
$busqueda = normalizarTextoDocente($_GET['busqueda'] ?? '', 80);
$total = contarAlumnosGrupoDocente($pdo, $grupo, $busqueda);
$paginaSolicitada = max(1, normalizarIdDocente($_GET['pagina'] ?? 1));
$paginacion = calcularParametrosPaginacion($total, $paginaSolicitada);
$alumnos = obtenerAlumnosGrupoDocente($pdo, $grupo, $busqueda, $paginacion['por_pagina'], $paginacion['desplazamiento']);
$filtrosUrl = array_filter(['id' => $idAsignacion, 'busqueda' => $busqueda], static fn($valor) => $valor !== null && $valor !== '');

require __DIR__ . '/../Cabecera.php';
?>
<?php
$horarioTexto = 'Horario libre / por acordar';
if (!empty($grupo['hora_inicio']) && !empty($grupo['hora_fin'])) {
    $horarioTexto = substr((string) $grupo['hora_inicio'], 0, 5) . ' a ' . substr((string) $grupo['hora_fin'], 0, 5) . ' hrs';
}
$diasTexto = !empty($grupo['dias_semana']) ? (string) $grupo['dias_semana'] : 'Días no especificados';
$esGrupoConcluido = (($grupo['estado_periodo'] ?? '') === 'Cerrado');
$esGrupoPausado = (($grupo['estado_periodo'] ?? '') === 'Pausado');
?>
<section class="teacher-detail-hero">
  <div class="teacher-detail-topbar" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem;">
    <a class="teacher-back-link" href="Index.php">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="m15 18-6-6 6-6"></path>
      </svg>
      <span>Mis grupos</span>
    </a>
    <?php if ($esGrupoConcluido): ?>
      <span class="section-title-tag" style="margin: 0;">Periodo Concluido · Solo Consulta</span>
    <?php elseif ($esGrupoPausado): ?>
      <span class="section-title-tag" style="margin: 0;">Periodo en Pausa · Actividades Habilitadas</span>
    <?php endif; ?>
  </div>

  <div class="teacher-detail-main">
    <div class="teacher-detail-info">
      <h2 class="teacher-detail-title"><?= htmlspecialchars((string) $grupo['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h2>
      <p class="teacher-detail-periodo">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
        <span><?= htmlspecialchars((string) $grupo['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></span>
      </p>
    </div>

    <!-- Tarjetas de Metadatos Rápidos del Grupo -->
    <div class="teacher-detail-stats">
      <div class="detail-stat-pill">
        <div class="stat-pill-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </div>
        <div class="stat-pill-content">
          <span class="stat-pill-label">Alumnos inscritos</span>
          <strong class="stat-pill-val"><?= number_format($total) ?></strong>
        </div>
      </div>

      <div class="detail-stat-pill">
        <div class="stat-pill-icon">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
        </div>
        <div class="stat-pill-content">
          <span class="stat-pill-label"><?= htmlspecialchars($diasTexto, ENT_QUOTES, 'UTF-8') ?></span>
          <strong class="stat-pill-val stat-pill-horario"><?= htmlspecialchars($horarioTexto, ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="teacher-filter-card filter-toolbar">
  <form method="get" class="teacher-detail-search" action="DetalleGrupo.php?id=<?= $idAsignacion ?>">
    <input type="hidden" name="id" value="<?= $idAsignacion ?>">
    <label class="teacher-search-field">
      <span class="sr-only">Buscar alumno</span>
      <input type="search" name="busqueda" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por matrícula, nombre o carrera" maxlength="80">
    </label>
    <button type="submit" class="teacher-primary-button">Buscar</button>
    <a class="teacher-secondary-link" href="DetalleGrupo.php?id=<?= $idAsignacion ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>Limpiar</a>
  </form>
</section>

<section class="teacher-list-card">
  <div class="teacher-list-header">
    <div>
      <h3>Alumnos inscritos</h3>
      <p><?= number_format($total) ?> alumno<?= $total === 1 ? '' : 's' ?> activo<?= $total === 1 ? '' : 's' ?></p>
    </div>
  </div>
  <?php if ($alumnos === []): ?>
    <div class="teacher-empty-state">
      <strong>No hay alumnos que coincidan.</strong>
      <p>Prueba con otra búsqueda o espera a que Coordinación complete las inscripciones.</p>
    </div>
  <?php else: ?>
    <div class="teacher-table-scroll">
      <table class="teacher-data-table">
        <thead>
          <tr>
            <th scope="col" class="teacher-number-column">#</th>
            <th>Matrícula</th>
            <th>Nombre</th>
            <th>Carrera</th>
            <th>Semestre</th>
            <th>Grupo académico</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($alumnos as $indice => $alumno): ?>
            <tr>
              <td class="teacher-row-number"><?= $paginacion['desplazamiento'] + $indice + 1 ?></td>
              <td><span class="teacher-data-tag teacher-data-tag-primary"><?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?></span></td>
              <td><strong><?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
              <td><span class="teacher-data-tag teacher-data-tag-info"><?= htmlspecialchars((string) ($alumno['nombre_carrera'] ?? 'Sin carrera'), ENT_QUOTES, 'UTF-8') ?></span></td>
              <td><?= htmlspecialchars((string) $alumno['semestre_actual'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $alumno['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="table-footer" style="padding: 1rem 1.25rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; border-top: 1px solid var(--border-color);">
      <div class="table-footer-info" style="font-size: 0.88rem; color: var(--text-muted);">
        <?php if ($total > 0): ?>
          Mostrando <strong><?= $paginacion['desplazamiento'] + 1 ?>–<?= $paginacion['desplazamiento'] + count($alumnos) ?></strong> de <?= $total ?> alumnos
        <?php else: ?>
          Mostrando <strong>0</strong> de 0 alumnos
        <?php endif; ?>
      </div>
      <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
      <span style="font-size: 0.82rem; color: var(--text-muted);">ASISTENCIA QR &bull; Grupo Docente</span>
    </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../Pie.php'; ?>

