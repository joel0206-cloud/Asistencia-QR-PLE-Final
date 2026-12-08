<?php
/**
 * ASISTENCIA QR - Módulo de Periodos Escolares
 * Archivo: IniciarPeriodo.php
 * Responsabilidad: Panel inline y controlador POST/PRG para seleccionar e inicializar uno o múltiples
 *                  periodos predefinidos del catálogo oficial CLE-ITSJC vinculados a sus niveles y semestres.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_coordinador.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../../includes/notificaciones.php';
require_once __DIR__ . '/ConsultasPeriodos.php';
require_once __DIR__ . '/CrudPeriodos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $params = [];
    $busq = trim((string) ($_POST['busqueda_actual'] ?? ''));
    $est = trim((string) ($_POST['estado_actual'] ?? ''));
    if ($busq !== '') {
        $params['busqueda'] = $busq;
    }
    if (in_array($est, ['vigentes', 'Activo', 'Pausado', 'Cerrado'], true)) {
        $params['estado'] = $est;
    }
    $urlRetorno = 'Index.php' . (!empty($params) ? '?' . http_build_query($params) : '');

    $resIniciar = procesarIniciarPeriodosPredefinidos($pdo);
    if ($resIniciar['exito']) {
        $urlRetorno = 'Index.php?tab=activos';
        $creados = $resIniciar['nombres_creados'] ?? [];
        if (count($creados) === 1) {
            notificarCreacionExitosa('el periodo escolar', $creados[0]);
        } else {
            notificarCreacionExitosa('los periodos escolares', implode(', ', $creados));
        }
    } else {
        notificarError($resIniciar['mensaje'] ?? 'No fue posible inicializar los periodos seleccionados.');
    }
    redirigirPRG($urlRetorno);
}

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    redirigirPRG('Index.php');
}

$csrfToken = $csrfToken ?? obtenerCsrfTokenPeriodos();
$busqueda = $busqueda ?? '';
$filtroEstado = $filtroEstado ?? 'vigentes';

$plantillasCle = $plantillasCle ?? obtenerPlantillasPredefinidasCle($pdo);
$catalogoNiveles = $catalogoNiveles ?? obtenerCatalogoNivelesConSemestre($pdo);
$nombresExistentes = $nombresExistentes ?? obtenerMapaNombresPeriodosExistentes($pdo);

$hoyMexicoObj = new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City'));
$hoyMexico = $hoyMexicoObj->format('Y-m-d');
$anioActual = (int) $hoyMexicoObj->format('Y');
$aniosDisponibles = [$anioActual, $anioActual + 1, $anioActual + 2];
?>
<!-- ==========================================================================
     PANEL INLINE: Iniciar Periodo(s) Predefinidos CLE-ITSJC sobre la tabla principal
     ========================================================================== -->
<section class="cle-start-panel" id="panelIniciarPeriodo" aria-label="Selección de periodos escolares">
  <div class="cle-start-panel-head">
    <div class="cle-start-panel-controls">
      <div class="cle-year-selector-box">
        <label for="iniciarAnioSelector" class="cle-year-selector-label">Año del Ciclo</label>
        <select id="iniciarAnioSelector" name="anio_ciclo" form="formIniciarPeriodo" class="form-input cle-year-select">
          <?php foreach ($aniosDisponibles as $anioOpt): ?>
            <option value="<?= $anioOpt ?>" <?= $anioOpt === $anioActual ? 'selected' : '' ?>><?= $anioOpt ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
  </div>

  <form method="POST" action="IniciarPeriodo.php" id="formIniciarPeriodo" novalidate>
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="busqueda_actual" value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="estado_actual" value="<?= htmlspecialchars($filtroEstado, ENT_QUOTES, 'UTF-8') ?>">

    <div id="iniciarPeriodoErrorGeneral" class="cle-inline-error" style="display: none; margin: 0.85rem 1.15rem 0;" role="alert"></div>

    <div class="cle-catalog-scroll">
      <div class="cle-templates-table" role="table" aria-label="Catálogo de periodos predefinidos CLE">
        <div class="cle-templates-head" role="row">
          <span class="cle-col-check" role="columnheader">Sel.</span>
          <span class="cle-col-periodo" role="columnheader">Periodo Escolar</span>
          <span class="cle-col-niveles" role="columnheader">Niveles</span>
          <span class="cle-col-semestre" role="columnheader">Semestre</span>
          <span class="cle-col-fechas" role="columnheader">Fechas del Ciclo</span>
        </div>

        <div class="cle-templates-grid" data-nombres-existentes="<?= htmlspecialchars(json_encode($nombresExistentes, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
          <?php foreach ($plantillasCle as $pl):
            $idPl = (int) $pl['id_plantilla'];
            $bloque = (string) $pl['nombre_bloque'];
            $ciclo = (string) $pl['ciclo_semestral'];
            $mesIni = str_pad((string) ((int) $pl['mes_inicio']), 2, '0', STR_PAD_LEFT);
            $diaIni = str_pad((string) ((int) $pl['dia_inicio']), 2, '0', STR_PAD_LEFT);
            $mesFin = str_pad((string) ((int) $pl['mes_fin']), 2, '0', STR_PAD_LEFT);
            $diaFinNum = (int) $pl['dia_fin'];
            $ultimoDiaReal = (int) date('t', strtotime("{$anioActual}-{$mesFin}-01"));
            $diaFin = str_pad((string) min($diaFinNum, $ultimoDiaReal), 2, '0', STR_PAD_LEFT);

            $nombreSugerido = "{$bloque} {$anioActual}";
            $fechaInicioSug = "{$anioActual}-{$mesIni}-{$diaIni}";
            $fechaFinSug = "{$anioActual}-{$mesFin}-{$diaFin}";
            $esConcluido = ($fechaFinSug < $hoyMexico);

            $estadoExistente = $nombresExistentes[mb_strtoupper($nombreSugerido, 'UTF-8')] ?? null;
            if ($estadoExistente === 'Cerrado') {
                $estadoExistente = null;
            }
            $nivelesPl = $pl['niveles'] ?? [];
            $idsOficialesPl = array_map(static fn(array $n): int => (int) $n['id_nivel'], $nivelesPl);

            // Semestres sugeridos únicos (un bloque puede compartir semestre entre niveles)
            $semestresPl = [];
            foreach ($nivelesPl as $nivOf) {
                $semRom = (string) ($nivOf['semestre_romano'] ?? '');
                $semNum = (int) ($nivOf['semestre_sugerido'] ?? 0);
                if ($semRom !== '' && !isset($semestresPl[$semNum])) {
                    $semestresPl[$semNum] = $semRom;
                }
            }
            ksort($semestresPl);

            $rangoTexto = date('d/m/Y', strtotime($fechaInicioSug)) . ' – ' . date('d/m/Y', strtotime($fechaFinSug));
          ?>
            <div class="cle-template-card<?= $esConcluido ? ' is-expired' : '' ?>"
                 data-plantilla-id="<?= $idPl ?>"
                 data-bloque-base="<?= htmlspecialchars($bloque, ENT_QUOTES, 'UTF-8') ?>"
                 data-mes-inicio="<?= $mesIni ?>"
                 data-dia-inicio="<?= $diaIni ?>"
                 data-mes-fin="<?= $mesFin ?>"
                 data-dia-fin="<?= str_pad((string) $diaFinNum, 2, '0', STR_PAD_LEFT) ?>"
                 data-concluido="<?= $esConcluido ? '1' : '0' ?>"
                 <?= $esConcluido ? 'style="opacity: 0.6;"' : '' ?>>
              <div class="cle-template-header" role="row">
                <div class="cle-col-check" role="cell">
                  <input type="checkbox"
                         class="cle-template-checkbox"
                         id="chk_plantilla_<?= $idPl ?>"
                         name="plantillas_seleccionadas[]"
                         value="<?= $idPl ?>"
                         <?= $esConcluido ? 'disabled' : '' ?>
                         aria-label="Seleccionar el periodo <?= htmlspecialchars($bloque, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="cle-col-periodo" role="cell">
                  <span class="cle-template-name"><?= htmlspecialchars($bloque, ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="cle-cycle-pill"><?= htmlspecialchars($ciclo, ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="cle-col-niveles cle-levels-preview" role="cell">
                  <?php if (!empty($nivelesPl)): ?>
                    <?php foreach ($nivelesPl as $nivOf): ?>
                      <span class="cle-level-chip">
                        <strong><?= htmlspecialchars($nivOf['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                      </span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="cle-cell-empty">Sin niveles</span>
                  <?php endif; ?>
                </div>

                <div class="cle-col-semestre" role="cell">
                  <?php if (!empty($semestresPl)): ?>
                    <?php foreach ($semestresPl as $semRom): ?>
                      <span class="cle-semester-pill">Sem. <?= htmlspecialchars($semRom, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <span class="cle-cell-empty">—</span>
                  <?php endif; ?>
                </div>

                <div class="cle-col-fechas" role="cell">
                  <span class="js-iniciar-rango cle-date-range"><?= htmlspecialchars($rangoTexto, ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="js-iniciar-concluido-badge" style="display: <?= $esConcluido ? 'inline-block' : 'none' ?>; margin-left: 0.4rem; padding: 0.15rem 0.5rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700; background: rgba(148, 163, 184, 0.2); color: #64748b;">Periodo concluido</span>
                </div>

              </div>

              <div class="cle-template-body" id="detalle_plantilla_<?= $idPl ?>">
                <div class="form-group" style="margin-bottom: 0.75rem;">
                  <label class="form-label" for="iniciar_nombre_<?= $idPl ?>">Nombre Oficial del Periodo *</label>
                  <input type="text"
                         id="iniciar_nombre_<?= $idPl ?>"
                         name="iniciar_nombre[<?= $idPl ?>]"
                         class="form-input js-iniciar-nombre"
                         maxlength="80"
                         value="<?= htmlspecialchars($nombreSugerido, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="form-row" style="margin-bottom: 0.65rem;">
                  <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="iniciar_inicio_<?= $idPl ?>">Fecha de Inicio *</label>
                    <input type="date"
                           id="iniciar_inicio_<?= $idPl ?>"
                           name="iniciar_fecha_inicio[<?= $idPl ?>]"
                           class="form-input js-iniciar-inicio"
                           value="<?= htmlspecialchars($fechaInicioSug, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                  <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" for="iniciar_fin_<?= $idPl ?>">Fecha de Fin *</label>
                    <input type="date"
                           id="iniciar_fin_<?= $idPl ?>"
                           name="iniciar_fecha_fin[<?= $idPl ?>]"
                           class="form-input js-iniciar-fin"
                           value="<?= htmlspecialchars($fechaFinSug, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>

                <details class="cle-extra-levels-details">
                  <summary>Personalizar niveles habilitados (incluye recursamiento / extraordinarios)</summary>
                  <div class="cle-levels-checkbox-grid">
                    <?php foreach ($catalogoNiveles as $nivCat):
                      $idN = (int) $nivCat['id_nivel'];
                      $marcado = in_array($idN, $idsOficialesPl, true);
                    ?>
                      <label class="cle-level-check-item <?= $marcado ? 'is-official' : '' ?>">
                        <input type="checkbox"
                               name="iniciar_niveles[<?= $idPl ?>][]"
                               value="<?= $idN ?>"
                               <?= $marcado ? 'checked' : '' ?>>
                        <span>
                          <strong><?= htmlspecialchars($nivCat['nombre_level'], ENT_QUOTES, 'UTF-8') ?></strong>
                          <?php if (!empty($nivCat['semestre_romano'])): ?>
                            <small>(Sem. <?= htmlspecialchars($nivCat['semestre_romano'], ENT_QUOTES, 'UTF-8') ?>)</small>
                          <?php endif; ?>
                        </span>
                      </label>
                    <?php endforeach; ?>
                  </div>
                </details>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="table-footer cle-catalog-footer">
      <span>Mostrando <strong><?= count($plantillasCle) ?></strong> de <?= count($plantillasCle) ?> periodos del catálogo</span>
      <span>ASISTENCIA QR &bull; Programa de Inglés CLE-ITSJC</span>
    </div>
  </form>
</section>
