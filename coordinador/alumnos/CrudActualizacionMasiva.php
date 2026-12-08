<?php
/**
 * ASISTENCIA QR - Módulo de Alumnos
 * Archivo: CrudActualizacionMasiva.php
 * Responsabilidad: Lógica de análisis, validación estricta y actualización masiva
 *                  de alumnos existentes (inmutabilidad de matrícula y cero inserciones).
 */

declare(strict_types=1);

require_once __DIR__ . '/ConsultasAlumnos.php';
require_once __DIR__ . '/CrudAlumnos.php';

/**
 * Normaliza nombres de carrera para comparación con acentos o espacios variables.
 */
function normalizarCarreraActualizacion(string $nombre): string
{
    $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
    return strtr(mb_strtolower($nombre, 'UTF-8'), [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u',
    ]);
}

/**
 * Determina si una fila corresponde a los encabezados del archivo.
 */
function esEncabezadoActualizacionAlumnos(array $fila): bool
{
    if (count($fila) < 4) {
        return false;
    }
    $primeraCelda = mb_strtolower(trim((string) ($fila[0] ?? '')), 'UTF-8');
    $segundaCelda = mb_strtolower(trim((string) ($fila[1] ?? '')), 'UTF-8');

    return in_array($primeraCelda, ['matricula', 'matrícula'], true)
        && in_array($segundaCelda, ['nombre', 'nombres', 'nombre(s)'], true);
}

/**
 * Mapea las cabeceras del archivo a las columnas correspondientes.
 */
