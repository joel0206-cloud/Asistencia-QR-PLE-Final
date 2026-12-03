<?php
/**
 * Componente Único de Navegación Global Centralizada RBAC
 * ASISTENCIA QR
 *
 * Archivo: /menu.php
 * Responsabilidades:
 * - Impedir el acceso directo por URL devolviendo HTTP 404.
 * - Validar la sesión autenticada y obtener el rol exclusivamente de la sesión PHP del servidor.
 * - Comprobar coherencia entre el rol en sesión y la configuración autorizada sin usar GET/POST como autoridad.
 * - Resolver rutas relativas desde cualquier profundidad de directorios.
 * - Renderizar el menú lateral (<aside class="sidebar">), sus ítems, estados activos, aria-current="page",
 *   el modal accesible de Ajustes Generales (#modalAjustesGenerales) y el enlace de cierre de sesión.
 * - Prevenir la duplicación de identificadores únicos en el DOM.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/menus/menu_helpers.php';
require_once __DIR__ . '/includes/menus/menu_config.php';

// Evitar duplicación de elementos con IDs únicos (#sidebar, #modalAjustesGenerales) si se incluye más de una vez
if (!empty($GLOBALS['__ASISTENCIA_QR_MENU_GLOBAL_RENDERIZADO__'])) {
    return;
}

// 1. Validar autenticación y obtener rol real desde la sesión del servidor
if (session_status() === PHP_SESSION_NONE) {
    if (headers_sent()) {
        return;
    }
    iniciarSesionSegura();
}

if (!estaAutenticado()) {
    if (!headers_sent()) {
        redirigirLogin();
    }
    return;
}

$idRolMenuGlobal = obtenerRolSesion();
$usuarioMenuGlobal = (isset($usuarioSesion) && is_array($usuarioSesion))
    ? $usuarioSesion
    : obtenerUsuarioSesion();

if ($idRolMenuGlobal === null || $usuarioMenuGlobal === null) {
    if (!headers_sent()) {
        redirigirLogin();
    }
    return;
}

// 2. Comprobación complementaria de coherencia entre el portal físico y el rol autenticado en sesión
$rolPortalDetectado = menuGlobalDeterminarPortalPorScript();
if ($rolPortalDetectado !== null && $rolPortalDetectado !== $idRolMenuGlobal) {
    if (!headers_sent()) {
        requerirRol($rolPortalDetectado);
    }
    // Si la vista ya había enviado salida HTML, abortar sin renderizar opciones de otro rol
    return;
}

// 3. Obtener configuración autorizada exclusivamente para el rol en sesión
$configMenuRol = menuGlobalObtenerConfiguracionRol($idRolMenuGlobal);
if ($configMenuRol === null || empty($configMenuRol['habilitado'])) {
    // No renderizar menús ficticios ni conceder permisos inexistentes (ej. Rol 4 pendiente o Rol 3 delegado)
    return;
}

$GLOBALS['__ASISTENCIA_QR_MENU_GLOBAL_RENDERIZADO__'] = true;

// 4. Resolución de rutas relativas desde la profundidad del script actual
$urlBaseRaizMenu    = menuGlobalObtenerPrefijoRaiz();
$scriptActualFisico = menuGlobalObtenerScriptActualFisico();
$paginaActualMenu   = basename($scriptActualFisico);

// 5. Determinar sección activa respetando $seccionActiva si la vista la definió previamente
$seccionPrevia = (isset($seccionActiva) && is_string($seccionActiva)) ? $seccionActiva : null;
$seccionActiva = menuGlobalResolverSeccionActiva($idRolMenuGlobal, $seccionPrevia);

// 6. Estado colapsado desde la cookie oficial del rol
$cookieKeyRol       = (string) ($configMenuRol['cookie_colapsado'] ?? 'asistencia_qr_sidebar_collapsed');
$isSidebarCollapsed = isset($_COOKIE[$cookieKeyRol]) && $_COOKIE[$cookieKeyRol] === 'true';

// 7. Datos de identidad del usuario autenticado con fallbacks compatibles por rol
$partesNombreSesion = array_filter([
    $usuarioMenuGlobal['nombre'] ?? '',
    $usuarioMenuGlobal['apellido_paterno'] ?? '',
    $usuarioMenuGlobal['apellido_materno'] ?? '',
], static fn($parte): bool => is_string($parte) && trim($parte) !== '');

$nombreFallbackRol = (string) ($configMenuRol['nombre_fallback'] ?? 'Usuario');
if ($idRolMenuGlobal === MENU_ROL_COORDINADOR) {
    $nombreUsuarioMostrar = (string) (
        $nombreCoordinador
        ?? $nombreCompleto
        ?? ($usuarioMenuGlobal['nombre_completo'] ?? ($_SESSION['usuario_nombre'] ?? $nombreFallbackRol))
    );
} elseif ($idRolMenuGlobal === MENU_ROL_DOCENTE) {
    $nombreUsuarioMostrar = !empty($partesNombreSesion)
        ? implode(' ', $partesNombreSesion)
        : (string) ($nombreDocente ?? ($usuarioMenuGlobal['nombre_completo'] ?? $nombreFallbackRol));
} else {
    $nombreUsuarioMostrar = !empty($partesNombreSesion)
        ? implode(' ', $partesNombreSesion)
        : (string) ($usuarioMenuGlobal['nombre_completo'] ?? $nombreFallbackRol);
}

$inicialesFallbackRol = (string) ($configMenuRol['iniciales_fallback'] ?? 'US');
$inicialesUsuarioMostrar = (string) (
    $iniciales
    ?? ($usuarioMenuGlobal['iniciales']
        ?? (trim($nombreUsuarioMostrar) !== ''
            ? strtoupper(substr(trim($nombreUsuarioMostrar), 0, 2))
            : $inicialesFallbackRol))
);

// 8. Clave de almacenamiento de Tema Claro/Oscuro en localStorage
$uidFallbackTema = (string) ($configMenuRol['uid_fallback_tema'] ?? 'user');
$uidTemaUsuario  = (string) (
    $usuarioMenuGlobal['numero_docente']
    ?? ($_SESSION['numero_docente']
        ?? ($usuarioMenuGlobal['usuario_id'] ?? $uidFallbackTema))
);
$claveTemaStorage = 'asistencia_qr_tema_r' . $idRolMenuGlobal . '_u' . rawurlencode($uidTemaUsuario);

// 9. Rutas de recursos y cierre de sesión
$rutaLogoutMenu       = menuGlobalConstruirUrl((string) ($configMenuRol['ruta_logout'] ?? 'config/logout.php'), $urlBaseRaizMenu);
$rutaFisicaModoOscuro = __DIR__ . '/assets/js/compartido/modo_oscuro.js';
$versionModoOscuro    = obtenerVersionRecurso($rutaFisicaModoOscuro);
$rutaModoOscuroJs     = $urlBaseRaizMenu . 'assets/js/compartido/modo_oscuro.js?v=' . $versionModoOscuro;

$rutaFisicaMenuJs     = __DIR__ . '/assets/js/compartido/menu.js';
$versionMenuJs        = obtenerVersionRecurso($rutaFisicaMenuJs);
$rutaMenuGlobalJs     = $urlBaseRaizMenu . 'assets/js/compartido/menu.js?v=' . $versionMenuJs;

// Propiedad explícita del controlador JS global (activo por defecto en /menu.php)
$usarControladorGlobalJs = !isset($activarMenuGlobalJs) || (bool) $activarMenuGlobalJs;
$modoControladorAttr     = $usarControladorGlobalJs ? 'global' : 'legacy';

$claseRolSidebar  = (string) ($configMenuRol['clase_rol'] ?? '');
$ariaLabelAside   = (string) ($configMenuRol['aria_label_aside'] ?? 'Navegación principal');
$ariaLabelNav     = (string) ($configMenuRol['aria_label_nav'] ?? 'Navegación principal');
$marcaTitulo      = (string) ($configMenuRol['marca_titulo'] ?? 'Asistencia QR');
$marcaSubtitulo   = (string) ($configMenuRol['marca_subtitulo'] ?? '');
$etiquetaLogout   = (string) ($configMenuRol['etiqueta_logout'] ?? 'Cerrar sesión');
$tooltipLogout    = (string) ($configMenuRol['tooltip_logout'] ?? $etiquetaLogout);
$modalAjustesConf = isset($configMenuRol['modal_ajustes']) && is_array($configMenuRol['modal_ajustes'])
    ? $configMenuRol['modal_ajustes']
    : ['habilitado' => false];
?>
<!-- Overlay para dispositivos móviles -->
<div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

<!-- ==========================================================================
     Menú Lateral Global Centralizado RBAC (Sidebar)
     ========================================================================== -->
<aside class="sidebar <?= menuGlobalEscapar($claseRolSidebar) ?> <?= $isSidebarCollapsed ? 'collapsed' : '' ?>"
  id="sidebar"
  data-role="<?= (int) $idRolMenuGlobal ?>"
  data-storage-key="<?= menuGlobalEscapar($cookieKeyRol) ?>"
  data-menu-controller="<?= menuGlobalEscapar($modoControladorAttr) ?>"
  aria-label="<?= menuGlobalEscapar($ariaLabelAside) ?>">
  <div class="sidebar-header">
    <div class="brand">
      <!-- Botón Cuadriculado para alternar / contraer menú lateral -->
      <button type="button" class="brand-icon-btn" id="collapseSidebarBtn"
        aria-label="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        title="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        data-tooltip="<?= $isSidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral' ?>"
        aria-expanded="<?= $isSidebarCollapsed ? 'false' : 'true' ?>">
        <?= menuGlobalObtenerIconoSvg('brand_grid') ?>
      </button>
      <div class="brand-text">
        <h2><?= menuGlobalEscapar($marcaTitulo) ?></h2>
        <span><?= menuGlobalEscapar($marcaSubtitulo) ?></span>
      </div>
    </div>

    <!-- Botón para cerrar drawer en móvil -->
    <button type="button" class="close-sidebar-btn" id="closeSidebarBtn" aria-label="Cerrar menú">
      <?= menuGlobalObtenerIconoSvg('close_x') ?>
    </button>
  </div>

  <?php if (!empty($configMenuRol['mostrar_perfil_sidebar'])): ?>
  <!-- Perfil del Usuario en Sidebar (Habilitado en Portal Docente) -->
  <div class="<?= menuGlobalEscapar((string) ($configMenuRol['clase_perfil_sidebar'] ?? 'teacher-profile')) ?>">
    <div class="profile-avatar" aria-hidden="true">
      <span><?= menuGlobalEscapar($inicialesUsuarioMostrar) ?></span>
    </div>
    <div class="profile-info">
      <p class="profile-name" title="<?= menuGlobalEscapar($nombreUsuarioMostrar) ?>">
        <?= menuGlobalEscapar($nombreUsuarioMostrar) ?>
      </p>
      <span class="profile-role"><?= menuGlobalEscapar((string) ($configMenuRol['nombre_rol'] ?? 'Docente')) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- Navegación Principal -->
  <nav class="sidebar-nav" aria-label="<?= menuGlobalEscapar($ariaLabelNav) ?>">
    <?php foreach (($configMenuRol['grupos_navegacion'] ?? []) as $grupoNav): ?>
      <?php
      $tituloGrupo = (string) ($grupoNav['titulo_grupo'] ?? '');
      $itemsGrupo  = isset($grupoNav['items']) && is_array($grupoNav['items']) ? $grupoNav['items'] : [];
      ?>
      <?php if ($tituloGrupo !== ''): ?>
        <div class="nav-section-title"><?= menuGlobalEscapar($tituloGrupo) ?></div>
      <?php endif; ?>
      <ul class="nav-list">
        <?php foreach ($itemsGrupo as $itemNav): ?>
          <?php
          $seccionItem   = (string) ($itemNav['seccion'] ?? '');
          $etiquetaItem  = (string) ($itemNav['etiqueta'] ?? '');
          $tooltipItem   = (string) ($itemNav['tooltip'] ?? $etiquetaItem);
          $ariaLabelItem = (string) ($itemNav['aria_label'] ?? '');
          $tipoItem      = (string) ($itemNav['tipo'] ?? 'link');
          $badgeItem     = (string) ($itemNav['badge'] ?? '');
          $iconoSvgItem  = (string) ($itemNav['icono_svg'] ?? '');
          $esActivo      = ($seccionActiva !== '' && $seccionActiva === $seccionItem);
          $tieneAriaCurr = menuGlobalDebeMarcarAriaCurrent($idRolMenuGlobal, $itemNav, $seccionActiva, $paginaActualMenu);
          $hrefResuelto  = menuGlobalConstruirUrl((string) ($itemNav['ruta'] ?? '#'), $urlBaseRaizMenu);
          ?>
          <li class="nav-item <?= $esActivo ? 'active' : '' ?>">
            <?php if ($tipoItem === 'button_modal_ajustes'): ?>
              <button type="button" class="nav-link-item"
                data-section="<?= menuGlobalEscapar($seccionItem) ?>"
                data-tooltip="<?= menuGlobalEscapar($tooltipItem) ?>"
                data-open-ajustes="true"
                aria-haspopup="dialog"
                aria-controls="modalAjustesGenerales">
                <?= $iconoSvgItem ?>
                <span><?= menuGlobalEscapar($etiquetaItem) ?></span>
              </button>
            <?php elseif ($tipoItem === 'link_modal_ajustes'): ?>
              <a href="<?= menuGlobalEscapar($hrefResuelto) ?>" class="nav-link-item"
                data-section="<?= menuGlobalEscapar($seccionItem) ?>"
                data-tooltip="<?= menuGlobalEscapar($tooltipItem) ?>"
                data-open-ajustes="true"
                aria-haspopup="dialog"
                aria-controls="modalAjustesGenerales"
                <?= $tieneAriaCurr ? 'aria-current="page"' : '' ?>>
                <?= $iconoSvgItem ?>
                <span><?= menuGlobalEscapar($etiquetaItem) ?></span>
              </a>
            <?php else: ?>
              <a href="<?= menuGlobalEscapar($hrefResuelto) ?>"
                class="nav-link-item <?= $tipoItem === 'link_pendiente' ? 'nav-link-pending' : '' ?>"
                data-section="<?= menuGlobalEscapar($seccionItem) ?>"
                data-tooltip="<?= menuGlobalEscapar($tooltipItem) ?>"
                <?= $ariaLabelItem !== '' ? 'aria-label="' . menuGlobalEscapar($ariaLabelItem) . '"' : '' ?>
                <?= $tieneAriaCurr ? 'aria-current="page"' : '' ?>>
                <?= $iconoSvgItem ?>
                <span><?= menuGlobalEscapar($etiquetaItem) ?></span>
                <?php if ($badgeItem !== ''): ?>
                  <span class="nav-tag pending"><?= menuGlobalEscapar($badgeItem) ?></span>
                <?php endif; ?>
              </a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endforeach; ?>
  </nav>

  <!-- Pie del Menú con Cerrar Sesión -->
  <div class="sidebar-footer">
    <a href="<?= menuGlobalEscapar($rutaLogoutMenu) ?>" class="logout-link"
      title="Cerrar sesión del sistema" data-tooltip="<?= menuGlobalEscapar($tooltipLogout) ?>">
      <?= menuGlobalObtenerIconoSvg('logout') ?>
      <span><?= menuGlobalEscapar($etiquetaLogout) ?></span>
    </a>
  </div>
</aside>

<?php if (!empty($modalAjustesConf['habilitado'])): ?>
<!-- Modal Accesible de Ajustes Generales (Preferencia de Tema Claro y Oscuro) -->
<div class="ajustes-modal-backdrop" id="modalAjustesGenerales" role="dialog" aria-modal="true"
  aria-labelledby="tituloModalAjustesGenerales" aria-hidden="true"
  data-storage-key="<?= menuGlobalEscapar($claveTemaStorage) ?>">
  <div class="ajustes-modal-card">
    <div class="ajustes-modal-header">
      <div class="ajustes-modal-title-wrap">
        <div class="ajustes-modal-icon" aria-hidden="true">
          <?= menuGlobalObtenerIconoSvg('configuracion') ?>
        </div>
        <div>
          <h3 id="tituloModalAjustesGenerales">Ajustes Generales</h3>
          <p><?= menuGlobalEscapar((string) ($modalAjustesConf['subtitulo'] ?? '')) ?></p>
        </div>
      </div>
      <button type="button" class="ajustes-modal-close" data-close-ajustes="true" aria-label="Cerrar ajustes generales"
        title="Cerrar ventana">
        <?= menuGlobalObtenerIconoSvg('close_x') ?>
      </button>
    </div>

    <div class="ajustes-modal-body">
      <?php $idLabelGrupoTema = (string) ($modalAjustesConf['id_label_grupo'] ?? 'labelGrupoTemaSistema'); ?>
      <span class="ajustes-section-label" id="<?= menuGlobalEscapar($idLabelGrupoTema) ?>">Apariencia del sistema</span>
      <p class="ajustes-section-desc">
        <?= menuGlobalEscapar((string) ($modalAjustesConf['descripcion_tema'] ?? '')) ?>
      </p>

      <div class="tema-selector-grid" role="radiogroup" aria-labelledby="<?= menuGlobalEscapar($idLabelGrupoTema) ?>">
        <!-- Opción 1: Tema Claro -->
        <button type="button" class="tema-option-btn" role="radio" aria-checked="true" data-set-theme="claro">
          <div class="tema-option-top">
            <div class="tema-option-icon" aria-hidden="true">
              <?= menuGlobalObtenerIconoSvg('sol') ?>
            </div>
            <div class="tema-option-check" aria-hidden="true">
              <?= menuGlobalObtenerIconoSvg('check') ?>
            </div>
          </div>
          <div>
            <span class="tema-option-title">Tema Claro</span>
            <span class="tema-option-sub"><?= menuGlobalEscapar((string) ($modalAjustesConf['sub_claro'] ?? '')) ?></span>
          </div>
        </button>

        <!-- Opción 2: Tema Oscuro -->
        <button type="button" class="tema-option-btn" role="radio" aria-checked="false" data-set-theme="oscuro">
          <div class="tema-option-top">
            <div class="tema-option-icon" aria-hidden="true">
              <?= menuGlobalObtenerIconoSvg('luna') ?>
            </div>
            <div class="tema-option-check" aria-hidden="true">
              <?= menuGlobalObtenerIconoSvg('check') ?>
            </div>
          </div>
          <div>
            <span class="tema-option-title">Tema Oscuro</span>
            <span class="tema-option-sub"><?= menuGlobalEscapar((string) ($modalAjustesConf['sub_oscuro'] ?? '')) ?></span>
          </div>
        </button>
      </div>

      <div class="ajustes-user-note">
        <?= menuGlobalObtenerIconoSvg('escudo') ?>
        <span>Esta preferencia se guarda para tu cuenta de <?= menuGlobalEscapar((string) ($modalAjustesConf['nota_cuenta_rol'] ?? 'Usuario')) ?> (<strong><?= menuGlobalEscapar($nombreUsuarioMostrar) ?></strong>) en este navegador.</span>
      </div>

      <?php if (!empty($modalAjustesConf['enlace_cambiar_contrasena']) && (int) ($_SESSION['id_rol'] ?? 0) !== 2): ?>
        <?php $urlCambiarPass = menuGlobalConstruirUrl((string) $modalAjustesConf['enlace_cambiar_contrasena'], $urlBaseRaizMenu); ?>
        <a class="ajustes-seguridad-card" href="<?= menuGlobalEscapar($urlCambiarPass) ?>">
          <span class="ajustes-seguridad-icon" aria-hidden="true">
            <?= menuGlobalObtenerIconoSvg('candado') ?>
          </span>
          <span class="ajustes-seguridad-title">Cambiar contraseña</span>
          <?= menuGlobalObtenerIconoSvg('chevron_right') ?>
        </a>
      <?php endif; ?>
    </div>

    <div class="ajustes-modal-footer">
      <button type="button" class="btn-cerrar-ajustes" data-close-ajustes="true">
        Listo
      </button>
    </div>
  </div>
</div>
<?php endif; ?>

<?php if (empty($GLOBALS['__ASISTENCIA_QR_MODO_OSCURO_JS_CARGADO__'])): ?>
  <?php $GLOBALS['__ASISTENCIA_QR_MODO_OSCURO_JS_CARGADO__'] = true; ?>
  <script src="<?= menuGlobalEscapar($rutaModoOscuroJs) ?>"></script>
<?php endif; ?>

<?php if ($usarControladorGlobalJs && empty($GLOBALS['__ASISTENCIA_QR_MENU_GLOBAL_JS_CARGADO__'])): ?>
  <?php $GLOBALS['__ASISTENCIA_QR_MENU_GLOBAL_JS_CARGADO__'] = true; ?>
  <script src="<?= menuGlobalEscapar($rutaMenuGlobalJs) ?>"></script>
<?php endif; ?>
