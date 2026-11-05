<?php
/**
 * PLATAFORMA DE LENGUAS EXTRANJERAS (PLE)
 * Archivo: ple_backend/controladores/TemaControlador.php
 *
 * Responsabilidad: Recibir y procesar las peticiones POST del formulario modal
 * de temas desde el aula virtual del docente (`ple_frontend/docente/aula.php`).
 */

declare(strict_types=1);

// 1. Verificar sesión del docente
require_once __DIR__ . '/../../includes/auth_docente.php';

// 2. Conexión a Base de Datos y Modelo Tema
require_once __DIR__ . '/../../config/conexion.php';
require_once __DIR__ . '/../modelos/Tema.php';

// 3. Procesar petición POST para crear un nuevo tema
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $idCurso    = filter_input(INPUT_POST, 'id_curso', FILTER_VALIDATE_INT);
    $tituloTema = trim((string) (filter_input(INPUT_POST, 'titulo_tema', FILTER_DEFAULT) ?? ''));

    if ($idCurso && $idCurso > 0 && $tituloTema !== '') {
        Tema::crear($pdo, $idCurso, $tituloTema);
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }

    if ($idCurso && $idCurso > 0) {
        header('Location: ../../ple_frontend/docente/aula.php?id=' . $idCurso);
        exit;
    }
}

header('Location: ../../ple_frontend/docente/index.php');
exit;