function mapearColumnasActualizacion(array $cabecera): array
{
    $map = [
        'matricula'            => -1,
        'nombre'               => -1,
        'apellido_paterno'     => -1,
        'apellido_materno'     => -1,
        'correo_institucional' => -1,
        'telefono'             => -1,
        'carrera'              => -1,
        'semestre'             => -1,
        'grupo'                => -1,
        'modalidad'            => -1,
        'estado'               => -1,
    ];

    foreach ($cabecera as $idx => $col) {
        $limpio = mb_strtolower(trim((string) $col), 'UTF-8');
        $limpio = strtr($limpio, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        if (in_array($limpio, ['matricula', 'control', 'no. control', 'num_control'], true)) {
            $map['matricula'] = $idx;
        } elseif (in_array($limpio, ['nombre', 'nombres', 'nombre(s)'], true)) {
            $map['nombre'] = $idx;
        } elseif (in_array($limpio, ['apellido paterno', 'apellido_paterno', 'primer apellido'], true)) {
            $map['apellido_paterno'] = $idx;
        } elseif (in_array($limpio, ['apellido materno', 'apellido_materno', 'segundo apellido'], true)) {
            $map['apellido_materno'] = $idx;
        } elseif (in_array($limpio, ['correo', 'correo institucional', 'correo_institucional', 'email'], true)) {
            $map['correo_institucional'] = $idx;
        } elseif (in_array($limpio, ['telefono', 'tel', 'celular', 'telefono_contacto'], true)) {
            $map['telefono'] = $idx;
        } elseif (in_array($limpio, ['carrera', 'licenciatura', 'ingenieria', 'carrera_origen'], true)) {
            $map['carrera'] = $idx;
        } elseif (in_array($limpio, ['semestre', 'semestre actual', 'semestre_actual'], true)) {
            $map['semestre'] = $idx;
        } elseif (in_array($limpio, ['grupo', 'grupo academico', 'grupo_academico'], true)) {
            $map['grupo'] = $idx;
        } elseif (in_array($limpio, ['modalidad', 'sede', 'sede modalidad', 'sede_modalidad'], true)) {
            $map['modalidad'] = $idx;
        } elseif (in_array($limpio, ['estado', 'estatus', 'situacion'], true)) {
            $map['estado'] = $idx;
        }
    }

    // Si no se detectaron por encabezado exacto, mapear por orden posicional estándar
    if ($map['matricula'] === -1 && isset($cabecera[0])) $map['matricula'] = 0;
    if ($map['nombre'] === -1 && isset($cabecera[1])) $map['nombre'] = 1;
    if ($map['apellido_paterno'] === -1 && isset($cabecera[2])) $map['apellido_paterno'] = 2;
    if ($map['apellido_materno'] === -1 && isset($cabecera[3])) $map['apellido_materno'] = 3;
    if ($map['correo_institucional'] === -1 && isset($cabecera[4])) $map['correo_institucional'] = 4;
    if ($map['telefono'] === -1 && isset($cabecera[5])) $map['telefono'] = 5;
    if ($map['carrera'] === -1 && isset($cabecera[6])) $map['carrera'] = 6;
    if ($map['semestre'] === -1 && isset($cabecera[7])) $map['semestre'] = 7;
    if ($map['grupo'] === -1 && isset($cabecera[8])) $map['grupo'] = 8;
    if ($map['modalidad'] === -1 && isset($cabecera[9])) $map['modalidad'] = 9;
    if ($map['estado'] === -1 && isset($cabecera[10])) $map['estado'] = 10;

    return $map;
}

/**
 * Analiza un conjunto de filas extraídas de un archivo para actualización masiva.
 * REGLA FUNDAMENTAL:
 * - La matrícula es solo llave de búsqueda (inmutable).
 * - Si la matrícula NO existe en la base de datos, NO se inserta; se rechaza como no encontrada.
 *
 * @param PDO $pdo Instancia de base de datos.
 * @param array $filasRaw Filas leídas del archivo Excel o CSV.
 * @return array Balance estructurado de análisis.
 */
function analizarArchivoActualizacionMasiva(PDO $pdo, array $filasRaw): array
{
    if (empty($filasRaw)) {
        return [
            'exito' => false,
            'mensaje' => 'El archivo está vacío o no contiene filas con datos válidos.',
            'filas_modificadas' => [],
            'filas_sin_cambios' => [],
            'filas_errores' => [],
            'resumen' => [
                'total_filas' => 0,
                'a_modificar' => 0,
                'sin_cambios' => 0,
                'no_encontrados' => 0,
                'errores_formato' => 0,
            ],
        ];
    }

    // 1. Detectar cabecera y extraer filas de datos
    $inicioFila = 0;
    if (esEncabezadoActualizacionAlumnos($filasRaw[0])) {
        $mapaCols = mapearColumnasActualizacion($filasRaw[0]);
        $inicioFila = 1;
    } else {
        $mapaCols = mapearColumnasActualizacion([]);
    }

    $filasDatos = [];
    for ($i = $inicioFila, $len = count($filasRaw); $i < $len; $i++) {
        $fila = $filasRaw[$i];
        // Omitir filas completamente vacías
        $tieneContenido = false;
        foreach ($fila as $val) {
            if (trim((string) $val) !== '') {
                $tieneContenido = true;
                break;
            }
        }
        if ($tieneContenido) {
            $filasDatos[] = [
                'num_fila' => $i + 1,
                'datos'    => $fila,
            ];
        }
    }

    if (empty($filasDatos)) {
        return [
            'exito' => false,
            'mensaje' => 'No se encontraron registros de alumnos para procesar en el archivo.',
            'filas_modificadas' => [],
            'filas_sin_cambios' => [],
            'filas_errores' => [],
            'resumen' => [
                'total_filas' => 0,
                'a_modificar' => 0,
                'sin_cambios' => 0,
                'no_encontrados' => 0,
                'errores_formato' => 0,
            ],
        ];
    }

    // 2. Cargar catálogos de Carreras y Grupos Académicos para resolución
    $carrerasBD = obtenerCarreras($pdo, false);
    $carreraMap = [];
    $carreraNombresMap = [];
    foreach ($carrerasBD as $c) {
        $idCar = (int) $c['id_carrera'];
        $carreraMap[(string) $idCar] = $idCar;
        $carreraMap[mb_strtolower(trim($c['nombre_carrera']), 'UTF-8')] = $idCar;
        $carreraNombresMap[$idCar] = trim($c['nombre_carrera']);

        $nomUpper = mb_strtoupper(trim($c['nombre_carrera']), 'UTF-8');
        if (str_contains($nomUpper, 'SISTEMAS') || $nomUpper === 'ISC') $carreraMap['isc'] = $idCar;
        if (str_contains($nomUpper, 'GESTION') || str_contains($nomUpper, 'GESTIÓN') || $nomUpper === 'IGE') $carreraMap['ige'] = $idCar;
        if (str_contains($nomUpper, 'AGRONOMIA') || str_contains($nomUpper, 'AGRONOMÍA') || $nomUpper === 'IAGRO' || $nomUpper === 'IAGR') {
            $carreraMap['iagro'] = $idCar;
            $carreraMap['iagr'] = $idCar;
        }
        if (str_contains($nomUpper, 'VETERINARIA') || str_contains($nomUpper, 'ZOOTECNIA') || $nomUpper === 'LMVZ') $carreraMap['lmvz'] = $idCar;
        if (str_contains($nomUpper, 'FORESTAL') || $nomUpper === 'IGFO' || $nomUpper === 'IGF') {
            $carreraMap['igfo'] = $idCar;
            $carreraMap['igf'] = $idCar;
        }
    }

    $stmtGA = $pdo->query("SELECT id_grupo_academico, id_carrera, semestre, sede, codigo FROM grupos_academicos WHERE estado = 'Activo'");
    $gruposAcademicosMap = [];
    while ($g = $stmtGA->fetch(PDO::FETCH_ASSOC)) {
        $codLimpio = strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $g['codigo']));
        $clave = $g['id_carrera'] . '_' . $g['semestre'] . '_' . $codLimpio;
        $gruposAcademicosMap[$clave] = [
            'id' => (int) $g['id_grupo_academico'],
            'codigo' => (string) $g['codigo'],
            'sede' => (string) $g['sede'],
            'semestre' => (int) $g['semestre'],
            'id_carrera' => (int) $g['id_carrera'],
        ];
    }

    // 3. Extraer todas las matrículas del archivo para consulta por lote
    $matriculasArchivo = [];
    foreach ($filasDatos as $item) {
        $mat = strtoupper(trim((string) ($item['datos'][$mapaCols['matricula']] ?? '')));
        if ($mat !== '') {
            $matriculasArchivo[$mat] = true;
        }
    }

    // 4. Consultar en bloque los alumnos existentes correspondientes a estas matrículas
    $alumnosExistentesBD = [];
    if (!empty($matriculasArchivo)) {
        $listaMatriculas = array_keys($matriculasArchivo);
        // Dividir en bloques de 500 por seguridad si el archivo es grande
        $chunks = array_chunk($listaMatriculas, 500);
        foreach ($chunks as $chunk) {
            $inPlaceholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $pdo->prepare("SELECT matricula, nombre, apellido_paterno, apellido_materno,
                                          correo_institucional, telefono, semestre_actual, grupo_academico,
                                          id_grupo_academico, id_carrera, sede_modalidad, estado
                                   FROM alumnos
                                   WHERE matricula IN ({$inPlaceholders})");
            $stmt->execute($chunk);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $alumnosExistentesBD[strtoupper(trim((string) $row['matricula']))] = $row;
            }
        }
    }

    // 5. Procesar cada fila, clasificar en Modificados, Sin Cambios o Errores
    $filasModificadas = [];
    $filasSinCambios = [];
    $filasErrores = [];
    $matriculasProcesadasEnArchivo = [];

    $contadorNoEncontrados = 0;
    $contadorErroresFormato = 0;

    foreach ($filasDatos as $item) {
        $numFila = $item['num_fila'];
        $fila = $item['datos'];

        $matricula = mb_strtoupper(trim((string) ($fila[$mapaCols['matricula']] ?? '')), 'UTF-8');
        $nombre = mb_strtoupper(trim((string) ($fila[$mapaCols['nombre']] ?? '')), 'UTF-8');
        $apellidoPaterno = mb_strtoupper(trim((string) ($fila[$mapaCols['apellido_paterno']] ?? '')), 'UTF-8');
        $apellidoMaterno = mb_strtoupper(trim((string) ($fila[$mapaCols['apellido_materno']] ?? '')), 'UTF-8');
        $correo = mb_strtolower(trim((string) ($fila[$mapaCols['correo_institucional']] ?? '')), 'UTF-8');
        $telefono = preg_replace('/\D+/', '', (string) ($fila[$mapaCols['telefono']] ?? ''));
        $carreraRaw = trim((string) ($fila[$mapaCols['carrera']] ?? ''));
        $semestreRaw = trim((string) ($fila[$mapaCols['semestre']] ?? ''));
        $grupoRaw = strtoupper(trim((string) ($fila[$mapaCols['grupo']] ?? '')));
        $modalidadRaw = trim((string) ($fila[$mapaCols['modalidad']] ?? ''));
        $estadoRaw = trim((string) ($fila[$mapaCols['estado']] ?? ''));

        // REGLA FUNDAMENTAL 1: La matrícula no puede estar vacía
        if ($matricula === '') {
            $filasErrores[] = [
                'num_fila'  => $numFila,
                'matricula' => 'N/D',
                'nombre'    => $nombre,
                'error'     => 'La matrícula es obligatoria para identificar al alumno a actualizar.',
                'tipo'      => 'formato',
            ];
            $contadorErroresFormato++;
            continue;
        }

        // Detección de duplicados en el mismo archivo
        if (isset($matriculasProcesadasEnArchivo[$matricula])) {
            $filasErrores[] = [
                'num_fila'  => $numFila,
                'matricula' => $matricula,
                'nombre'    => $nombre,
                'error'     => "La matrícula '{$matricula}' aparece repetida en el archivo (fila {$matriculasProcesadasEnArchivo[$matricula]}).",
                'tipo'      => 'duplicado_archivo',
            ];
            $contadorErroresFormato++;
            continue;
        }
        $matriculasProcesadasEnArchivo[$matricula] = $numFila;

        // REGLA FUNDAMENTAL 2: CERO INSERCIONES. El alumno DEBE existir previamente en la BD.
        if (!isset($alumnosExistentesBD[$matricula])) {
            $filasErrores[] = [
                'num_fila'  => $numFila,
                'matricula' => $matricula,
                'nombre'    => $nombre ?: 'Alumno Desconocido',
                'error'     => "La matrícula '{$matricula}' no existe en el sistema. Este módulo únicamente actualiza alumnos existentes; no se crean registros nuevos.",
                'tipo'      => 'no_encontrado',
            ];
            $contadorNoEncontrados++;
            continue;
        }

        $alumnoActual = $alumnosExistentesBD[$matricula];

        // Validaciones de formato de los datos propuestos
        $erroresFila = [];

        if ($nombre === '') {
            $erroresFila[] = 'El nombre es obligatorio.';
        } elseif (mb_strlen($nombre, 'UTF-8') > 80) {
            $erroresFila[] = 'El nombre no debe exceder 80 caracteres.';
        }

        if ($apellidoPaterno === '') {
            $erroresFila[] = 'El apellido paterno es obligatorio.';
        } elseif (mb_strlen($apellidoPaterno, 'UTF-8') > 60) {
            $erroresFila[] = 'El apellido paterno no debe exceder 60 caracteres.';
        }

        if ($apellidoMaterno === '') {
            $erroresFila[] = 'El apellido materno es obligatorio.';
        } elseif (mb_strlen($apellidoMaterno, 'UTF-8') > 60) {
            $erroresFila[] = 'El apellido materno no debe exceder 60 caracteres.';
        }

        // Correo institucional
        if ($correo === '') {
            $correo = strtolower($matricula) . '@itsjc.edu.mx';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || !str_ends_with($correo, '@itsjc.edu.mx')) {
            $erroresFila[] = 'El correo institucional debe ser válido y terminar en @itsjc.edu.mx.';
        }

        // Teléfono: exactamente 10 dígitos numéricos
        if (strlen($telefono) !== 10) {
            $erroresFila[] = "El teléfono debe contener exactamente 10 dígitos numéricos (se recibieron '" . htmlspecialchars($telefono) . "').";
        }

        // Carrera: resolver contra catálogo
        $idCarreraResuelta = null;
        if ($carreraRaw !== '') {
            $carreraNorm = mb_strtolower($carreraRaw, 'UTF-8');
            if (isset($carreraMap[$carreraNorm])) {
                $idCarreraResuelta = $carreraMap[$carreraNorm];
            } elseif (ctype_digit($carreraRaw) && isset($carreraNombresMap[(int) $carreraRaw])) {
                $idCarreraResuelta = (int) $carreraRaw;
            } else {
                $erroresFila[] = "No se reconoció la carrera '{$carreraRaw}' en el catálogo institucional.";
            }
        } else {
            $idCarreraResuelta = (int) $alumnoActual['id_carrera'];
        }

        // Semestre actual: 1 a 9
        $semestre = (int) $semestreRaw;
        if ($semestreRaw !== '' && ($semestre < 1 || $semestre > 9)) {
            $erroresFila[] = 'El semestre debe ser un número entero entre 1 y 9.';
        } elseif ($semestreRaw === '') {
            $semestre = (int) $alumnoActual['semestre_actual'];
        }

        // Modalidad: Escolarizado o Sabatino
        $modalidad = $modalidadRaw !== '' ? $modalidadRaw : (string) ($alumnoActual['sede_modalidad'] ?? 'Escolarizado');
        $modNorm = mb_strtolower($modalidad, 'UTF-8');
        if (str_contains($modNorm, 'sab') || str_contains($modNorm, 'sáb')) {
            $modalidad = 'Sabatino';
        } else {
            $modalidad = 'Escolarizado';
        }

        // Grupo académico
        $grupo = $grupoRaw !== '' ? $grupoRaw : (string) ($alumnoActual['grupo_academico'] ?? '');
        $idGrupoAcademico = null;
        if ($idCarreraResuelta && $semestre > 0 && $grupo !== '') {
            $codLimpio = strtoupper((string) preg_replace('/[\s\-]+/', '', $grupo));
            $claveGA = $idCarreraResuelta . '_' . $semestre . '_' . $codLimpio;
            if (isset($gruposAcademicosMap[$claveGA])) {
                $idGrupoAcademico = $gruposAcademicosMap[$claveGA]['id'];
                $grupo = $gruposAcademicosMap[$claveGA]['codigo'];
            }
        }

        // Estado: Activo o Inactivo
        $estado = $estadoRaw !== '' ? ucfirst(mb_strtolower($estadoRaw, 'UTF-8')) : (string) ($alumnoActual['estado'] ?? 'Activo');
        if (!in_array($estado, ['Activo', 'Inactivo'], true)) {
            $estado = (string) ($alumnoActual['estado'] ?? 'Activo');
        }

        // Si hubo errores de validación en los datos propuestos
        if (!empty($erroresFila)) {
            $filasErrores[] = [
                'num_fila'  => $numFila,
                'matricula' => $matricula,
                'nombre'    => $nombre ?: ($alumnoActual['nombre'] ?? 'Sin nombre'),
                'error'     => implode(' | ', $erroresFila),
                'tipo'      => 'formato',
            ];
            $contadorErroresFormato++;
            continue;
        }

        // 6. Detección de cambios reales campo por campo contra los valores de la BD
        $cambios = [];

        if ($alumnoActual['nombre'] !== $nombre) {
            $cambios['nombre'] = ['anterior' => $alumnoActual['nombre'], 'nuevo' => $nombre];
        }
        if ($alumnoActual['apellido_paterno'] !== $apellidoPaterno) {
            $cambios['apellido_paterno'] = ['anterior' => $alumnoActual['apellido_paterno'], 'nuevo' => $apellidoPaterno];
        }
        $apeMatActual = (string) ($alumnoActual['apellido_materno'] ?? '');
        if ($apeMatActual !== $apellidoMaterno) {
            $cambios['apellido_materno'] = ['anterior' => $apeMatActual, 'nuevo' => $apellidoMaterno];
        }
        if ($alumnoActual['correo_institucional'] !== $correo) {
            $cambios['correo_institucional'] = ['anterior' => $alumnoActual['correo_institucional'], 'nuevo' => $correo];
        }
        $telActual = preg_replace('/\D+/', '', (string) ($alumnoActual['telefono'] ?? ''));
        if ($telActual !== $telefono) {
            $cambios['telefono'] = ['anterior' => $alumnoActual['telefono'], 'nuevo' => $telefono];
        }
        if ((int) $alumnoActual['id_carrera'] !== (int) $idCarreraResuelta) {
            $cambios['carrera'] = [
                'anterior' => $carreraNombresMap[(int) $alumnoActual['id_carrera']] ?? 'C' . $alumnoActual['id_carrera'],
                'nuevo'    => $carreraNombresMap[$idCarreraResuelta] ?? 'C' . $idCarreraResuelta,
            ];
        }
        if ((int) $alumnoActual['semestre_actual'] !== $semestre) {
            $cambios['semestre'] = ['anterior' => (string) $alumnoActual['semestre_actual'], 'nuevo' => (string) $semestre];
        }
        $grpActual = (string) ($alumnoActual['grupo_academico'] ?? '');
        if ($grpActual !== $grupo) {
            $cambios['grupo'] = ['anterior' => $grpActual, 'nuevo' => $grupo];
        }
        $modActual = (string) ($alumnoActual['sede_modalidad'] ?? '');
        if ($modActual !== $modalidad) {
            $cambios['modalidad'] = ['anterior' => $modActual, 'nuevo' => $modalidad];
        }
        $estActual = (string) ($alumnoActual['estado'] ?? '');
        if ($estActual !== $estado) {
            $cambios['estado'] = ['anterior' => $estActual, 'nuevo' => $estado];
        }

        $registroProcesado = [
            'num_fila'            => $numFila,
            'matricula'           => $matricula, // INMUTABLE: solo llave de búsqueda WHERE
            'nombre'              => $nombre,
            'apellido_paterno'    => $apellidoPaterno,
            'apellido_materno'    => $apellidoMaterno,
            'correo_institucional'=> $correo,
            'telefono'            => $telefono,
            'id_carrera'          => $idCarreraResuelta,
            'carrera_nombre'      => $carreraNombresMap[$idCarreraResuelta] ?? 'Carrera ' . $idCarreraResuelta,
            'semestre_actual'     => $semestre,
            'grupo_academico'     => $grupo,
            'id_grupo_academico'  => $idGrupoAcademico,
            'sede_modalidad'      => $modalidad,
            'estado'              => $estado,
            'cambios'             => $cambios,
        ];

        if (!empty($cambios)) {
            $filasModificadas[] = $registroProcesado;
        } else {
            $filasSinCambios[] = $registroProcesado;
        }
    }

    return [
        'exito'             => true,
        'mensaje'           => 'Archivo analizado correctamente.',
        'filas_modificadas' => $filasModificadas,
        'filas_sin_cambios' => $filasSinCambios,
        'filas_errores'     => $filasErrores,
        'resumen'           => [
            'total_filas'     => count($filasDatos),
            'a_modificar'     => count($filasModificadas),
            'sin_cambios'     => count($filasSinCambios),
            'no_encontrados'  => $contadorNoEncontrados,
            'errores_formato' => $contadorErroresFormato,
        ],
    ];
}

