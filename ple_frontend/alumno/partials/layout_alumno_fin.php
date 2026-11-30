<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_frontend/alumno/partials/layout_alumno_fin.php
 *
 * Responsabilidad: Cierre del contenedor .ple-workspace, <main class="ple-alumno-main">
 * y .student-portal-wrapper para las vistas del Portal del Alumno PLE.
 */

declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(404);
    exit;
}
?>
      </div><!-- /.ple-workspace -->
    </main>
  </div><!-- /.student-portal-wrapper -->
</body>

</html>
