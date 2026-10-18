<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: ImportacionDocentes.php
 * Responsabilidad: Procesamiento y registro masivo de docentes mediante CSV, XLSX o PDF.
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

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
        $exitosos = 0;
        $duplicados = 0;
        $erroresFilas = [];
        $docentesRegistrados = [];

        $stmtVerif = $pdo->prepare(
            'SELECT numero_docente, correo_institucional FROM usuarios WHERE numero_docente = :num OR correo_institucional = :correo LIMIT 1'
        );
        $stmtInsert = $pdo->prepare(
            'INSERT INTO usuarios (
                numero_docente, id_rol, nombre, apellido_paterno, apellido_materno,
                telefono, correo_institucional, contrasena_hash, estado
            ) VALUES (
                :numero_docente, :id_rol, :nombre, :apellido_paterno, :apellido_materno,
                :telefono, :correo_institucional, :contrasena_hash, :estado
            )'
        );

        while (($fila = fgetcsv($gestor, 2000, $delimitador)) !== false) {
            $filaNum++;
            if (empty(array_filter($fila, fn($c) => trim((string) $c) !== ''))) {
                continue;
            }

            $col0 = mb_strtolower(trim((string) ($fila[0] ?? '')), 'UTF-8');
            if ($filaNum === 1 && (str_contains($col0, 'numero') || str_contains($col0, 'docente') || str_contains($col0, 'id'))) {
                continue;
            }

            $numDoc = mb_strtoupper(trim((string) ($fila[0] ?? '')), 'UTF-8');
            $nom = limpiarTexto((string) ($fila[1] ?? ''));
            $apPat = limpiarTexto((string) ($fila[2] ?? ''));
            $apMat = limpiarTexto((string) ($fila[3] ?? ''));
            $correo = mb_strtolower(trim((string) ($fila[4] ?? '')), 'UTF-8');
            $tel = limpiarTexto((string) ($fila[5] ?? ''));

            if ($numDoc === '' || $nom === '' || $apPat === '' || $apMat === '' || $correo === '' || $tel === '') {
                $faltantes = [];
                if ($numDoc === '') $faltantes[] = 'número de docente';
                if ($nom === '') $faltantes[] = 'nombre';
                if ($apPat === '') $faltantes[] = 'apellido paterno';
                if ($apMat === '') $faltantes[] = 'apellido materno';
                if ($correo === '') $faltantes[] = 'correo institucional';
                if ($tel === '') $faltantes[] = 'número celular';
                $erroresFilas[] = "Fila {$filaNum}: Faltan campos obligatorios (" . implode(', ', $faltantes) . ').';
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
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El número celular '{$tel}' no es válido (debe contener entre 7 y 20 caracteres y al menos 7 dígitos).";
                continue;
            }
            if (filter_var($correo, FILTER_VALIDATE_EMAIL) === false) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): El correo '{$correo}' no es válido.";
                continue;
            }

            $stmtVerif->execute([':num' => $numDoc, ':correo' => $correo]);
            if ($stmtVerif->fetch()) {
                $duplicados++;
                continue;
            }

            $pwdProv = generarContrasenaProvisional(12);
            $pwdHash = password_hash($pwdProv, PASSWORD_DEFAULT);

            try {
                $stmtInsert->execute([
                    ':numero_docente' => $numDoc,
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
                    'contrasena' => $pwdProv,
                ];
            } catch (PDOException $ex) {
                $erroresFilas[] = "Fila {$filaNum} ({$numDoc}): No se pudo insertar en la base de datos.";
            }
        }
        fclose($gestor);

        $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));

        return [
            'tipo' => 'exito',
            'archivo' => $nombreOriginal,
            'exitosos' => $exitosos,
            'duplicados' => $duplicados,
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
            'mensaje' => "El formato '.{$extension}' no es admitido. Seleccione un archivo CSV, Excel (.xlsx) o PDF.",
        ];
    }
}
