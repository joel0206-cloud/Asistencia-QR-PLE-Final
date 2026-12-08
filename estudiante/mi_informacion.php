<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';

iniciarSesionSegura();
if (!estaAutenticado()) {
    redirigirLogin();
}
$usuarioSesion = obtenerUsuarioSesion();
if ($usuarioSesion === null) {
    redirigirLogin();
}

// 1. Resolver rol Alumno dinámicamente y exigir coincidencia de rol
$stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
$stmtRol->execute();
$idRolAlumno = (int) $stmtRol->fetchColumn();

if ($usuarioSesion['id_rol'] !== $idRolAlumno) {
    if ($usuarioSesion['id_rol'] === 1) {
        header('Location: ../coordinador/PanelCoordinador.php');
        exit;
    } elseif ($usuarioSesion['id_rol'] === 2) {
        header('Location: ../docentes/panel_docente.php');
        exit;
    }
    redirigirLogin();
}

// 2. Comprobación OBLIGATORIA de estado ACTUAL en alumnos en cada petición protegida
$matricula = (string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id']);
$stmtEstado = $pdo->prepare('SELECT a.matricula, a.nombre, a.apellido_paterno, a.apellido_materno,
                                    a.correo_institucional, a.telefono, a.semestre_actual,
                                    a.grupo_academico, a.sede_modalidad, a.imagen_alumno, a.estado,
                                    c.nombre AS nombre_carrera
                               FROM alumnos a
                          LEFT JOIN carreras c ON c.id_carrera = a.id_carrera
                              WHERE a.matricula = :mat
                              LIMIT 1');
$stmtEstado->execute([':mat' => $matricula]);
$alumnoActual = $stmtEstado->fetch(PDO::FETCH_ASSOC);

if (!$alumnoActual || strtolower((string) $alumnoActual['estado']) !== 'activo') {
    // Si coordinación lo desactivó mientras la sesión estaba abierta, revocar acceso de inmediato
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    session_start();
    notificarError('Tu registro de estudiante se encuentra inactivo. La sesión ha sido finalizada.');
    header('Location: ../login.php');
    exit;
}

$nombreCompleto = trim($alumnoActual['nombre'] . ' ' . $alumnoActual['apellido_paterno'] . ' ' . ($alumnoActual['apellido_materno'] ?? ''));
$inicialesAlumno = strtoupper(mb_substr((string) $alumnoActual['nombre'], 0, 1) . mb_substr((string) $alumnoActual['apellido_paterno'], 0, 1));

// Resolver fotografía de perfil del alumno
$imagenAlumnoRel = trim((string) ($alumnoActual['imagen_alumno'] ?? ''));
$fotoAlumnoUrl = '';
if ($imagenAlumnoRel !== '') {
    $nombreArchivoFoto = basename($imagenAlumnoRel);
    $rutaFisicaFoto = __DIR__ . '/../assets/img/alumnos/' . $nombreArchivoFoto;
    if (is_file($rutaFisicaFoto)) {
        $fotoAlumnoUrl = '../assets/img/alumnos/' . rawurlencode($nombreArchivoFoto) . '?v=' . obtenerVersionRecurso($rutaFisicaFoto);
        $_SESSION['imagen_alumno'] = 'assets/img/alumnos/' . $nombreArchivoFoto;
    } else {
        unset($_SESSION['imagen_alumno']);
    }
} else {
    unset($_SESSION['imagen_alumno']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Formateo de fecha institucional en español
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$diaNom = $diasSemana[(int) date('w')];
$diaNum = date('j');
$mesNom = $meses[(int) date('n')];
$anio = date('Y');
$fechaHoyEsp = "{$diaNom}, {$diaNum} de {$mesNom} de {$anio}";

// Métricas, funciones compartidas y estado de pase de lista en tiempo real
require_once __DIR__ . '/asistencia/ConsultasAsistencia.php';

/**
 * Convierte el texto de días de clase (listas o rangos como "Lunes a Viernes")
 * en un arreglo ordenado de abreviaturas de 2 letras con su nombre completo.
 */
function parsearDiasClaseBadges(string $textoDias): array
{
    $limpio = trim($textoDias);
    if ($limpio === '') {
        return [];
    }

    $catalogo = [
        0 => ['abbr' => 'Lu', 'nombre' => 'Lunes'],
        1 => ['abbr' => 'Ma', 'nombre' => 'Martes'],
        2 => ['abbr' => 'Mi', 'nombre' => 'Miércoles'],
        3 => ['abbr' => 'Ju', 'nombre' => 'Jueves'],
        4 => ['abbr' => 'Vi', 'nombre' => 'Viernes'],
        5 => ['abbr' => 'Sá', 'nombre' => 'Sábado'],
        6 => ['abbr' => 'Do', 'nombre' => 'Domingo'],
    ];
    $alias = [
        'lunes' => 0, 'lun' => 0, 'lu' => 0, 'l' => 0,
        'martes' => 1, 'mar' => 1, 'ma' => 1,
        'miercoles' => 2, 'mie' => 2, 'mi' => 2,
        'jueves' => 3, 'jue' => 3, 'ju' => 3, 'j' => 3,
        'viernes' => 4, 'vie' => 4, 'vi' => 4, 'v' => 4,
        'sabado' => 5, 'sab' => 5, 'sa' => 5, 's' => 5,
        'domingo' => 6, 'dom' => 6, 'do' => 6, 'd' => 6,
    ];

    $sinAcentos = strtr(mb_strtolower($limpio, 'UTF-8'), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
    ]);
    $segmentos = preg_split('/\s*(?:,|;|\/|\by\b)\s*/u', $sinAcentos, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $encontrados = [];

    foreach ($segmentos as $segmento) {
        $seg = trim($segmento);
        if ($seg === '') {
            continue;
        }
        if (preg_match('/^([a-z]+)(?:\s+(?:a|al)\s+|\s*[-–—]\s*)([a-z]+)$/u', $seg, $m)
            && isset($alias[$m[1]], $alias[$m[2]])) {
            $ini = $alias[$m[1]];
            $fin = $alias[$m[2]];
            if ($ini <= $fin) {
                for ($i = $ini; $i <= $fin; $i++) {
                    $encontrados[$i] = true;
                }
            } else {
                for ($offset = 0; $offset < 7; $offset++) {
                    $idx = ($ini + $offset) % 7;
                    $encontrados[$idx] = true;
                    if ($idx === $fin) {
                        break;
                    }
                }
            }
            continue;
        }

        $palabras = preg_split('/[^a-z]+/u', $seg, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($palabras as $pal) {
            if (isset($alias[$pal])) {
                $encontrados[$alias[$pal]] = true;
            }
        }
    }

    if (empty($encontrados)) {
        return [];
    }

    ksort($encontrados);
    $resultado = [];
    foreach (array_keys($encontrados) as $idx) {
        $resultado[] = $catalogo[$idx];
    }
    return $resultado;
}

// Consultar grupo de inglés en 3 estados:
// 1. Ciclo Activo (p.fecha_inicio <= hoy AND p.fecha_fin >= hoy)
// 2. Próximo Ciclo (p.fecha_inicio > hoy)
// 3. Ciclo Finalizado (último curso histórico concluido)
$hoyMexico = (new DateTimeImmutable('now', new DateTimeZone('America/Mexico_City')))->format('Y-m-d');

$sqlGrupoInglesActivo = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                u.telefono AS telefono_docente,
                                ad.dias_semana, ad.hora_inicio, ad.hora_fin
                           FROM asignaciones_alumno aa
                           JOIN grupos g ON g.id_grupo = aa.id_grupo
                           LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                           JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                           LEFT JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo AND ad.id_periodo = p.id_periodo AND ad.estado = 'Activa'
                           LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                          WHERE aa.matricula = :mat
                            AND aa.fecha_fin IS NULL
                            AND g.estado = 'Activo'
                            AND p.estado IN ('Activo', 'Pausado')
                            AND p.fecha_inicio <= :hoy_ini
                            AND p.fecha_fin    >= :hoy_fin
                          ORDER BY aa.fecha_inicio DESC, aa.id_asignacion_alumno DESC
                          LIMIT 1";
$stmtGrupoIngles = $pdo->prepare($sqlGrupoInglesActivo);
$stmtGrupoIngles->execute([
    ':mat'     => $matricula,
    ':hoy_ini' => $hoyMexico,
    ':hoy_fin' => $hoyMexico,
]);
$grupoInglesActual = $stmtGrupoIngles->fetch(PDO::FETCH_ASSOC) ?: null;
$estadoCicloIngles = $grupoInglesActual !== null ? 'activo' : 'ninguno';

if ($grupoInglesActual === null) {
    $sqlGrupoInglesProximo = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                     p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                     p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                     CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                     u.telefono AS telefono_docente,
                                     ad.dias_semana, ad.hora_inicio, ad.hora_fin
                                FROM asignaciones_alumno aa
                                JOIN grupos g ON g.id_grupo = aa.id_grupo
                                LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                                JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                                LEFT JOIN asignaciones_docente ad ON ad.id_grupo = g.id_grupo AND ad.id_periodo = p.id_periodo AND ad.estado = 'Activa'
                                LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                               WHERE aa.matricula = :mat
                                 AND aa.fecha_fin IS NULL
                                 AND g.estado = 'Activo'
                                 AND p.estado IN ('Activo', 'Pausado')
                                 AND p.fecha_inicio > :hoy_fut
                               ORDER BY p.fecha_inicio ASC, aa.id_asignacion_alumno DESC
                               LIMIT 1";
    $stmtGrupoProximo = $pdo->prepare($sqlGrupoInglesProximo);
    $stmtGrupoProximo->execute([
        ':mat'     => $matricula,
        ':hoy_fut' => $hoyMexico,
    ]);
    $grupoInglesActual = $stmtGrupoProximo->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($grupoInglesActual !== null) {
        $estadoCicloIngles = 'proximo';
    }
}

if ($grupoInglesActual === null) {
    $sqlGrupoInglesHistorico = "SELECT g.nombre_grupo, COALESCE(n.nombre_level, 'Inglés') AS nombre_level,
                                       p.nombre AS nombre_periodo, p.estado AS estado_periodo,
                                       p.fecha_inicio AS periodo_inicio, p.fecha_fin AS periodo_fin,
                                       CONCAT(u.nombre, ' ', u.apellido_paterno, IFNULL(CONCAT(' ', u.apellido_materno), '')) AS nombre_docente,
                                       u.telefono AS telefono_docente,
                                       ad.id_asignacion_docente, ad.dias_semana, ad.hora_inicio, ad.hora_fin
                                  FROM asignaciones_alumno aa
                                  JOIN grupos g ON g.id_grupo = aa.id_grupo
                                  LEFT JOIN niveles n ON n.id_nivel = g.id_nivel
                                  JOIN periodos_escolares p ON p.id_periodo = aa.id_periodo
                                  LEFT JOIN asignaciones_docente ad
                                    ON ad.id_asignacion_docente = (
                                        SELECT ad2.id_asignacion_docente
                                          FROM asignaciones_docente ad2
                                         WHERE ad2.id_grupo = g.id_grupo
                                           AND ad2.id_periodo = p.id_periodo
                                         ORDER BY (ad2.estado = 'Activa') DESC, ad2.id_asignacion_docente DESC
                                         LIMIT 1
                                    )
                                  LEFT JOIN usuarios u ON u.numero_identificador = ad.numero_docente AND u.id_rol = 2
                                 WHERE aa.matricula = :mat
                                 ORDER BY p.fecha_fin DESC, aa.id_asignacion_alumno DESC
                                 LIMIT 1";
    $stmtGrupoHistorico = $pdo->prepare($sqlGrupoInglesHistorico);
    $stmtGrupoHistorico->execute([':mat' => $matricula]);
    $grupoInglesActual = $stmtGrupoHistorico->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($grupoInglesActual !== null) {
        $estadoCicloIngles = 'finalizado';
    }
}

/**
 * Calcula el promedio final de un ciclo finalizado usando la misma lógica
 * y tablas de calificaciones PLE que `Acta::construir()`:
 * promedia las unidades activas completas (ponderación total == 100%)
 * y retorna null si no existen calificaciones registradas para el alumno.
 *
 * @return array{promedio: float, aprobado: bool}|null
 */
function obtenerPromedioCicloFinalizadoAlumno(PDO $pdo, int $idAsignacionDocente, string $matricula): ?array
{
    if ($idAsignacionDocente <= 0 || trim($matricula) === '') {
        return null;
    }

    try {
        $sqlUnidades = "
            SELECT t.tema_id,
                   (
                       SELECT COALESCE(SUM(ta.ponderacion), 0)
                         FROM actividades ta
                        WHERE ta.tema_id = t.tema_id
                          AND ta.activo = 1
                   ) AS total_ponderacion,
                   a.actividad_id,
                   a.ponderacion
              FROM temas t
              LEFT JOIN actividades a
                ON a.tema_id = t.tema_id
               AND a.activo = 1
             WHERE t.id_asignacion_docente = :curso_id
               AND t.activo = 1
             ORDER BY t.orden ASC, t.tema_id ASC, a.actividad_id ASC
        ";
        $stmtUnidades = $pdo->prepare($sqlUnidades);
        $stmtUnidades->execute([':curso_id' => $idAsignacionDocente]);

        $unidades = [];
        foreach ($stmtUnidades->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $temaId           = (int) $fila['tema_id'];
            $totalPonderacion = round((float) ($fila['total_ponderacion'] ?? 0), 2);
            if (!isset($unidades[$temaId])) {
                $unidades[$temaId] = [
                    'completa'    => abs($totalPonderacion - 100.0) < 0.001,
                    'actividades' => [],
                ];
            }
            if (!empty($fila['actividad_id'])) {
                $unidades[$temaId]['actividades'][] = [
                    'actividad_id' => (int) $fila['actividad_id'],
                    'ponderacion'  => (float) $fila['ponderacion'],
                ];
            }
        }

        $sqlNotas = "
            SELECT e.actividad_id, c.nota
              FROM calificaciones c
              INNER JOIN entregas e
                 ON e.entrega_id = c.entrega_id
                AND e.activo = 1
              INNER JOIN actividades a
                 ON a.actividad_id = e.actividad_id
                AND a.activo = 1
              INNER JOIN temas t
                 ON t.tema_id = a.tema_id
                AND t.activo = 1
             WHERE c.activo = 1
               AND e.matricula = :mat
               AND t.id_asignacion_docente = :curso_id
        ";
        $stmtNotas = $pdo->prepare($sqlNotas);
        $stmtNotas->execute([
            ':mat'      => $matricula,
            ':curso_id' => $idAsignacionDocente,
        ]);

        $notasAlumno = [];
        foreach ($stmtNotas->fetchAll(PDO::FETCH_ASSOC) as $filaNota) {
            $notasAlumno[(int) $filaNota['actividad_id']] = (float) $filaNota['nota'];
        }

        if (empty($notasAlumno)) {
            $sqlTieneNotasGrupo = "
                SELECT 1
                  FROM calificaciones c
                  INNER JOIN entregas e
                     ON e.entrega_id = c.entrega_id
                    AND e.activo = 1
                  INNER JOIN actividades a
                     ON a.actividad_id = e.actividad_id
                    AND a.activo = 1
                  INNER JOIN temas t
                     ON t.tema_id = a.tema_id
                    AND t.activo = 1
                 WHERE c.activo = 1
                   AND t.id_asignacion_docente = :curso_id
                 LIMIT 1
            ";
            $stmtTieneNotas = $pdo->prepare($sqlTieneNotasGrupo);
            $stmtTieneNotas->execute([':curso_id' => $idAsignacionDocente]);
            if (!$stmtTieneNotas->fetchColumn()) {
                return null;
            }
        }

        $totalUnidadesValidas  = 0;
        $sumaPromediosUnidades = 0.0;
        foreach ($unidades as $unidad) {
            if (empty($unidad['completa'])) {
                continue;
            }
            $totalUnidadesValidas++;
            $promedioUnidad = 0.0;
            foreach ($unidad['actividades'] as $act) {
                $idAct       = (int) $act['actividad_id'];
                $ponderacion = (float) $act['ponderacion'];
                $nota        = isset($notasAlumno[$idAct]) ? (float) $notasAlumno[$idAct] : 0.0;
                $promedioUnidad += $nota * ($ponderacion / 100.0);
            }
            $sumaPromediosUnidades += $promedioUnidad;
        }

        if ($totalUnidadesValidas === 0) {
            return null;
        }

        $promedioFinal = round($sumaPromediosUnidades / $totalUnidadesValidas, 2);
        return [
            'promedio' => $promedioFinal,
            'aprobado' => $promedioFinal >= 70.0,
        ];
    } catch (Throwable $e) {
        return null;
    }
}

$resumenPromedioFinalizado = ($estadoCicloIngles === 'finalizado' && $grupoInglesActual !== null)
    ? obtenerPromedioCicloFinalizadoAlumno($pdo, (int) ($grupoInglesActual['id_asignacion_docente'] ?? 0), $matricula)
    : null;

$nombreGrupoInglesRaw = $grupoInglesActual !== null ? trim((string) ($grupoInglesActual['nombre_grupo'] ?? '')) : '';
$nivelInglesPrefijo  = $grupoInglesActual !== null ? trim((string) ($grupoInglesActual['nombre_level'] ?? '')) : '';
if ($nivelInglesPrefijo !== '' && mb_stripos($nombreGrupoInglesRaw, $nivelInglesPrefijo, 0, 'UTF-8') === 0) {
    $recortadoIngles = trim(mb_substr($nombreGrupoInglesRaw, mb_strlen($nivelInglesPrefijo, 'UTF-8'), null, 'UTF-8'));
    if ($recortadoIngles !== '') {
        $nombreGrupoInglesRaw = $recortadoIngles;
    }
}
$etiquetaGrupoIngles = $grupoInglesActual !== null
    ? (formatearNombreGrupo($nombreGrupoInglesRaw) ?: 'Grupo')
    : '';

if ($estadoCicloIngles === 'activo') {
    $metricasAlumno = obtenerMetricasAlumno($pdo, $matricula);
} else {
    $metricasAlumno = [
        'total_sesiones' => 0,
        'asistencias'    => 0,
        'retardos'       => 0,
        'faltas'         => 0,
        'permisos'       => 0,
        'presentes'      => 0,
        'porcentaje'     => 0,
    ];
}
$claseActiva = obtenerPaseListaAlumno($pdo, $matricula);
$porcentajeAsistencia = $metricasAlumno['porcentaje'];
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Información | Portal Estudiantil</title>
  <script>
    (function () {
      try {
        var key = 'asistencia_qr_tema_r3_u' + encodeURIComponent(<?= json_encode($matricula) ?>);
        window.ASISTENCIA_QR_TEMA_KEY = key;
        document.documentElement.setAttribute('data-theme', localStorage.getItem(key) === 'oscuro' ? 'oscuro' : 'claro');
      } catch (e) {}
    })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/estudiante/panel_estudiante.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/estudiante/panel_estudiante.css') ?>">
  <link rel="stylesheet" href="../assets/css/compartido/mobile.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/compartido/mobile.css') ?>">
  <link rel="stylesheet" href="../assets/css/estudiante/asistencia.css?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/css/estudiante/asistencia.css') ?>">
</head>

<body class="portal-estudiante">

  <div class="student-portal-wrapper">
    <?= renderizarContenedorNotificaciones() ?>

    <!-- Menú de Navegación del Portal Estudiantil -->
    <?php require_once __DIR__ . '/menu.php'; ?>

    <!-- 1. Banner Institucional con Bienvenida Integrada (Blanco y Verde ITSJC) -->
    <header class="student-hero-banner" aria-label="Bienvenida al portal del estudiante">
      <div class="student-hero-bg-image" style="background-image: url('../assets/img/logo/edificio.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/edificio.webp'), ENT_QUOTES, 'UTF-8') ?>');" aria-hidden="true"></div>

      <!-- Lado Izquierdo: Logotipo ITSJC y Bienvenida -->
      <div class="student-hero-brand">
        <div class="student-hero-crest" aria-hidden="true">
          <img src="../assets/img/logo/logo_tec.webp?v=<?= htmlspecialchars(obtenerVersionRecurso(__DIR__ . '/../assets/img/logo/logo_tec.webp'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo del Instituto Tecnológico Superior de Jesús Carranza" width="50" height="50">
        </div>
        <div class="student-hero-headings">
          <h2>Bienvenido al Panel del Estudiante</h2>
          <p>Consulta tus datos escolares, nivel de inglés y registra tu asistencia en tus clases.</p>
        </div>
      </div>
    </header>

    <!-- Alerta en vivo si hay un pase de lista activo en este momento -->
    <?php if ($claseActiva !== null): ?>
      <?php $etiquetaGrupoAlerta = formatearNombreGrupo((string) ($claseActiva['nombre_grupo'] ?? '')) ?: 'Grupo'; ?>
      <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem; padding: 1rem 1.35rem; border-radius: 16px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.45); box-shadow: var(--student-shadow-sm);">
        <div style="display: flex; align-items: center; gap: 0.75rem;">
          <span style="display: inline-block; width: 12px; height: 12px; border-radius: 50%; background: #10b981; box-shadow: 0 0 10px #10b981;" aria-hidden="true"></span>
          <div>
            <strong style="color: var(--student-primary); font-size: 0.98rem;">¡Pase de lista abierto en tu clase!</strong>
            <div style="color: var(--student-text-muted); font-size: 0.84rem; margin-top: 0.15rem;">
              <strong><?= htmlspecialchars($etiquetaGrupoAlerta, ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars((string) $claseActiva['nombre_level'], ENT_QUOTES, 'UTF-8') ?>) — Docente: <?= htmlspecialchars((string) $claseActiva['nombre_docente'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>
        <a href="asistencia/index.php" class="student-nav-link active" style="min-height: 40px; padding: 0.5rem 1.1rem; border-radius: 10px;">
          <span>Registrar Asistencia Ahora</span>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
        </a>
      </div>
    <?php endif; ?>

    <!-- 3. Resumen de Desempeño y Asistencia -->
    <section class="student-info-card" aria-label="Resumen de asistencia del estudiante">
      <div class="student-info-card-header">
        <div class="student-info-card-title">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
            <polyline points="22 4 12 14.01 9 11.01"></polyline>
          </svg>
          <span>Resumen de Asistencia en el Periodo</span>
        </div>
      </div>

      <div class="student-metrics-banner">
        <div class="student-metric-pill is-asistencia">
          <span class="lbl">Asistencias</span>
          <span class="val"><?= (int) $metricasAlumno['asistencias'] ?></span>
        </div>
        <div class="student-metric-pill is-falta">
          <span class="lbl">Faltas</span>
          <span class="val"><?= (int) $metricasAlumno['faltas'] ?></span>
        </div>
        <div class="student-metric-pill is-permiso">
          <span class="lbl">Permisos</span>
          <span class="val"><?= (int) $metricasAlumno['permisos'] ?></span>
        </div>
        <div class="student-metric-pill is-porcentaje">
          <span class="lbl">% Asistencia</span>
          <span class="val"><?= (int) $porcentajeAsistencia ?>%</span>
        </div>
      </div>
    </section>

    <!-- 4. Grids de Información del Alumno -->
    <div class="student-dashboard-grid" id="infoAcademica">
      <!-- Tarjeta: Datos Personales y de Contacto -->
      <section class="student-info-card" aria-labelledby="tituloDatosPersonales">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloDatosPersonales">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
            <span>Datos Personales</span>
          </h3>
          <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.78rem; font-weight: 700; color: #10b981; background: rgba(16, 185, 129, 0.12); padding: 0.2rem 0.6rem; border-radius: 99px; border: 1px solid rgba(16, 185, 129, 0.35);">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: #10b981;"></span>
            Activo
          </span>
        </div>

        <form action="subir_foto.php" method="POST" enctype="multipart/form-data" id="formSubirFotoAlumno" hidden>
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="accion" value="subir">
          <input type="file" name="foto_perfil" id="inputFotoPerfilAlumno" accept="image/jpeg,image/png,image/webp">
        </form>

        <div class="student-info-rows">
          <div class="student-info-row">
            <span class="student-info-label">Matrícula institucional</span>
            <span class="student-info-value font-mono"><?= htmlspecialchars((string) $alumnoActual['matricula'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Nombre completo</span>
            <span class="student-info-value"><?= htmlspecialchars($nombreCompleto, ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Correo institucional</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['correo_institucional'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Teléfono de contacto</span>
            <span class="student-info-value"><?= !empty($alumnoActual['telefono']) ? htmlspecialchars((string) $alumnoActual['telefono'], ENT_QUOTES, 'UTF-8') : 'No registrado' ?></span>
          </div>
          <div class="student-info-row" style="border-top: 1px dashed var(--student-border); padding-top: 0.75rem; margin-top: 0.35rem;">
            <span class="student-info-label">Seguridad</span>
            <a href="cambiar_contrasena.php" class="btn-back-link student-nav-link" style="min-height: 36px; padding: 0.45rem 0.95rem; font-size: 0.84rem; border: 1.5px solid var(--student-primary); border-radius: 10px; background: var(--student-accent-light); color: var(--student-primary); font-weight: 600;">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
              </svg>
              <span>Cambiar contraseña</span>
            </a>
          </div>
        </div>
      </section>

      <!-- Tarjeta: Información Escolar y Carrera -->
      <section class="student-info-card" aria-labelledby="tituloDatosEscolares">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloDatosEscolares">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path>
              <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path>
            </svg>
            <span>Información Escolar</span>
          </h3>
        </div>

        <div class="student-info-rows">
          <div class="student-info-row">
            <span class="student-info-label">Carrera</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['nombre_carrera'] ?? 'Sin asignar'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Semestre actual</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['semestre_actual'], ENT_QUOTES, 'UTF-8') ?>° Semestre</span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Grupo académico</span>
            <span class="student-info-value"><?= htmlspecialchars((string) $alumnoActual['grupo_academico'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <div class="student-info-row">
            <span class="student-info-label">Modalidad</span>
            <span class="student-info-value"><?= htmlspecialchars((string) ($alumnoActual['sede_modalidad'] ?? 'Escolarizado'), ENT_QUOTES, 'UTF-8') ?></span>
          </div>
        </div>
      </section>

      <!-- Tarjeta: Grupo de Inglés (Ciclo Activo / Próximo Ciclo / Ciclo Finalizado) -->
      <?php
      $tituloTarjetaGrupoIngles = match ($estadoCicloIngles) {
          'proximo'    => 'Grupo de Inglés — Próximo Ciclo',
          'finalizado' => 'Grupo de Inglés — Ciclo Finalizado',
          default      => 'Grupo de Inglés — Ciclo Activo',
      };
      $etiquetaFilaGrupoNivel = match ($estadoCicloIngles) {
          'proximo'    => 'Grupo y Nivel Asignado',
          'finalizado' => 'Último Grupo y Nivel Cursado',
          default      => 'Grupo y Nivel',
      };
      $fechaInicioProximoFmt = '';
      if ($estadoCicloIngles === 'proximo' && !empty($grupoInglesActual['periodo_inicio'])) {
          $rawIni = (string) $grupoInglesActual['periodo_inicio'];
          $fechaInicioProximoFmt = strlen($rawIni) >= 10
              ? substr($rawIni, 8, 2) . '/' . substr($rawIni, 5, 2) . '/' . substr($rawIni, 0, 4)
              : $rawIni;
      }
      ?>
      <section class="student-info-card" aria-labelledby="tituloGrupoIngles" style="grid-column: 1 / -1;">
        <div class="student-info-card-header">
          <h3 class="student-info-card-title" id="tituloGrupoIngles">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="2" y1="12" x2="22" y2="12"></line>
              <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path>
            </svg>
            <span><?= htmlspecialchars($tituloTarjetaGrupoIngles, ENT_QUOTES, 'UTF-8') ?></span>
          </h3>
          <?php if ($grupoInglesActual): ?>
            <?php if ($estadoCicloIngles === 'activo'): ?>
              <span style="font-size: 0.8rem; font-weight: 700; color: var(--student-primary, #0284c7); background: var(--student-accent-light, rgba(2, 132, 199, 0.1)); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid var(--student-border-accent, rgba(2, 132, 199, 0.3));">
                <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?>
              </span>
            <?php elseif ($estadoCicloIngles === 'proximo'): ?>
              <span style="font-size: 0.78rem; font-weight: 700; color: var(--student-primary, #0284c7); background: var(--student-accent-light, rgba(2, 132, 199, 0.1)); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid var(--student-border-accent, rgba(2, 132, 199, 0.3));">
                <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?><?= $fechaInicioProximoFmt !== '' ? ' · Inicia el ' . htmlspecialchars($fechaInicioProximoFmt, ENT_QUOTES, 'UTF-8') : '' ?>
              </span>
            <?php else: ?>
              <span style="font-size: 0.78rem; font-weight: 700; color: var(--student-text-muted, #64748b); background: rgba(148, 163, 184, 0.14); padding: 0.2rem 0.65rem; border-radius: 99px; border: 1px solid rgba(148, 163, 184, 0.32);">
                Último periodo: <?= htmlspecialchars((string) $grupoInglesActual['nombre_periodo'], ENT_QUOTES, 'UTF-8') ?> (Concluido)
              </span>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <?php if ($grupoInglesActual): ?>
          <div class="student-english-grid">
            <div class="student-english-item">
              <span class="student-english-label"><?= htmlspecialchars($etiquetaFilaGrupoNivel, ENT_QUOTES, 'UTF-8') ?></span>
              <span class="student-english-value is-primary">
                <?= htmlspecialchars($etiquetaGrupoIngles, ENT_QUOTES, 'UTF-8') ?>
                <span class="student-english-level">(<?= htmlspecialchars((string) $grupoInglesActual['nombre_level'], ENT_QUOTES, 'UTF-8') ?>)</span>
              </span>
            </div>
            <div class="student-english-item">
              <span class="student-english-label">Docente titular</span>
              <span class="student-english-value"><?= !empty($grupoInglesActual['nombre_docente']) ? htmlspecialchars((string) $grupoInglesActual['nombre_docente'], ENT_QUOTES, 'UTF-8') : 'Asignado' ?></span>
              <?php if (!empty($grupoInglesActual['telefono_docente'])): ?>
                <span style="display: block; margin-top: 0.2rem; font-size: 0.85rem; color: var(--student-text-muted, #64748b); font-weight: 500;">
                  Tel: <?= htmlspecialchars((string) $grupoInglesActual['telefono_docente'], ENT_QUOTES, 'UTF-8') ?>
                </span>
              <?php endif; ?>
            </div>
            <?php if ($estadoCicloIngles === 'finalizado'): ?>
              <div class="student-english-item">
                <span class="student-english-label">Promedio Obtenido</span>
                <?php if ($resumenPromedioFinalizado !== null): ?>
                  <?php
                    $promedioFormateado = rtrim(rtrim(number_format((float) $resumenPromedioFinalizado['promedio'], 2, '.', ''), '0'), '.');
                    $esAprobadoCiclo    = !empty($resumenPromedioFinalizado['aprobado']);
                  ?>
                  <div class="student-grade-box">
                    <span class="student-grade-value"><?= htmlspecialchars($promedioFormateado, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="student-grade-scale">/ 100</span>
                    <span class="student-grade-badge <?= $esAprobadoCiclo ? 'is-aprobado' : 'is-reprobado' ?>">
                      <?= $esAprobadoCiclo ? 'Aprobado' : 'Reprobado' ?>
                    </span>
                  </div>
                <?php else: ?>
                  <span class="student-schedule-empty">Sin calificaciones registradas</span>
                <?php endif; ?>
              </div>
            <?php else: ?>
              <?php
                $diasClaseRaw       = trim((string) ($grupoInglesActual['dias_semana'] ?? ''));
                $horaInicioClase    = trim((string) ($grupoInglesActual['hora_inicio'] ?? ''));
                $horaFinClase       = trim((string) ($grupoInglesActual['hora_fin'] ?? ''));
                $tieneHorarioClases = ($horaInicioClase !== '' && $horaFinClase !== '');
                $diasBadges         = $diasClaseRaw !== '' ? parsearDiasClaseBadges($diasClaseRaw) : [];
              ?>
              <div class="student-english-item">
                <span class="student-english-label">Días y Horario de Clases</span>
                <?php if ($diasClaseRaw === '' && !$tieneHorarioClases): ?>
                  <span class="student-schedule-empty">Horario no establecido</span>
                <?php else: ?>
                  <div class="student-schedule-box">
                    <?php if (!empty($diasBadges)): ?>
                      <div class="student-days-pills" aria-label="Días de clase">
                        <?php foreach ($diasBadges as $diaItem): ?>
                          <span class="student-day-pill" title="<?= htmlspecialchars($diaItem['nombre'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($diaItem['abbr'], ENT_QUOTES, 'UTF-8') ?>
                          </span>
                        <?php endforeach; ?>
                      </div>
                    <?php elseif ($diasClaseRaw !== ''): ?>
                      <span class="student-english-value"><?= htmlspecialchars($diasClaseRaw, ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>

                    <?php if ($tieneHorarioClases): ?>
                      <span class="student-schedule-time">
                        <?= htmlspecialchars(substr($horaInicioClase, 0, 5) . ' – ' . substr($horaFinClase, 0, 5) . ' hrs', ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    <?php else: ?>
                      <span class="student-schedule-pending">Hora por definir</span>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div style="padding: 1.5rem 1rem; text-align: center; color: var(--student-text-muted); font-size: 0.88rem;">
            No tienes cursos de inglés registrados en el sistema. Contacta a la Coordinación de Lenguas Extranjeras si requieres inscripción.
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>

  <script src="../assets/js/compartido/mensajes_efimeros.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/compartido/mensajes_efimeros.js') ?>"></script>
  <script src="../assets/js/estudiante/aviso_pase_lista.js?v=<?= obtenerVersionRecurso(__DIR__ . '/../assets/js/estudiante/aviso_pase_lista.js') ?>"></script>
  <script>
    (function () {
      const input = document.getElementById('inputFotoPerfilAlumno');
      const formFoto = document.getElementById('formSubirFotoAlumno');
      if (!input || !formFoto) return;

      const tiposPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
      input.addEventListener('change', function () {
        const file = input.files && input.files[0];
        if (!file) return;
        if (!tiposPermitidos.includes(file.type)) {
          input.value = '';
          alert('Formato no válido. Selecciona una imagen JPG, PNG o WEBP.');
          return;
        }
        formFoto.submit();
      });
    })();
  </script>
</body>

</html>

