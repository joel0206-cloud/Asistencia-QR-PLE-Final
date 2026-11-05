<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/TemaControlador.php
 *
 * Responsabilidad: Recibir y procesar las peticiones POST del formulario modal
 * de temas desde el aula virtual del docente (`ple_frontend/docente/aula.php`),
 * tomando el curso y docente exclusivamente desde la sesión del servidor.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../fachadas/Curso.php';
require_once __DIR__ . '/../modelos/Tema.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idCurso       = (int) ($_SESSION['ple_curso_activo_id'] ?? 0);
    $numeroDocente = (string) ($usuarioSesion['numero_docente'] ?? '');

    $tituloRaw      = $_POST['titulo'] ?? $_POST['titulo_tema'] ?? '';
    $titulo         = trim((string) $tituloRaw);
    $descripcionRaw = trim((string) ($_POST['descripcion'] ?? ''));
    $descripcion    = $descripcionRaw !== '' ? $descripcionRaw : null;

    $orden = filter_input(INPUT_POST, 'orden', FILTER_VALIDATE_INT);
    $orden = ($orden !== false && $orden !== null && $orden > 0) ? $orden : 1;

    if ($idCurso > 0 && $titulo !== '' && Curso::perteneceADocente($pdo, $idCurso, $numeroDocente)) {
        Tema::crear($pdo, $idCurso, $titulo, $descripcion, $orden);
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }

    if ($idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;
