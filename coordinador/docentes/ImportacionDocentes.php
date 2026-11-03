<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ImportacionDocentes.php
 * Responsabilidad: Procesamiento y registro masivo de docentes mediante CSV o TXT delimitado.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

/**
 * Reconoce exclusivamente la cabecera publicada por la plantilla oficial.
 * Una primera fila distinta se conserva y se procesa como dato.
 */
function esEncabezadoImportacionDocentes(array $fila): bool
{
    $encabezadosConPass = ['numerodocente', 'nombres', 'apellidopaterno', 'apellidomaterno', 'correoinstitucional', 'telefono', 'contrasena'];
    $encabezadosSinPass = array_slice($encabezadosConPass, 0, 6);

    // Acepta los títulos legibles actuales y la cabecera técnica de
    // plantillas descargadas previamente, sin confundir filas de datos.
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

    return false;
}

/**
 * Determina el estado visible de la importación sin ocultar resultados parciales.
 *
 * @return array{tipo:string,mensaje:string}
 */
function clasificarResultadoImportacionDocentes(
    int $filasDatos,
    int $exitosos,
    int $duplicados,
    int $fallosInsercion,
    array $erroresFilas
): array {
    if ($filasDatos === 0) {
        return [
            'tipo' => 'vacio',
            'mensaje' => 'El archivo no contiene filas de datos para importar.',
        ];
    }

    if ($exitosos > 0 && ($duplicados > 0 || !empty($erroresFilas))) {
        return [
            'tipo' => 'parcial',
            'mensaje' => "Se registraron {$exitosos} docentes; algunas filas fueron omitidas o rechazadas.",
        ];
    }

    if ($exitosos > 0) {
        return [
            'tipo' => 'exito',
            'mensaje' => "Se registraron correctamente {$exitosos} docentes.",
        ];
    }

    if ($fallosInsercion > 0) {
        return [
            'tipo' => 'error',
            'mensaje' => 'La importación falló al registrar las filas válidas. No se creó ningún docente.',
        ];
    }

    if ($duplicados > 0 && empty($erroresFilas)) {
        return [
            'tipo' => 'sin_cambios',
            'mensaje' => 'No se registraron docentes nuevos porque todos los registros ya existían.',
        ];
    }

    return [
        'tipo' => 'sin_validos',
        'mensaje' => 'El archivo no contiene filas válidas para registrar docentes.',
    ];
}

/**
 * Procesa la carga y validación de archivos masivos de docentes.
 */
