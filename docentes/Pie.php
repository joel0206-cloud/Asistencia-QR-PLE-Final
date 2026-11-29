<?php
require_once __DIR__ . '/../includes/auth_docente.php';
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
$dirDocentesPie = str_replace('\\', '/', realpath(__DIR__) ?: __DIR__);
$dirScriptPie   = dirname(str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: ($_SERVER['SCRIPT_FILENAME'] ?? '')));
$urlBaseAssetsPie = ($dirScriptPie === $dirDocentesPie) ? '../' : '../../';
?>
      </div>
    </main>
  </div>

  <div class="action-toast" id="actionToast" role="status" aria-live="polite"><span class="toast-message"></span></div>
  <script src="<?= $urlBaseAssetsPie ?>assets/js/compartido/validaciones.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/validaciones.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
  <script src="<?= $urlBaseAssetsPie ?>assets/js/compartido/busqueda_automatica.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/busqueda_automatica.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
  <script src="<?= $urlBaseAssetsPie ?>assets/js/docente/panel_docente.js?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/js/docente/panel_docente.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
  <?php if (!empty($jsModuloDocente)): ?>
  <script src="<?= $urlBaseAssetsPie ?>assets/js/docente/<?= htmlspecialchars(basename($jsModuloDocente), ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars(obtenerVersionRecurso($jsModuloDocente), ENT_QUOTES, 'UTF-8') ?>"></script>
  <?php endif; ?>
  <?php if (!empty($jsCompartidosExtra) && is_array($jsCompartidosExtra)): ?>
    <?php foreach ($jsCompartidosExtra as $rutaJsExtra): ?>
  <script src="<?= $urlBaseAssetsPie ?>assets/js/compartido/<?= htmlspecialchars(basename($rutaJsExtra), ENT_QUOTES, 'UTF-8') ?>?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaJsExtra), ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php endforeach; ?>
  <?php endif; ?>
</body>
</html>
