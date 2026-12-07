<?php
/**
 * ASISTENCIA QR - Módulo Docentes
 * Archivo: CrudDocentes.php
 * Responsabilidad: Operaciones CRUD (alta manual, edición y activación/desactivación de estado).
 */

declare(strict_types=1);

require_once __DIR__ . '/FuncionesDocentes.php';

/**
 * Procesa la acción de activar o desactivar a un docente.
 */
function procesarToggleEstado(PDO $pdo): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_toggle_estado'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) $_SESSION[CSRF_CLAVE_ALTA], $tokenEnviado)) {
        return [
            'tipo' => 'error',
            'texto' => 'La sesión del formulario expiró. Recargue la página e intente de nuevo.',
            'seccion' => 'listado',
        ];
    }

    $numDoc = mb_strtoupper(trim(campoPost('numero_docente')), 'UTF-8');
    $stmtBusq = $pdo->prepare('SELECT estado, nombre, apellido_paterno FROM usuarios WHERE numero_identificador = :num AND id_rol = 2 LIMIT 1');
    $stmtBusq->execute([':num' => $numDoc]);
    $docenteFila = $stmtBusq->fetch(PDO::FETCH_ASSOC);

    if ($docenteFila) {
        $nuevoEstado = ($docenteFila['estado'] === 'Activo') ? 'Inactivo' : 'Activo';
        $stmtUpd = $pdo->prepare('UPDATE usuarios SET estado = :nuevo WHERE numero_identificador = :num AND id_rol = 2');
        $stmtUpd->execute([':nuevo' => $nuevoEstado, ':num' => $numDoc]);

        $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));
        $nombreDoc = trim("{$docenteFila['nombre']} {$docenteFila['apellido_paterno']}");
        $accionTxt = ($nuevoEstado === 'Activo') ? 'activar' : 'desactivar';
        $mensajeTxt = ($nuevoEstado === 'Activo')
            ? "Se ha activado correctamente el docente {$nombreDoc}."
            : "Se ha desactivado correctamente el docente {$nombreDoc}.";

        return [
            'tipo'    => 'exito',
            'texto'   => $mensajeTxt,
            'accion'  => $accionTxt,
            'nombre'  => $nombreDoc,
            'seccion' => 'listado',
        ];
    }

    return [
        'tipo'    => 'error',
        'texto'   => 'No fue posible localizar el registro del docente.',
        'accion'  => 'error',
        'nombre'  => '',
        'seccion' => 'listado',
    ];
}

/**
 * Procesa la edición de información de un docente existente.
 */