/**
 * Ejecuta la actualización masiva de alumnos mediante una transacción segura.
 * REGLAS INQUEBRANTABLES:
 * - Se ejecuta estrictamente UPDATE con WHERE matricula = :matricula.
 * - Cero sentencias INSERT.
 * - La matrícula en la cláusula WHERE es inmutable.
 *
 * @param PDO $pdo Instancia de base de datos.
 * @param array $filasModificadas Lista de alumnos válidos para actualizar.
 * @return array{exito: bool, actualizados: int, errores: array}
 */
function ejecutarActualizacionMasivaAlumnos(PDO $pdo, array $filasModificadas): array
{
    if (empty($filasModificadas)) {
        return [
            'exito' => false,
            'actualizados' => 0,
            'errores' => ['No hay registros con modificaciones para actualizar.'],
        ];
    }

    $actualizados = 0;
    $erroresEjecucion = [];

    // Consulta de actualización estricta con matrícula como filtro único inmutable
    $sqlUpdate = "UPDATE alumnos SET
                    nombre = :nombre,
                    apellido_paterno = :apellido_paterno,
                    apellido_materno = :apellido_materno,
                    correo_institucional = :correo_institucional,
                    telefono = :telefono,
                    semestre_actual = :semestre_actual,
                    grupo_academico = :grupo_academico,
                    id_grupo_academico = :id_grupo_academico,
                    id_carrera = :id_carrera,
                    sede_modalidad = :sede_modalidad,
                    estado = :estado
                  WHERE matricula = :matricula";

    $stmtUpdate = $pdo->prepare($sqlUpdate);

    $pdo->beginTransaction();
    try {
        foreach ($filasModificadas as $alu) {
            $matricula = (string) ($alu['matricula'] ?? '');
            if ($matricula === '') {
                continue;
            }

            $stmtUpdate->execute([
                ':nombre'              => (string) ($alu['nombre'] ?? ''),
                ':apellido_paterno'    => (string) ($alu['apellido_paterno'] ?? ''),
                ':apellido_materno'    => !empty($alu['apellido_materno']) ? (string) $alu['apellido_materno'] : null,
                ':correo_institucional'=> (string) ($alu['correo_institucional'] ?? ''),
                ':telefono'            => (string) ($alu['telefono'] ?? ''),
                ':semestre_actual'     => (int) ($alu['semestre_actual'] ?? 1),
                ':grupo_academico'     => (string) ($alu['grupo_academico'] ?? ''),
                ':id_grupo_academico'  => !empty($alu['id_grupo_academico']) ? (int) $alu['id_grupo_academico'] : null,
                ':id_carrera'          => (int) ($alu['id_carrera'] ?? 1),
                ':sede_modalidad'      => (string) ($alu['sede_modalidad'] ?? 'Escolarizado'),
                ':estado'              => (string) ($alu['estado'] ?? 'Activo'),
                ':matricula'           => $matricula, // Llave WHERE inmutable
            ]);

            $actualizados++;
        }

        $pdo->commit();

        return [
            'exito' => true,
            'actualizados' => $actualizados,
            'errores' => [],
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[CrudActualizacionMasiva] Error en transacción: ' . $e->getMessage());

        return [
            'exito' => false,
            'actualizados' => 0,
            'errores' => ['Error en la base de datos durante la actualización masiva.'],
        ];
    }
}
