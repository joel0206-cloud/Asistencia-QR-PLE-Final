<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ImportacionDocentes.php
 * Responsabilidad: Procesamiento y registro masivo de docentes mediante CSV o Excel (XLSX).
 * Flujo en 2 etapas:
 * 1. Análisis, validación exhaustiva y vista previa (sin escribir en BD).
 * 2. Confirmación de importación con transacción y generación de credenciales provisionales.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';
require_once __DIR__ . '/../../includes/importador_archivos.php';

/**
 * Reconoce exclusivamente la cabecera publicada por la plantilla oficial.
 */
function esEncabezadoImportacionDocentes(array $fila): bool
{
    $encabezadosConPass = ['numerodocente', 'nombres', 'apellidopaterno', 'apellidomaterno', 'correoinstitucional', 'telefono', 'contrasena'];
    $encabezadosSinPass = array_slice($encabezadosConPass, 0, 6);

    $filaLimpia = array_map(static function ($valor): string {
        $valor = mb_strtolower(trim((string) $valor), 'UTF-8');
        $valor = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $valor
        );

        $valor = preg_replace('/[^a-z0-9]/', '', $valor) ?? '';
        return $valor === 'nombre' ? 'nombres' : $valor;
    }, $fila);

    if (count($filaLimpia) >= count($encabezadosConPass) && array_slice($filaLimpia, 0, count($encabezadosConPass)) === $encabezadosConPass) {
        return true;
    }

    if (count($filaLimpia) >= count($encabezadosSinPass) && array_slice($filaLimpia, 0, count($encabezadosSinPass)) === $encabezadosSinPass) {
        return true;
    }

    // Aceptar también 'numeroidentificador'
    if (!empty($filaLimpia) && in_array($filaLimpia[0], ['numeroidentificador', 'numerodocente', 'clavedocente', 'clave'], true)) {
        return true;
    }

    return false;
}

/**
 * ETAPA 1: Procesa la carga y validación de archivos masivos de docentes (CSV o XLSX).
 * Genera la vista previa en sesión sin guardar nada en la base de datos.
 */