function procesarEdicionDocente(PDO $pdo): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_editar_docente'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) $_SESSION[CSRF_CLAVE_ALTA], $tokenEnviado)) {
        return [
            'tipo' => 'error',
            'texto' => 'La sesión del formulario expiró. Recargue la página e intente de nuevo.',
            'seccion' => 'listado',
        ];
    }

    $numDoc = mb_strtoupper(trim(campoPost('numero_docente')), 'UTF-8');
    $nom = mb_strtoupper(limpiarTexto(campoPost('nombre')), 'UTF-8');
    $apPat = mb_strtoupper(limpiarTexto(campoPost('apellido_paterno')), 'UTF-8');
    $apMat = mb_strtoupper(limpiarTexto(campoPost('apellido_materno')), 'UTF-8');
    $correo = mb_strtolower(trim(campoPost('correo_institucional')), 'UTF-8');
    $tel = limpiarTexto(campoPost('telefono'));

    if ($numDoc === '' || $nom === '' || $apPat === '' || $apMat === '' || $correo === '' || $tel === '') {
        return [
            'tipo' => 'error',
            'texto' => 'El nombre, apellido paterno, apellido materno, número celular y correo institucional son obligatorios.',
            'seccion' => 'listado',
        ];
    }

    if (!textoPersonaValido($nom, 2, 80)) {
        return [
            'tipo' => 'error',
            'texto' => 'El nombre debe tener entre 2 y 80 caracteres válidos.',
            'seccion' => 'listado',
        ];
    }

    if (!textoPersonaValido($apPat, 2, 60)) {
        return [
            'tipo' => 'error',
            'texto' => 'El apellido paterno debe tener entre 2 y 60 caracteres válidos.',
            'seccion' => 'listado',
        ];
    }

    if (!textoPersonaValido($apMat, 2, 60)) {
        return [
            'tipo' => 'error',
            'texto' => 'El apellido materno debe tener entre 2 y 60 caracteres válidos.',
            'seccion' => 'listado',
        ];
    }

    if (!validarTelefono($tel)) {
        return [
            'tipo' => 'error',
            'texto' => 'El número celular debe tener exactamente 10 dígitos (ej. 972 109 2922), sin incluir la lada +52.',
            'seccion' => 'listado',
        ];
    }
    $tel = formatearTelefonoDocente($tel);

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || !str_ends_with(strtolower($correo), '@itsjc.edu.mx')) {
        return [
            'tipo' => 'error',
            'texto' => 'El correo institucional debe tener un formato válido y terminar en @itsjc.edu.mx.',
            'seccion' => 'listado',
        ];
    }

    // Verificar que no choque con correo de otro usuario
    $stmtCor = $pdo->prepare('SELECT numero_identificador FROM usuarios WHERE correo_institucional = :correo AND numero_identificador != :num LIMIT 1');
    $stmtCor->execute([':correo' => $correo, ':num' => $numDoc]);
    if ($stmtCor->fetch()) {
        return [
            'tipo' => 'error',
            'texto' => "El correo '{$correo}' ya se encuentra registrado por otro usuario.",
            'seccion' => 'listado',
        ];
    }

    // Actualización: identificador e id_rol NUNCA se alteran
    $stmtUpdDoc = $pdo->prepare(
        'UPDATE usuarios
            SET nombre = :nom,
                apellido_paterno = :apPat,
                apellido_materno = :apMat,
                correo_institucional = :correo,
                telefono = :tel
          WHERE numero_identificador = :num AND id_rol = 2'
    );
    $stmtUpdDoc->execute([
        ':nom' => $nom,
        ':apPat' => $apPat,
        ':apMat' => $apMat,
        ':correo' => $correo,
        ':tel' => $tel,
        ':num' => $numDoc,
    ]);

    $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));
    $nombreDoc = trim("{$nom} {$apPat}");
    return [
        'tipo'    => 'exito',
        'texto'   => "Se ha actualizado correctamente el docente {$nombreDoc}.",
        'nombre'  => $nombreDoc,
        'seccion' => 'listado',
    ];
}

/**
 * Procesa el registro individual manual de un nuevo docente.
 */