function procesarImportacionDocentes(PDO $pdo, bool $rolDisponible): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_importar'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) $_SESSION[CSRF_CLAVE_ALTA], $tokenEnviado)) {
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

    if (!isset($_FILES['archivo_docentes']) || $_FILES['archivo_docentes']['error'] !== UPLOAD_ERR_OK) {
        return [
            'tipo' => 'error',
            'mensaje' => 'No se seleccionó ningún archivo o ocurrió un error durante la carga.',
        ];
    }

    $file = $_FILES['archivo_docentes'];
    $nombreOriginal = (string) $file['name'];
    $tmpPath = (string) $file['tmp_name'];
    $tamano = (int) $file['size'];
    $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));

    if ($tamano > 5 * 1024 * 1024) {
        return [
            'tipo' => 'error',
            'mensaje' => 'El archivo supera el límite máximo permitido de 5 MB.',
        ];
    }

    if ($extension === 'csv' || $extension === 'txt') {
        $gestor = fopen($tmpPath, 'r');
        if (!$gestor) {
            return [
                'tipo' => 'error',
                'mensaje' => 'No fue posible leer el archivo CSV proporcionado.',
            ];
        }

        $primeraLinea = fgets($gestor);
        rewind($gestor);

        $delimitador = ',';
        if ($primeraLinea !== false) {
            if (substr_count($primeraLinea, ';') > substr_count($primeraLinea, ',')) {
                $delimitador = ';';
            } elseif (substr_count($primeraLinea, "\t") > substr_count($primeraLinea, ',')) {
                $delimitador = "\t";
            }
        }

        $bom = fread($gestor, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($gestor);
        }

        $filaNum = 0;
        $filasDatos = 0;
        $exitosos = 0;
        $duplicados = 0;
        $fallosInsercion = 0;
        $erroresFilas = [];
        $docentesRegistrados = [];
        $primeraFilaConContenidoEvaluada = false;

        try {
            $stmtVerif = $pdo->prepare(
                'SELECT numero_identificador AS numero_docente, correo_institucional FROM usuarios WHERE numero_identificador = :num OR correo_institucional = :correo LIMIT 1'
            );
            $stmtInsert = $pdo->prepare(
                'INSERT INTO usuarios (
                    numero_identificador, id_rol, nombre, apellido_paterno, apellido_materno,
                    telefono, correo_institucional, contrasena_hash, estado
                ) VALUES (
                    :numero_identificador, :id_rol, :nombre, :apellido_paterno, :apellido_materno,
                    :telefono, :correo_institucional, :contrasena_hash, :estado
                )'
            );
        } catch (PDOException $ex) {
            fclose($gestor);
            error_log('[ImportacionDocentes] No fue posible preparar la importacion: ' . $ex->getMessage());

            return [
                'tipo' => 'error',
                'mensaje' => 'No fue posible iniciar la importación. Intente nuevamente.',
            ];
        }

        while (($fila = fgetcsv($gestor, 2000, $delimitador)) !== false) {
            $filaNum++;
            if (empty(array_filter($fila, fn($c) => trim((string) $c) !== ''))) {
                continue;
            }

            if (!$primeraFilaConContenidoEvaluada) {
                $primeraFilaConContenidoEvaluada = true;
                if (esEncabezadoImportacionDocentes($fila)) {
                    continue;
                }
            }
            $filasDatos++;

            $numDoc = mb_strtoupper(trim((string) ($fila[0] ?? '')), 'UTF-8');
            $nom = limpiarTexto((string) ($fila[1] ?? ''));
            $apPat = limpiarTexto((string) ($fila[2] ?? ''));
            $apMat = limpiarTexto((string) ($fila[3] ?? ''));
            $correo = mb_strtolower(trim((string) ($fila[4] ?? '')), 'UTF-8');
            $tel = limpiarTexto((string) ($fila[5] ?? ''));
            $passManual = trim((string) ($fila[6] ?? ''));

            if ($numDoc === '' || $nom === '' || $apPat === '' || $apMat === '' || $correo === '' || $tel === '' || $passManual === '') {
                $faltantes = [];
                if ($numDoc === '') $faltantes[] = 'número de docente';
                if ($nom === '') $faltantes[] = 'nombre';
                if ($apPat === '') $faltantes[] = 'apellido paterno';
                if ($apMat === '') $faltantes[] = 'apellido materno';
                if ($correo === '') $faltantes[] = 'correo institucional';
                if ($tel === '') $faltantes[] = 'número celular';
                if ($passManual === '') $faltantes[] = 'contraseña';
                $erroresFilas[] = "Fila {$filaNum}: Faltan campos obligatorios (" . implode(', ', $faltantes) . ').';
                continue;
            }

            if (mb_strlen($passManual, 'UTF-8') < 6) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): La contraseña debe tener al menos 6 caracteres.";
                continue;
            }

            $errorNumeroDocente = obtenerErrorNumeroDocente($numDoc);
            if ($errorNumeroDocente !== null) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): {$errorNumeroDocente}";
                continue;
            }

            if (!textoPersonaValido($nom, 2, 80)) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El nombre no es válido (debe tener entre 2 y 80 caracteres).";
                continue;
            }
            if (!textoPersonaValido($apPat, 2, 60)) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El apellido paterno no es válido (debe tener entre 2 y 60 caracteres).";
                continue;
            }
            if (!textoPersonaValido($apMat, 2, 60)) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El apellido materno no es válido (debe tener entre 2 y 60 caracteres).";
                continue;
            }
            if (!validarTelefono($tel)) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El número celular '{$tel}' no es válido (debe contener exactamente 10 dígitos sin lada +52).";
                continue;
            }
            $tel = formatearTelefonoDocente($tel);
            if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false || !str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El correo '{$correo}' no es válido (debe terminar en @itsjc.edu.mx).";
                continue;
            }

            try {
                $stmtVerif->execute([':num' => $numDoc, ':correo' => $correo]);
                $registroExistente = $stmtVerif->fetch();
            } catch (PDOException $ex) {
                $fallosInsercion++;
                error_log('[ImportacionDocentes] Error al verificar fila ' . $filaNum . ': ' . $ex->getMessage());
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): No fue posible verificar el registro.";
                break;
            }

            if ($registroExistente) {
                $duplicados++;
                continue;
            }

            $pwdHash = password_hash($passManual, PASSWORD_DEFAULT);

            try {
                $stmtInsert->execute([
                    ':numero_identificador' => $numDoc,
                    ':id_rol' => ID_ROL_DOCENTE,
                    ':nombre' => $nom,
                    ':apellido_paterno' => $apPat,
                    ':apellido_materno' => $apMat,
                    ':telefono' => $tel,
                    ':correo_institucional' => $correo,
                    ':contrasena_hash' => $pwdHash,
                    ':estado' => 'Activo',
                ]);
                $exitosos++;
                $docentesRegistrados[] = [
                    'numero_docente' => $numDoc,
                    'nombre_completo' => trim("{$nom} {$apPat} {$apMat}"),
                    'correo' => $correo,
                    'contrasena' => $passManual,
                ];
            } catch (PDOException $ex) {
                $fallosInsercion++;
                error_log('[ImportacionDocentes] Error al insertar fila ' . $filaNum . ': ' . $ex->getMessage());
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): No se pudo insertar en la base de datos.";
            }
        }
        fclose($gestor);

        $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));

        $clasificacion = clasificarResultadoImportacionDocentes(
            $filasDatos,
            $exitosos,
            $duplicados,
            $fallosInsercion,
            $erroresFilas
        );

        return [
            'tipo' => $clasificacion['tipo'],
            'mensaje' => $clasificacion['mensaje'],
            'archivo' => $nombreOriginal,
            'filas_procesadas' => $filasDatos,
            'exitosos' => $exitosos,
            'duplicados' => $duplicados,
            'fallos_insercion' => $fallosInsercion,
            'errores' => $erroresFilas,
            'docentes' => $docentesRegistrados,
        ];
    } elseif ($extension === 'xlsx' || $extension === 'xls') {
        return [
            'tipo' => 'aviso',
            'mensaje' => "Detectamos el libro Excel '{$nombreOriginal}'. Para procesar importaciones con máxima velocidad e integridad en el servidor, guarde su archivo como 'CSV delimitado por comas' o use la plantilla descargable.",
        ];
    } elseif ($extension === 'pdf') {
        return [
            'tipo' => 'aviso',
            'mensaje' => "Detectamos el documento PDF '{$nombreOriginal}'. Para garantizar que los nombres y correos se procesen exactamente en sus columnas correspondientes, copie los datos a la plantilla CSV oficial provista abajo.",
        ];
    } else {
        return [
            'tipo' => 'error',
            'mensaje' => "El formato '.{$extension}' no es admitido. Seleccione un archivo CSV o TXT delimitado.",
        ];
    }
}
