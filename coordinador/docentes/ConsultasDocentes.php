<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ConsultasDocentes.php
 * Responsabilidad: Consultas y operaciones de lectura a la base de datos para el módulo de docentes.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

/**
 * Verifica la existencia del rol docente en la base de datos.
 */
function verificarRolDocente(PDO $pdo): array
{
    $rolDocente = [
        'disponible' => false,
        'nombre' => NOMBRE_ROL_DOCENTE,
    ];

    try {
        $stmtRol = $pdo->prepare('SELECT id_rol, nombre FROM roles WHERE id_rol = :id LIMIT 1');
        $stmtRol->execute([':id' => ID_ROL_DOCENTE]);
        $filaRol = $stmtRol->fetch();

        if ($filaRol !== false) {
            $rolDocente['disponible'] = true;
            if (!empty($filaRol['nombre'])) {
                $rolDocente['nombre'] = (string) $filaRol['nombre'];
            }
        }
    } catch (PDOException $e) {
        error_log('[AltaDocentes] Error al consultar rol: ' . $e->getMessage());
        $rolDocente['disponible'] = false;
    }

    return $rolDocente;
}

/**
 * Obtiene el nombre de la base de datos activa.
 */
function obtenerNombreBaseDatos(PDO $pdo): string
{
    try {
        $stmtDb = $pdo->query('SELECT DATABASE() AS db_actual');
        $filaDb = $stmtDb ? $stmtDb->fetch(PDO::FETCH_ASSOC) : null;
        return ($filaDb && !empty($filaDb['db_actual'])) ? (string) $filaDb['db_actual'] : 'asistencia_qr';
    } catch (Throwable $e) {
        return 'asistencia_qr';
    }
}

/**
 * Obtiene docentes por búsqueda y estado mediante una consulta reutilizable.
 *
 * @param string $busqueda Texto para clave, nombre, apellidos, correo o teléfono.
 * @param string $filtroEstado Estado permitido: Activo, Inactivo o vacío.
 */
/**
 * Cuenta los docentes existentes según filtros de búsqueda y estado.
 */
function contarDocentes(PDO $pdo, string $busqueda = '', string $filtroEstado = ''): int
{
    $sql = 'SELECT COUNT(*) FROM usuarios WHERE id_rol = :id_rol';
    $parametros = [':id_rol' => ID_ROL_DOCENTE];

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $sql .= ' AND (numero_identificador LIKE :busqueda_numero
                   OR nombre LIKE :busqueda_nombre
                   OR apellido_paterno LIKE :busqueda_paterno
                   OR apellido_materno LIKE :busqueda_materno
                   OR correo_institucional LIKE :busqueda_correo
                   OR telefono LIKE :busqueda_telefono
                   OR CONCAT_WS(" ", nombre, apellido_paterno, apellido_materno) LIKE :busqueda_completa)';
        $patron = '%' . $busqueda . '%';
        $parametros[':busqueda_numero'] = $patron;
        $parametros[':busqueda_nombre'] = $patron;
        $parametros[':busqueda_paterno'] = $patron;
        $parametros[':busqueda_materno'] = $patron;
        $parametros[':busqueda_correo'] = $patron;
        $parametros[':busqueda_telefono'] = $patron;
        $parametros[':busqueda_completa'] = $patron;
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND estado = :estado';
        $parametros[':estado'] = $filtroEstado;
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametros);
        return (int) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('[ConsultasDocentes] Error al contar docentes: ' . $e->getMessage());
        return 0;
    }
}

function obtenerDocentes(PDO $pdo, string $busqueda = '', string $filtroEstado = '', ?int $limite = null, int $desplazamiento = 0): array
{
    $sql = 'SELECT numero_identificador AS numero_docente, nombre, apellido_paterno, apellido_materno,
                   correo_institucional, telefono, contrasena_visible, estado, fecha_registro
              FROM usuarios
             WHERE id_rol = :id_rol';
    $parametros = [':id_rol' => ID_ROL_DOCENTE];

    $busqueda = trim($busqueda);
    if ($busqueda !== '') {
        $sql .= ' AND (numero_identificador LIKE :busqueda_numero
                   OR nombre LIKE :busqueda_nombre
                   OR apellido_paterno LIKE :busqueda_paterno
                   OR apellido_materno LIKE :busqueda_materno
                   OR correo_institucional LIKE :busqueda_correo
                   OR telefono LIKE :busqueda_telefono
                   OR CONCAT_WS(" ", nombre, apellido_paterno, apellido_materno) LIKE :busqueda_completa)';
        $patron = '%' . $busqueda . '%';
        $parametros[':busqueda_numero'] = $patron;
        $parametros[':busqueda_nombre'] = $patron;
        $parametros[':busqueda_paterno'] = $patron;
        $parametros[':busqueda_materno'] = $patron;
        $parametros[':busqueda_correo'] = $patron;
        $parametros[':busqueda_telefono'] = $patron;
        $parametros[':busqueda_completa'] = $patron;
    }

    if (in_array($filtroEstado, ['Activo', 'Inactivo'], true)) {
        $sql .= ' AND estado = :estado';
        $parametros[':estado'] = $filtroEstado;
    }

    $sql .= ' ORDER BY fecha_registro DESC, nombre ASC, apellido_paterno ASC';

    if ($limite !== null && $limite > 0) {
        $sql .= ' LIMIT ' . (int) $limite . ' OFFSET ' . (int) $desplazamiento;
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametros);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('[AltaDocentes] Error al obtener docentes: ' . $e->getMessage());
        return [];
    }
}

/**
 * Conserva la interfaz existente para cargar el directorio completo.
 */
function obtenerTodosDocentes(PDO $pdo): array
{
    return obtenerDocentes($pdo);
}
