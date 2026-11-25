<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/docente/partials/layout_docente_fin.php
 *
 * Responsabilidad: Cierre del contenedor .ple-workspace, .dashboard-body,
 * <main class="main-content"> y .dashboard-wrapper para las vistas del módulo Docente PLE.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}

$rutaFisicaPanelDocenteJs = __DIR__ . '/../../../assets/js/docente/panel_docente.js';
?>
        </div><!-- /.ple-workspace -->
      </div><!-- /.dashboard-body -->
    </main>
  </div><!-- /.dashboard-wrapper -->

  <div class="action-toast" id="actionToast" role="status" aria-live="polite"><span class="toast-message"></span></div>
  <script src="../../assets/js/docente/panel_docente.js?v=<?= htmlspecialchars(obtenerVersionRecurso($rutaFisicaPanelDocenteJs), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
