<?php
/**
 * ASISTENCIA QR - Módulo de Grupos
 * Archivo: CrudGrupos.php
 * Responsabilidad: Procesamiento de operaciones de modificación (crear, editar, activar/desactivar) con PDO y CSRF.
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasGrupos.php';

const CSRF_CLAVE_GRUPOS = 'csrf_token_grupos';

/**
 * Genera o recupera el token CSRF para el módulo de grupos.
 */
function obtenerCsrfTokenGrupos(): string
{
    if (empty($_SESSION[CSRF_CLAVE_GRUPOS]) || !is_string($_SESSION[CSRF_CLAVE_GRUPOS])) {
        $_SESSION[CSRF_CLAVE_GRUPOS] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION[CSRF_CLAVE_GRUPOS];
}

/**
 * Valida el token CSRF recibido en la petición.
 */
function validarCsrfTokenGrupos(?string $tokenRecibido): bool
{
    $tokenSesion = $_SESSION[CSRF_CLAVE_GRUPOS] ?? '';
    if (!is_string($tokenSesion) || $tokenSesion === '' || !is_string($tokenRecibido) || $tokenRecibido === '') {
        return false;
    }
    return hash_equals($tokenSesion, $tokenRecibido);
}

/**
 * Normaliza el nombre del grupo asegurando que integre el código del nivel sin duplicarlo.
 *
 * Ejemplos:
 *   - Nivel "A1-2" + Entrada "REPITE"     -> "A1-2REPITE"
 *   - Nivel "A1-3" + Entrada "A"          -> "A1-3A"
 *   - Nivel "B1-2" + Entrada "Grupo B"    -> "B1-2Grupo B"
 *   - Nivel "A1-2" + Entrada "A1-2REPITE" -> "A1-2REPITE" (no duplica prefijo)
 */
function normalizarNombreGrupoConNivel(string $codigoNivel, string $nombreInput): string
{
    $codigo = trim($codigoNivel);
    $nombre = trim($nombreInput);

    if ($codigo === '' || $nombre === '') {
        return $nombre;
    }

    // Si ya comienza con el código del nivel (insensible a mayúsculas/minúsculas)
    if (stripos($nombre, $codigo) === 0) {
        return $nombre;
    }

    // Concatenar el prefijo del nivel institucional sin espacios
    return $codigo . $nombre;
}

/**
 * Procesa el registro de un nuevo grupo en la base de datos.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{errores: array, exito: ?string, valores: array, nombre_final?: string}
 */
function procesarCreacionGrupo(PDO $pdo): array
{
    $errores = [];
    $exito = null;
    $valores = [
        'id_nivel'     => '',
        'nombre_grupo' => '',
    ];

    if (!validarCsrfTokenGrupos($_POST['csrf_token'] ?? null)) {
        $errores[] = 'Token de seguridad inválido o expirado. Por favor, recargue la página e inténtelo de nuevo.';
        return ['errores' => $errores, 'exito' => $exito, 'valores' => $valores];
    }

    $idNivel = (int) ($_POST['id_nivel'] ?? 0);
    $nombreGrupo = trim((string) ($_POST['nombre_grupo'] ?? ''));

    $valores['id_nivel'] = (string) $idNivel;
    $valores['nombre_grupo'] = $nombreGrupo;

    // 1. Validar selección de nivel
    $nivelExiste = null;
    if ($idNivel <= 0) {
        $errores[] = 'Debe seleccionar un nivel académico válido.';
    } else {
        $stmtNivel = $pdo->prepare('SELECT id_nivel, nombre_level, estado FROM niveles WHERE id_nivel = :id LIMIT 1');
        $stmtNivel->execute([':id' => $idNivel]);
        $nivelExiste = $stmtNivel->fetch(PDO::FETCH_ASSOC);
        if (!$nivelExiste) {
            $errores[] = 'El nivel seleccionado no existe en el sistema.';
        }
    }

    // 2. Validar entrada base del nombre del grupo
    if ($nombreGrupo === '') {
        $errores[] = 'El nombre del grupo es obligatorio.';
    }

    // Normalizar integrando el código del nivel institucional
    $nombreFinal = $nombreGrupo;
    if ($nivelExiste && !empty($nivelExiste['nombre_level']) && $nombreGrupo !== '') {
        $nombreFinal = normalizarNombreGrupoConNivel((string) $nivelExiste['nombre_level'], $nombreGrupo);
    }

    if (empty($errores)) {
        if (mb_strlen($nombreFinal, 'UTF-8') > 30) {
            $errores[] = 'El identificador final del grupo no puede exceder los 30 caracteres (actual: ' . mb_strlen($nombreFinal, 'UTF-8') . ').';
        }
    }

    // 3. Validar unicidad (no permitir duplicados dentro del MISMO nivel)
    if (empty($errores)) {
        if (existeNombreGrupoEnNivel($pdo, $idNivel, $nombreFinal)) {
            $nombreNivel = $nivelExiste['nombre_level'] ?? ('ID ' . $idNivel);
            $errores[] = "Ya existe un grupo registrado con el nombre «" . htmlspecialchars($nombreFinal, ENT_QUOTES, 'UTF-8') . "» dentro del nivel {$nombreNivel}.";
        }
    }

    // 4. Inserción segura con PDO
    if (empty($errores)) {
        try {
            $stmt = $pdo->prepare('
                INSERT INTO grupos (id_nivel, nombre_grupo, estado)
                VALUES (:id_nivel, :nombre_grupo, "Activo")
            ');
            $stmt->execute([
                ':id_nivel'     => $idNivel,
                ':nombre_grupo' => $nombreFinal,
            ]);

            $exito = "Se ha creado correctamente el grupo {$nombreFinal}.";
            // Limpiar valores del formulario tras éxito
            $valores = ['id_nivel' => '', 'nombre_grupo' => ''];
        } catch (PDOException $e) {
            error_log('[BD Error] Error al crear grupo: ' . $e->getMessage());
            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if ($sqlState === '23000' || $driverCode === 1062) {
                $errores[] = 'No se pudo guardar: ya existe un grupo con ese nombre en el nivel seleccionado.';
            } else {
                $errores[] = 'Ocurrió un error inesperado en la base de datos al registrar el grupo. Intente nuevamente.';
            }
        }
    }

    return ['errores' => $errores, 'exito' => $exito, 'valores' => $valores, 'nombre_final' => $nombreFinal];
}

/**
 * Procesa la edición de un grupo existente.
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{tipo: string, texto: string, nombre: string} Resultado de la operación.
 */
function procesarEdicionGrupo(PDO $pdo): array
{
    if (!validarCsrfTokenGrupos($_POST['csrf_token'] ?? null)) {
        return ['tipo' => 'error', 'texto' => 'Token de seguridad inválido o expirado. Por favor, intente nuevamente.', 'nombre' => ''];
    }

    $idGrupo = (int) ($_POST['id_grupo'] ?? 0);
    $idNivel = (int) ($_POST['id_nivel'] ?? 0);
    $nombreGrupo = trim((string) ($_POST['nombre_grupo'] ?? ''));

    if ($idGrupo <= 0) {
        return ['tipo' => 'error', 'texto' => 'Identificador de grupo inválido.', 'nombre' => ''];
    }

    $grupoActual = obtenerGrupoPorId($pdo, $idGrupo);
    if (!$grupoActual) {
        return ['tipo' => 'error', 'texto' => 'El grupo que intenta editar no existe o fue eliminado.', 'nombre' => ''];
    }

    if ($idNivel <= 0) {
        return ['tipo' => 'error', 'texto' => 'Debe seleccionar un nivel académico válido.', 'nombre' => ''];
    }

    $stmtNivel = $pdo->prepare('SELECT id_nivel, nombre_level FROM niveles WHERE id_nivel = :id LIMIT 1');
    $stmtNivel->execute([':id' => $idNivel]);
    $nivelExiste = $stmtNivel->fetch(PDO::FETCH_ASSOC);
    if (!$nivelExiste) {
        return ['tipo' => 'error', 'texto' => 'El nivel seleccionado no existe.', 'nombre' => ''];
    }

    if ($nombreGrupo === '') {
        return ['tipo' => 'error', 'texto' => 'El nombre del grupo no puede estar vacío.', 'nombre' => ''];
    }

    // Normalizar integrando el código del nivel institucional
    $nombreFinal = normalizarNombreGrupoConNivel((string) $nivelExiste['nombre_level'], $nombreGrupo);

    if (mb_strlen($nombreFinal, 'UTF-8') > 30) {
        return ['tipo' => 'error', 'texto' => 'El identificador final del grupo no puede superar los 30 caracteres (actual: ' . mb_strlen($nombreFinal, 'UTF-8') . ').', 'nombre' => $nombreFinal];
    }

    // Comprobar duplicados excluyendo el propio id_grupo
    if (existeNombreGrupoEnNivel($pdo, $idNivel, $nombreFinal, $idGrupo)) {
        $nombreNivel = $nivelExiste['nombre_level'] ?? ('ID ' . $idNivel);
        return [
            'tipo'  => 'error',
            'texto' => "Ya existe otro grupo con el nombre «" . htmlspecialchars($nombreFinal, ENT_QUOTES, 'UTF-8') . "» en el nivel {$nombreNivel}.",
            'nombre' => $nombreFinal,
        ];
    }

    try {
        $stmt = $pdo->prepare('
            UPDATE grupos
               SET id_nivel = :id_nivel,
                   nombre_grupo = :nombre_grupo
             WHERE id_grupo = :id_grupo
        ');
        $stmt->execute([
            ':id_nivel'     => $idNivel,
            ':nombre_grupo' => $nombreFinal,
            ':id_grupo'     => $idGrupo,
        ]);

        return [
            'tipo'   => 'exito',
            'texto'  => "Se ha actualizado correctamente el grupo {$nombreFinal}.",
            'nombre' => $nombreFinal,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error al editar grupo: ' . $e->getMessage());
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($sqlState === '23000' || $driverCode === 1062) {
            return ['tipo' => 'error', 'texto' => 'Conflicto de unicidad: ya existe un grupo con ese nombre en el nivel seleccionado.', 'nombre' => $nombreFinal];
        }
        return ['tipo' => 'error', 'texto' => 'Ocurrió un error al actualizar el grupo en la base de datos.', 'nombre' => $nombreFinal];
    }
}

/**
 * Procesa la activación o desactivación de un grupo (soft-toggle).
 *
 * @param PDO $pdo Instancia de conexión PDO.
 * @return array{tipo: string, texto: string, accion: string, nombre: string}
 */
function procesarToggleEstadoGrupo(PDO $pdo): array
{
    if (!validarCsrfTokenGrupos($_POST['csrf_token'] ?? null)) {
        return ['tipo' => 'error', 'texto' => 'Token de seguridad inválido o expirado.', 'accion' => 'error', 'nombre' => ''];
    }

    $idGrupo = (int) ($_POST['id_grupo'] ?? 0);
    if ($idGrupo <= 0) {
        return ['tipo' => 'error', 'texto' => 'Identificador de grupo no válido.', 'accion' => 'error', 'nombre' => ''];
    }

    $grupo = obtenerGrupoPorId($pdo, $idGrupo);
    if (!$grupo) {
        return ['tipo' => 'error', 'texto' => 'El grupo solicitado no existe.', 'accion' => 'error', 'nombre' => ''];
    }

    $nuevoEstado = ($grupo['estado'] === 'Activo') ? 'Inactivo' : 'Activo';
    $nombreGrupo = (string) $grupo['nombre_grupo'];

    // Comprobar dependencias y bloquear si hay un pase de lista en curso al desactivar
    $notaDependencias = '';
    if ($nuevoEstado === 'Inactivo') {
        $stmtSesionActiva = $pdo->prepare(
            "SELECT 1
               FROM sesiones_asistencia s
               INNER JOIN asignaciones_docente ad ON ad.id_asignacion_docente = s.id_asignacion_docente
              WHERE ad.id_grupo = :id_grupo
                AND s.estado = 'Iniciada'
              LIMIT 1"
        );
        $stmtSesionActiva->execute([':id_grupo' => $idGrupo]);
        if ($stmtSesionActiva->fetchColumn()) {
            return [
                'tipo'   => 'error',
                'texto'  => 'No se puede desactivar este grupo porque tiene un pase de lista en curso.',
                'accion' => 'error',
                'nombre' => $nombreGrupo,
            ];
        }

        $deps = contarDependenciasGrupo($pdo, $idGrupo);
        if ($deps['total'] > 0) {
            $notaDependencias = " (Nota: el grupo conserva {$deps['alumnos']} alumno(s) y {$deps['docentes']} docente(s) asignados en el historial).";
        }
    }

    try {
        $stmt = $pdo->prepare('UPDATE grupos SET estado = :estado WHERE id_grupo = :id');
        $stmt->execute([
            ':estado' => $nuevoEstado,
            ':id'     => $idGrupo,
        ]);

        $accionTxt = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';
        $mensajeTxt = ($nuevoEstado === 'Activo')
            ? "Se ha activado correctamente el grupo {$nombreGrupo}."
            : "Se ha desactivado correctamente el grupo {$nombreGrupo}.{$notaDependencias}";

        return [
            'tipo'   => 'exito',
            'texto'  => $mensajeTxt,
            'accion' => $accionTxt,
            'nombre' => $nombreGrupo,
        ];
    } catch (PDOException $e) {
        error_log('[BD Error] Error al cambiar estado de grupo: ' . $e->getMessage());
        return ['tipo' => 'error', 'texto' => 'No fue posible cambiar el estado del grupo debido a un error del servidor.', 'accion' => 'error', 'nombre' => $nombreGrupo];
    }
}
