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
<section class="teacher-detail-hero">
  <a class="teacher-back-link" href="Index.php">← Mis grupos</a>
  <span class="section-title-tag"><?= htmlspecialchars((string) $grupo['nombre_level'], ENT_QUOTES, 'UTF-8') ?></span>
  <h2><?= htmlspecialchars((string) $grupo['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></h2>
  <p><?= htmlspecialchars((string) $grupo['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></p>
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
            <th>Matrícula</th>
            <th>Nombre</th>
            <th>Carrera</th>
            <th>Semestre</th>
            <th>Grupo académico</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($alumnos as $alumno): ?>
            <tr>
              <td><?= htmlspecialchars((string) $alumno['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><strong><?= htmlspecialchars((string) $alumno['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
              <td><?= htmlspecialchars((string) ($alumno['nombre_carrera'] ?? 'Sin carrera'), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $alumno['semestre_actual'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $alumno['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../Pie.php'; ?>