function procesarSubidaArchivoDocentes(PDO $pdo, bool $rolDisponible): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_importar'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) ($_SESSION[CSRF_CLAVE_ALTA] ?? ''), $tokenEnviado)) {
        return [
            'tipo' => 'error',
            'mensaje' => 'La sesión del formulario expiró. Intente subir el archivo nuevamente.',
        ];
    }

    if (!$rolDisponible) {
        return [
            'tipo' => 'error',
            'mensaje' => 'El rol Docente no se encuentra habilitado en el sistema.',
        ];
    }

    if (!isset($_FILES['archivo_docentes'])) {
        return [
            'tipo' => 'error',
            'mensaje' => 'No se seleccionó ningún archivo para subir.',
        ];
    }

    $valArchivo = validarArchivoSubido($_FILES['archivo_docentes'], 8388608);
    if (!$valArchivo['valido']) {
        return [
            'tipo' => 'error',
            'mensaje' => $valArchivo['error'] ?? 'El archivo subido no es válido.',
        ];
    }

    $nombreOriginal = $valArchivo['nombre'];
    $tmpPath = $valArchivo['ruta'];
    $extension = $valArchivo['extension'];

    try {
        $filasRaw = extraerFilasDesdeArchivo($tmpPath, $extension);
    } catch (Throwable $e) {
        error_log('[ImportacionDocentes] Error al leer archivo: ' . $e->getMessage());
        return [
            'tipo' => 'error',
            'mensaje' => 'Error al leer el archivo: ' . $e->getMessage(),
        ];
    }

    if (empty($filasRaw)) {
        return [
            'tipo' => 'vacio',
            'mensaje' => "El archivo '{$nombreOriginal}' está completamente vacío o sin registros.",
        ];
    }

    $filasValidas = [];
    $duplicadosBD = [];
    $erroresFilas = [];
    $numerosVistosEnArchivo = [];
    $correosVistosEnArchivo = [];
    $primeraFilaEvaluada = false;

    $stmtVerif = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :num OR correo_institucional = :correo');

    foreach ($filasRaw as $numFila => $fila) {
        if (empty(array_filter($fila, fn($c) => trim((string) $c) !== ''))) {
            continue;
        }

        if (!$primeraFilaEvaluada) {
            $primeraFilaEvaluada = true;
            if (esEncabezadoImportacionDocentes($fila)) {
                continue;
            }
        }

        $numLineaReal = $numFila + 1;

        $numDoc = mb_strtoupper(trim((string) ($fila[0] ?? '')), 'UTF-8');
        $nom = mb_strtoupper(limpiarTexto((string) ($fila[1] ?? '')), 'UTF-8');
        $apPat = mb_strtoupper(limpiarTexto((string) ($fila[2] ?? '')), 'UTF-8');
        $apMat = mb_strtoupper(limpiarTexto((string) ($fila[3] ?? '')), 'UTF-8');
        $correo = mb_strtolower(trim((string) ($fila[4] ?? '')), 'UTF-8');
        $tel = limpiarTexto((string) ($fila[5] ?? ''));
        $passManual = trim((string) ($fila[6] ?? ''));

        $filaErrores = [];

        // Validaciones obligatorias
        if ($numDoc === '') {
            $filaErrores[] = 'Clave docente ausente';
        } else {
            $errNum = obtenerErrorNumeroDocente($numDoc);
            if ($errNum !== null) {
                $filaErrores[] = $errNum;
            } elseif (isset($numerosVistosEnArchivo[$numDoc])) {
                $filaErrores[] = "Clave docente duplicada dentro del archivo (repetida de la fila {$numerosVistosEnArchivo[$numDoc]})";
            } else {
                $numerosVistosEnArchivo[$numDoc] = $numLineaReal;
            }
        }

        if ($nom === '') {
            $filaErrores[] = 'Nombre obligatorio';
        } elseif (!textoPersonaValido($nom, 2, 80)) {
            $filaErrores[] = 'Nombre debe tener entre 2 y 80 caracteres';
        }

        if ($apPat === '') {
            $filaErrores[] = 'Apellido paterno obligatorio';
        } elseif (!textoPersonaValido($apPat, 2, 60)) {
            $filaErrores[] = 'Apellido paterno debe tener entre 2 y 60 caracteres';
        }

        if ($apMat !== '' && !textoPersonaValido($apMat, 2, 60)) {
            $filaErrores[] = 'Apellido materno debe tener máximo 60 caracteres';
        }

        if ($correo === '') {
            $filaErrores[] = 'Correo institucional obligatorio';
        } elseif (filter_var($correo, FILTER_VALIDATE_EMAIL) === false || !str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
            $filaErrores[] = "Correo '{$correo}' inválido (debe terminar en @itsjc.edu.mx)";
        } else {
            if (isset($correosVistosEnArchivo[$correo])) {
                $filaErrores[] = "Correo repetido dentro del archivo (ya listado en fila {$correosVistosEnArchivo[$correo]})";
            } else {
                $correosVistosEnArchivo[$correo] = $numLineaReal;
            }
        }

        if ($tel === '') {
            $filaErrores[] = 'Teléfono celular obligatorio';
        } elseif (!validarTelefono($tel)) {
            $filaErrores[] = "Teléfono '{$tel}' inválido (debe tener exactamente 10 dígitos sin lada +52)";
        } else {
            $tel = formatearTelefonoDocente($tel);
        }

        if ($passManual !== '' && mb_strlen($passManual, 'UTF-8') < 6) {
            $filaErrores[] = 'La contraseña debe tener al menos 6 caracteres';
        }

        if (!empty($filaErrores)) {
            $erroresFilas[] = "Fila {$numLineaReal} (" . ($numDoc ?: 'S/C') . '): ' . implode(', ', $filaErrores);
            continue;
        }

        // Verificar duplicados en la base de datos
        $stmtVerif->execute([':num' => $numDoc, ':correo' => $correo]);
        if ((int) $stmtVerif->fetchColumn() > 0) {
            $duplicadosBD[] = "Fila {$numLineaReal} ({$numDoc} - {$nom} {$apPat}): Ya existe en el catálogo de usuarios";
            continue;
        }

        $contrasenaAsignada = $passManual !== '' ? $passManual : generarContrasenaProvisional();

        $filasValidas[] = [
            'fila_numero'          => $numLineaReal,
            'numero_identificador' => $numDoc,
            'nombre'               => $nom,
            'apellido_paterno'     => $apPat,
            'apellido_materno'     => $apMat,
            'nombre_completo'      => trim("{$nom} {$apPat} {$apMat}"),
            'correo_institucional' => $correo,
            'telefono'             => $tel,
            'contrasena_plana'     => $contrasenaAsignada,
        ];
    }

    $tokenConfirmacion = bin2hex(random_bytes(16));
    $_SESSION['docentes_importacion_previa'] = [
        'token_confirmacion' => $tokenConfirmacion,
        'archivo'            => $nombreOriginal,
        'filas_validas'      => $filasValidas,
        'duplicados_count'   => count($duplicadosBD),
        'duplicados'         => $duplicadosBD,
        'errores_count'      => count($erroresFilas),
        'errores'            => $erroresFilas,
    ];
    $_SESSION['docentes_importacion_confirmacion'] = $_SESSION['docentes_importacion_previa'];
    $_SESSION['docentes_importacion_previa_pendiente'] = true;

    return [
        'tipo'    => 'vista_previa',
        'mensaje' => 'Archivo analizado correctamente. Revise la vista previa antes de confirmar.',
    ];
}