function procesarAltaIndividual(PDO $pdo, bool $rolDisponible, array &$valores): array
{
    $errores = [];
    $altaExitosa = null;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['accion_toggle_estado']) || isset($_POST['accion_editar_docente']) || isset($_POST['accion_importar'])) {
        return [
            'errores' => $errores,
            'altaExitosa' => $altaExitosa,
        ];
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) $_SESSION[CSRF_CLAVE_ALTA], $tokenEnviado)) {
        $errores['general'] = 'El formulario expiró o el token de seguridad no es válido. Actualice la página e intente de nuevo.';
        return ['errores' => $errores, 'altaExitosa' => $altaExitosa];
    }

    if (!$rolDisponible) {
        $errores['general'] = 'No es posible registrar docentes porque el rol no está disponible en la base de datos.';
        return ['errores' => $errores, 'altaExitosa' => $altaExitosa];
    }

    $campos = ['numero_docente', 'nombre', 'apellido_paterno', 'apellido_materno', 'correo_institucional', 'telefono', 'contrasena'];
    foreach ($campos as $campo) {
        if (!mb_check_encoding(campoPost($campo), 'UTF-8')) {
            $errores['general'] = 'Se detectaron caracteres no válidos en el formulario.';
            return ['errores' => $errores, 'altaExitosa' => $altaExitosa];
        }
    }

    $valores = [
        'numero_docente' => mb_strtoupper(trim(campoPost('numero_docente')), 'UTF-8'),
        'nombre' => mb_strtoupper(limpiarTexto(campoPost('nombre')), 'UTF-8'),
        'apellido_paterno' => mb_strtoupper(limpiarTexto(campoPost('apellido_paterno')), 'UTF-8'),
        'apellido_materno' => mb_strtoupper(limpiarTexto(campoPost('apellido_materno')), 'UTF-8'),
        'correo_institucional' => mb_strtolower(trim(campoPost('correo_institucional')), 'UTF-8'),
        'telefono' => limpiarTexto(campoPost('telefono')),
        'contrasena' => trim(campoPost('contrasena')),
    ];

    $errorNumeroDocente = obtenerErrorNumeroDocente($valores['numero_docente']);
    if ($errorNumeroDocente !== null) {
        $errores['numero_docente'] = $errorNumeroDocente;
    }

    if ($valores['nombre'] === '' || !textoPersonaValido($valores['nombre'], 2, 80)) {
        $errores['nombre'] = 'El nombre es obligatorio y debe tener entre 2 y 80 caracteres.';
    }

    if ($valores['apellido_paterno'] === '' || !textoPersonaValido($valores['apellido_paterno'], 2, 60)) {
        $errores['apellido_paterno'] = 'El apellido paterno es obligatorio (2-60 caracteres).';
    }

    if ($valores['apellido_materno'] === '' || !textoPersonaValido($valores['apellido_materno'], 2, 60)) {
        $errores['apellido_materno'] = 'El apellido materno es obligatorio (2-60 caracteres).';
    }

    if ($valores['correo_institucional'] === '' || filter_var($valores['correo_institucional'], FILTER_VALIDATE_EMAIL) === false) {
        $errores['correo_institucional'] = 'Ingrese una dirección de correo institucional válida.';
    } elseif (!str_ends_with(strtolower($valores['correo_institucional']), '@itsjc.edu.mx')) {
        $errores['correo_institucional'] = 'El correo institucional debe terminar exactamente en @itsjc.edu.mx.';
    }

    if ($valores['telefono'] === '') {
        $errores['telefono'] = 'El número celular es obligatorio.';
    } elseif (!validarTelefono($valores['telefono'])) {
        $errores['telefono'] = 'El número celular debe tener exactamente 10 dígitos (ej. 972 109 2922), sin lada +52.';
    } else {
        $valores['telefono'] = formatearTelefonoDocente($valores['telefono']);
    }

    if ($valores['contrasena'] === '') {
        $errores['contrasena'] = 'La contraseña es obligatoria.';
    } elseif (mb_strlen($valores['contrasena'], 'UTF-8') < 6) {
        $errores['contrasena'] = 'La contraseña debe tener al menos 6 caracteres.';
    }

    if (empty($errores)) {
        try {
            $stmtDup = $pdo->prepare(
                'SELECT numero_identificador AS numero_docente, correo_institucional
                   FROM usuarios
                  WHERE numero_identificador = :numero OR correo_institucional = :correo'
            );
            $stmtDup->execute([
                ':numero' => $valores['numero_docente'],
                ':correo' => $valores['correo_institucional'],
            ]);
            $coincidencias = $stmtDup->fetchAll();

            foreach ($coincidencias as $fila) {
                if (mb_strtoupper(trim((string) $fila['numero_docente']), 'UTF-8') === $valores['numero_docente']) {
                    $errores['numero_docente'] = 'Ya existe un usuario registrado con este número de docente.';
                }
                if (mb_strtolower(trim((string) $fila['correo_institucional']), 'UTF-8') === $valores['correo_institucional']) {
                    $errores['correo_institucional'] = 'Este correo institucional ya está registrado.';
                }
            }
            if (!empty($coincidencias) && empty($errores)) {
                $errores['general'] = 'El número de docente o el correo ya se encuentran registrados.';
            }
        } catch (PDOException $ex) {
            error_log('[AltaDocentes] Error al verificar duplicados: ' . $ex->getMessage());
            $errores['general'] = 'No fue posible verificar los datos en este momento. Intente nuevamente.';
        }
    }

    if (empty($errores)) {
        $contrasenaCreada = $valores['contrasena'];
        $contrasenaHash = password_hash($contrasenaCreada, PASSWORD_DEFAULT);

        try {
            $stmtInsert = $pdo->prepare(
                'INSERT INTO usuarios (
                    numero_identificador, id_rol, nombre, apellido_paterno, apellido_materno,
                    telefono, correo_institucional, contrasena_hash, contrasena_visible, estado
                ) VALUES (
                    :numero_identificador, :id_rol, :nombre, :apellido_paterno, :apellido_materno,
                    :telefono, :correo_institucional, :contrasena_hash, :contrasena_visible, :estado
                )'
            );
            $stmtInsert->execute([
                ':numero_identificador' => $valores['numero_docente'],
                ':id_rol' => ID_ROL_DOCENTE,
                ':nombre' => $valores['nombre'],
                ':apellido_paterno' => $valores['apellido_paterno'],
                ':apellido_materno' => $valores['apellido_materno'],
                ':telefono' => $valores['telefono'],
                ':correo_institucional' => $valores['correo_institucional'],
                ':contrasena_hash' => $contrasenaHash,
                ':contrasena_visible' => $contrasenaCreada,
                ':estado' => 'Activo',
            ]);

            $altaExitosa = [
                'numero_docente' => $valores['numero_docente'],
                'nombre_completo' => trim($valores['nombre'] . ' ' . $valores['apellido_paterno'] . ' ' . $valores['apellido_materno']),
                'correo' => $valores['correo_institucional'],
                'contrasena' => $contrasenaCreada,
            ];

            $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));
            $valores = array_fill_keys(array_keys($valores), '');
        } catch (PDOException $ex) {
            if ((string) $ex->getCode() === '23000') {
                $errores['general'] = 'El número de docente o el correo ya se encuentran registrados.';
            } else {
                error_log('[AltaDocentes] Error al insertar docente: ' . $ex->getMessage());
                $errores['general'] = 'No fue posible registrar al docente. Intente nuevamente.';
            }
        }
    }

    return [
        'errores' => $errores,
        'altaExitosa' => $altaExitosa,
    ];
}

