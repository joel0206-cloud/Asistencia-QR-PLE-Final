<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/../../includes/paginacion.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../ConsultasDocente.php';

$seccionActiva = 'grupos';
$tituloPagina = 'Mis grupos';
$subtituloPagina = 'Grupos académicos asignados';
$migasDocente = [['texto' => 'Mis grupos']];
$numeroDocente = (string) $usuarioSesion['numero_docente'];
$busqueda = normalizarTextoDocente($_GET['busqueda'] ?? '', 80);
$periodo = normalizarIdDocente($_GET['periodo'] ?? null);
$nivel = normalizarIdDocente($_GET['nivel'] ?? null);
$total = contarGruposDocente($pdo, $numeroDocente, $busqueda, $periodo, $nivel);
$paginaSolicitada = max(1, normalizarIdDocente($_GET['pagina'] ?? 1));
$paginacion = calcularParametrosPaginacion($total, $paginaSolicitada);
$grupos = obtenerGruposDocente($pdo, $numeroDocente, $busqueda, $periodo, $nivel, $paginacion['por_pagina'], $paginacion['desplazamiento']);
$periodos = obtenerPeriodosDocente($pdo, $numeroDocente);
$niveles = obtenerNivelesDocente($pdo, $numeroDocente);
$filtrosUrl = array_filter(['busqueda' => $busqueda, 'periodo' => $periodo ?: null, 'nivel' => $nivel ?: null], static fn($valor) => $valor !== null && $valor !== '');

require __DIR__ . '/../Cabecera.php';
?>
<section class="teacher-page-heading">
  <span class="section-title-tag">Consulta</span>
  <h2>Directorio de grupos</h2>
  <p>Solo se muestran los grupos activos que te asignó Coordinación.</p>
</section>

<section class="teacher-filter-card filter-toolbar" aria-label="Filtros de grupos">
  <form method="get" class="teacher-filter-form" action="Index.php">
    <label class="teacher-search-field">
      <span class="sr-only">Buscar grupo, nivel o periodo</span>
      <input type="search" name="busqueda" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar grupo, nivel o periodo" maxlength="80">
    </label>
    <label>
      <span>Periodo</span>
      <select name="periodo">
        <option value="">Todos los periodos</option>
        <?php foreach ($periodos as $item): ?>
          <option value="<?= (int) $item['id_periodo'] ?>" <?= $periodo === (int) $item['id_periodo'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>
      <span>Nivel</span>
      <select name="nivel">
        <option value="">Todos los niveles</option>
        <?php foreach ($niveles as $item): ?>
          <option value="<?= (int) $item['id_nivel'] ?>" <?= $nivel === (int) $item['id_nivel'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $item['nombre_level'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="teacher-primary-button">Aplicar filtros</button>
    <a class="teacher-secondary-link" href="Index.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>Limpiar</a>
  </form>
</section>

<section class="teacher-list-card" aria-labelledby="listaGruposTitulo">
  <div class="teacher-list-header">
    <div>
      <h3 id="listaGruposTitulo">Grupos encontrados</h3>
      <p><?= number_format($total) ?> resultado<?= $total === 1 ? '' : 's' ?></p>
    </div>
  </div>
  <?php if ($grupos === []): ?>
    <div class="teacher-empty-state">
      <strong>No hay grupos para mostrar.</strong>
      <p>Cuando Coordinación te asigne un grupo activo, aparecerá aquí.</p>
    </div>
  <?php else: ?>
    <div class="teacher-table-scroll">
      <table class="teacher-data-table">
        <thead>
          <tr>
            <th>Grupo</th>
            <th>Nivel</th>
            <th>Periodo</th>
            <th>Alumnos activos</th>
            <th>Estado</th>
            <th><span class="sr-only">Acción</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($grupos as $grupo): ?>
            <tr>
              <td><strong><?= htmlspecialchars((string) $grupo['nombre_grupo'], ENT_QUOTES, 'UTF-8') ?></strong></td>
              <td><?= htmlspecialchars((string) $grupo['nombre_level'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars((string) $grupo['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= number_format((int) $grupo['total_alumnos']) ?></td>
              <td><span class="teacher-status-active"><span class="teacher-status-dot" aria-hidden="true"></span>Activo</span></td>
              <td><a class="teacher-table-action" href="DetalleGrupo.php?id=<?= (int) $grupo['id_asignacion_docente'] ?>">Ver alumnos</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= renderizarPaginacion($paginacion['pagina_actual'], $paginacion['total_paginas'], $filtrosUrl) ?>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/../Pie.php'; ?>