/**
 * ETAPA 2: Confirmación e inserción en base de datos bajo transacción.
 */
function procesarConfirmacionImportacionDocentes(PDO $pdo, bool $rolDisponible): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_confirmar_importacion_docentes'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) ($_SESSION[CSRF_CLAVE_ALTA] ?? ''), $tokenEnviado)) {
        return [
            'tipo' => 'error',
            'mensaje' => 'La sesión del formulario expiró. Intente nuevamente.',
        ];
    }

    $previa = $_SESSION['docentes_importacion_confirmacion'] ?? null;
    $tokenConfirmacionEnviado = campoPost('token_confirmacion');

    if (!$previa || !is_array($previa) || !hash_equals((string) ($previa['token_confirmacion'] ?? ''), $tokenConfirmacionEnviado)) {
        unset($_SESSION['docentes_importacion_previa']);
        unset($_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);
        return [
            'tipo' => 'error',
            'mensaje' => 'La sesión de vista previa expiró o no es válida. Por favor suba el archivo nuevamente.',
        ];
    }

    $filasValidas = (array) ($previa['filas_validas'] ?? []);
    if (empty($filasValidas)) {
        unset($_SESSION['docentes_importacion_previa']);
        unset($_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);
        return [
            'tipo' => 'error',
            'mensaje' => 'No hay docentes válidos para importar.',
        ];
    }

    $stmtVerif = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :num OR correo_institucional = :correo');
    $stmtInsert = $pdo->prepare(
        'INSERT INTO usuarios (
            numero_identificador, id_rol, nombre, apellido_paterno, apellido_materno,
            telefono, correo_institucional, contrasena_hash, contrasena_visible, estado
        ) VALUES (
            :numero_identificador, :id_rol, :nombre, :apellido_paterno, :apellido_materno,
            :telefono, :correo_institucional, :contrasena_hash, :contrasena_visible, :estado
        )'
    );

    $exitosos = 0;
    $duplicadosOmitidos = 0;
    $docentesRegistrados = [];

    $pdo->beginTransaction();
    try {
        foreach ($filasValidas as $doc) {
            $stmtVerif->execute([':num' => $doc['numero_identificador'], ':correo' => $doc['correo_institucional']]);
            if ((int) $stmtVerif->fetchColumn() > 0) {
                $duplicadosOmitidos++;
                continue;
            }

            $pwdHash = password_hash($doc['contrasena_plana'], PASSWORD_DEFAULT);
            $stmtInsert->execute([
                ':numero_identificador' => $doc['numero_identificador'],
                ':id_rol'               => ID_ROL_DOCENTE,
                ':nombre'               => $doc['nombre'],
                ':apellido_paterno'     => $doc['apellido_paterno'],
                ':apellido_materno'     => $doc['apellido_materno'] !== '' ? $doc['apellido_materno'] : null,
                ':telefono'             => $doc['telefono'],
                ':correo_institucional' => $doc['correo_institucional'],
                ':contrasena_hash'      => $pwdHash,
                ':contrasena_visible'   => $doc['contrasena_plana'],
                ':estado'               => 'Activo',
            ]);
            $exitosos++;
            $docentesRegistrados[] = [
                'numero_docente'  => $doc['numero_identificador'],
                'nombre_completo' => $doc['nombre_completo'],
                'correo'          => $doc['correo_institucional'],
                'contrasena'      => $doc['contrasena_plana'],
            ];
        }
        if (!$pdo->commit()) {
            throw new RuntimeException('No se pudo confirmar la transacción de docentes.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[ImportacionDocentes] Fallo en confirmación de docentes: ' . $e->getMessage());
        unset($_SESSION['docentes_importacion_previa']);
        unset($_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);
        return [
            'tipo' => 'error',
            'mensaje' => 'Error inesperado al registrar docentes en la base de datos.',
        ];
    }

    // Antes de mostrar contraseñas provisionales, comprobar que cada alta
    // se puede consultar en la misma base de datos después del commit.
    try {
        $stmtPersistencia = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE numero_identificador = :numero');
        foreach ($docentesRegistrados as $docenteRegistrado) {
            $stmtPersistencia->execute([':numero' => $docenteRegistrado['numero_docente']]);
            if ((int) $stmtPersistencia->fetchColumn() !== 1) {
                throw new RuntimeException('El docente importado no está disponible tras confirmar la transacción.');
            }
        }
    } catch (Throwable $e) {
        error_log('[ImportacionDocentes] No se pudo verificar la importación: ' . $e->getMessage());
        unset($_SESSION['docentes_importacion_previa'], $_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);
        return [
            'tipo' => 'error',
            'mensaje' => 'No fue posible verificar los docentes guardados. Revise el directorio antes de volver a importar el archivo.',
        ];
    }

    $nombreArchivo = (string) ($previa['archivo'] ?? 'archivo');
    $totalDuplicados = $duplicadosOmitidos + (int) ($previa['duplicados_count'] ?? 0);
    $erroresPrevios = (array) ($previa['errores'] ?? []);
    unset($_SESSION['docentes_importacion_previa']);
    unset($_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);

    return [
        'tipo'             => $exitosos > 0 ? 'exito' : 'sin_cambios',
        'mensaje'          => $exitosos > 0 ? "Se registraron correctamente {$exitosos} docentes." : 'No se registraron docentes nuevos porque ya existían en el catálogo.',
        'archivo'          => $nombreArchivo,
        'filas_procesadas' => count($filasValidas),
        'exitosos'         => $exitosos,
        'duplicados'       => $totalDuplicados,
        'errores'          => $erroresPrevios,
        'docentes'         => $docentesRegistrados,
    ];
}

/**
 * Función principal llamada desde AltaDocentes.php para manejar el ciclo de importación.
 */
function procesarImportacionDocentes(PDO $pdo, bool $rolDisponible): ?array
{
    if (isset($_POST['accion_cancelar_importacion_docentes'])) {
        $token = campoPost('csrf_token');
        if ($token === '' || !hash_equals((string) ($_SESSION[CSRF_CLAVE_ALTA] ?? ''), $token)) {
            return ['tipo' => 'error', 'mensaje' => 'La sesión del formulario expiró. Intente nuevamente.'];
        }
        unset($_SESSION['docentes_importacion_previa'], $_SESSION['docentes_importacion_confirmacion'], $_SESSION['docentes_importacion_previa_pendiente']);
        return null;
    }

    if (isset($_POST['accion_confirmar_importacion_docentes'])) {
        return procesarConfirmacionImportacionDocentes($pdo, $rolDisponible);
    }

    if (isset($_POST['accion_importar'])) {
        return procesarSubidaArchivoDocentes($pdo, $rolDisponible);
    }

    return null;
}