/**
 * Procesa la acción de dar de baja a un docente en estado Inactivo.
 * Desvincula al docente de sus asignaciones académicas activas, manteniendo su historial íntegro.
 */
function procesarBajaDocente(PDO $pdo): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_baja_docente'])) {
        return null;
    }

    $tokenEnviado = campoPost('csrf_token');
    if ($tokenEnviado === '' || !hash_equals((string) ($_SESSION[CSRF_CLAVE_ALTA] ?? ''), $tokenEnviado)) {
        return [
            'tipo'    => 'error',
            'texto'   => 'La sesión del formulario expiró. Recargue la página e intente de nuevo.',
            'seccion' => 'listado',
        ];
    }

    $numDoc = mb_strtoupper(trim(campoPost('numero_docente')), 'UTF-8');
    if ($numDoc === '') {
        return [
            'tipo'    => 'error',
            'texto'   => 'El identificador del docente es requerido para procesar la baja.',
            'seccion' => 'listado',
        ];
    }

    $stmtBusq = $pdo->prepare('SELECT estado, nombre, apellido_paterno, apellido_materno FROM usuarios WHERE numero_identificador = :num AND id_rol = 2 LIMIT 1');
    $stmtBusq->execute([':num' => $numDoc]);
    $docenteFila = $stmtBusq->fetch(PDO::FETCH_ASSOC);

    if (!$docenteFila) {
        return [
            'tipo'    => 'error',
            'texto'   => 'No fue posible localizar el registro del docente.',
            'seccion' => 'listado',
        ];
    }

    if ($docenteFila['estado'] !== 'Inactivo') {
        return [
            'tipo'    => 'error',
            'texto'   => 'Solo es posible procesar la baja de docentes que se encuentren en estado Inactivo.',
            'seccion' => 'listado',
        ];
    }

    $nombreCompleto = trim($docenteFila['nombre'] . ' ' . $docenteFila['apellido_paterno'] . ($docenteFila['apellido_materno'] ? ' ' . $docenteFila['apellido_materno'] : ''));
    $nombreIdentificado = "{$nombreCompleto} ({$numDoc})";

    try {
        $pdo->beginTransaction();

        // 1. Obtener asignaciones activas en grupos
        $stmtAsig = $pdo->prepare("SELECT id_asignacion_docente FROM asignaciones_docente WHERE numero_docente = :num AND estado = 'Activa'");
        $stmtAsig->execute([':num' => $numDoc]);
        $asignacionesActivas = $stmtAsig->fetchAll(PDO::FETCH_ASSOC);

        // 2. Si cuenta con asignaciones activas, desactivarlas
        if (!empty($asignacionesActivas)) {
            $stmtBajaAsig = $pdo->prepare("UPDATE asignaciones_docente SET estado = 'Inactiva' WHERE numero_docente = :num AND estado = 'Activa'");
            $stmtBajaAsig->execute([':num' => $numDoc]);
        }

        // 3. Confirmar que permanezca en Inactivo
        $stmtUpd = $pdo->prepare("UPDATE usuarios SET estado = 'Inactivo' WHERE numero_identificador = :num AND id_rol = 2");
        $stmtUpd->execute([':num' => $numDoc]);

        $pdo->commit();

        $_SESSION[CSRF_CLAVE_ALTA] = bin2hex(random_bytes(32));

        $cantDesvinculadas = count($asignacionesActivas);
        $detalleMsg = $cantDesvinculadas > 0
            ? " Se ha desvinculado de {$cantDesvinculadas} grupo(s) asignado(s). Tendrá que volver a ser asignado en Asignaciones si se reincorpora."
            : " No contaba con asignaciones grupales activas.";

        return [
            'tipo'    => 'exito',
            'accion'  => 'baja',
            'nombre'  => $nombreIdentificado,
            'texto'   => "Se ha dado de baja correctamente al docente {$nombreIdentificado}.{$detalleMsg}",
            'seccion' => 'listado',
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[BD Error] Error en procesarBajaDocente: ' . $e->getMessage());

        return [
            'tipo'    => 'error',
            'texto'   => 'Ocurrió un error en el servidor al intentar procesar la baja del docente.',
            'seccion' => 'listado',
        ];
    }
}

