<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ArchivosDocentes.php
 * Responsabilidad: Generación y descarga de la plantilla CSV oficial y exportación de docentes en CSV.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

/**
 * Descarga la plantilla CSV oficial para importación masiva de docentes.
 */
function descargarPlantillaCsv(): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla_alta_docentes.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['numero_docente', 'nombre', 'apellido_paterno', 'apellido_materno', 'correo_institucional', 'telefono']);
        fputcsv($salida, ['DOC001', 'Juan Carlos', 'Pérez', 'Gómez', 'juan.perez@itsjc.edu.mx', '6241234567']);
        fputcsv($salida, ['DOC002', 'María Elena', 'Hernández', 'López', 'maria.hernandez@itsjc.edu.mx', '6247654321']);
        fputcsv($salida, ['DOC003', 'Carlos', 'Ramírez', 'Torres', 'carlos.ramirez@itsjc.edu.mx', '6249876543']);
        fclose($salida);
    }
    exit;
}

/**
 * Exporta el directorio de docentes a formato CSV con filtros aplicables.
 */
function exportarDocentesCsv(PDO $pdo, ?string $filtroEstado = null): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="directorio_docentes_itsjc_' . date('Y-m-d') . '.csv"');
    header('Pragma: no-cache');
    header('Expires: 0');
    echo "\xEF\xBB\xBF";
    $salida = fopen('php://output', 'w');
    if ($salida) {
        fputcsv($salida, ['numero_docente', 'nombre_completo', 'apellido_paterno', 'apellido_materno', 'correo_institucional', 'telefono', 'rol', 'estado', 'fecha_registro']);
        
        $sqlExp = 'SELECT numero_docente, nombre, apellido_paterno, apellido_materno, correo_institucional, telefono, estado, fecha_registro
                     FROM usuarios
                    WHERE id_rol = 2';
        $paramsExp = [];
        if ($filtroEstado !== null) {
            $sqlExp .= ' AND estado = :estado';
            $paramsExp[':estado'] = $filtroEstado;
        }
        $sqlExp .= ' ORDER BY nombre ASC, apellido_paterno ASC';
        
        $stmtExp = $pdo->prepare($sqlExp);
        $stmtExp->execute($paramsExp);
        while ($fila = $stmtExp->fetch(PDO::FETCH_ASSOC)) {
            $nomCompleto = trim("{$fila['nombre']} {$fila['apellido_paterno']} " . ($fila['apellido_materno'] ?? ''));
            fputcsv($salida, [
                $fila['numero_docente'],
                $nomCompleto,
                $fila['apellido_paterno'],
                $fila['apellido_materno'] ?? '',
                $fila['correo_institucional'],
                $fila['telefono'] ?? '',
                'Docente',
                $fila['estado'],
                $fila['fecha_registro'],
            ]);
        }
        fclose($salida);
    }
    exit;
}

/**
 * Escucha y procesa las peticiones de descarga de plantilla y exportación si se invocan vía GET.
 */
function manejarAccionesArchivos(PDO $pdo): void
{
    if (isset($_GET['plantilla']) && $_GET['plantilla'] === 'csv') {
        descargarPlantillaCsv();
    }

    if (isset($_GET['accion']) && $_GET['accion'] === 'exportar_docentes') {
        $filtroEstado = isset($_GET['estado']) && in_array($_GET['estado'], ['Activo', 'Inactivo'], true) ? $_GET['estado'] : null;
        exportarDocentesCsv($pdo, $filtroEstado);
    }
}