/**
 * Procesa el cambio o asignación de contraseña de un docente por parte de la Coordinación.
 */
function procesarCambioContrasenaDocente(PDO $pdo): ?array
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['accion_cambiar_contrasena_docente'])) {
        return null;
    }

    $token = trim((string) ($_POST['csrf_token'] ?? ''));
    if ($token === '' || empty($_SESSION[CSRF_CLAVE_ALTA]) || !hash_equals((string) $_SESSION[CSRF_CLAVE_ALTA], $token)) {
        return ['tipo' => 'error', 'texto' => 'Token de seguridad inválido. Recargue la página.'];
    }

    $numeroDocente = trim((string) ($_POST['numero_docente'] ?? ''));
    $nuevaContrasena = trim((string) ($_POST['nueva_contrasena'] ?? ''));

    if ($numeroDocente === '') {
        return ['tipo' => 'error', 'texto' => 'Identificador de docente no especificado.'];
    }

    if ($nuevaContrasena === '' || mb_strlen($nuevaContrasena, 'UTF-8') < 6) {
        return ['tipo' => 'error', 'texto' => 'La contraseña debe tener al menos 6 caracteres.'];
    }

    if (mb_strlen($nuevaContrasena, 'UTF-8') > 72) {
        return ['tipo' => 'error', 'texto' => 'La contraseña no puede exceder los 72 caracteres.'];
    }

    try {
        $stmtDoc = $pdo->prepare('SELECT nombre, apellido_paterno, apellido_materno FROM usuarios WHERE numero_identificador = :id AND id_rol = :id_rol LIMIT 1');
        $stmtDoc->execute([':id' => $numeroDocente, ':id_rol' => ID_ROL_DOCENTE]);
        $doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

        if (!$doc) {
            return ['tipo' => 'error', 'texto' => 'El docente especificado no existe o no tiene el rol asignado.'];
        }

        $nombreCompleto = trim($doc['nombre'] . ' ' . $doc['apellido_paterno'] . ' ' . ($doc['apellido_materno'] ?? ''));
        $nuevoHash = password_hash($nuevaContrasena, PASSWORD_DEFAULT);

        $stmtUpd = $pdo->prepare('UPDATE usuarios SET contrasena_hash = :hash, contrasena_visible = :visible WHERE numero_identificador = :id AND id_rol = :id_rol');
        $stmtUpd->execute([
            ':hash'    => $nuevoHash,
            ':visible' => $nuevaContrasena,
            ':id'      => $numeroDocente,
            ':id_rol'  => ID_ROL_DOCENTE,
        ]);

        return [
            'tipo'   => 'exito',
            'nombre' => $nombreCompleto,
        ];
    } catch (PDOException $e) {
        error_log('[CrudDocentes] Error al cambiar contraseña de docente: ' . $e->getMessage());
        return ['tipo' => 'error', 'texto' => 'Error al actualizar la contraseña del docente. Intente nuevamente.'];
    }
}
