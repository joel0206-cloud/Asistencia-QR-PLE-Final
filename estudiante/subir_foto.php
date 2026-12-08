<?php
/**
 * ASISTENCIA QR - Portal Estudiantil
 * Archivo: estudiante/subir_foto.php
 * Responsabilidad: Subir, reemplazar o eliminar de forma segura la fotografía de perfil del alumno autenticado.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/notificaciones.php';
require_once __DIR__ . '/../config/conexion.php';

iniciarSesionSegura();

if (!estaAutenticado()) {
    redirigirLogin();
}

$usuarioSesion = obtenerUsuarioSesion();
if ($usuarioSesion === null) {
    redirigirLogin();
}

// 1. Verificar dinámicamente que el usuario autenticado tenga rol Alumno
$stmtRol = $pdo->prepare("SELECT id_rol FROM roles WHERE LOWER(TRIM(nombre)) = 'alumno'");
$stmtRol->execute();
$idRolAlumno = (int) $stmtRol->fetchColumn();

if ((int) $usuarioSesion['id_rol'] !== $idRolAlumno) {
    redirigirLogin();
}

// 2. Solo se aceptan peticiones POST
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirigirPRG('mi_informacion.php');
}

// 3. Validar token CSRF
$token = (string) ($_POST['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || $token === '' || !hash_equals((string) $_SESSION['csrf_token'], $token)) {
    notificarError('El formulario expiró. Recarga la página e inténtalo de nuevo.');
    redirigirPRG('mi_informacion.php');
}

$matricula = (string) ($usuarioSesion['matricula'] ?? $usuarioSesion['usuario_id'] ?? '');
if ($matricula === '') {
    redirigirLogin();
}

// 4. Comprobar que el alumno siga activo y obtener foto actual
$stmtAlumno = $pdo->prepare('SELECT matricula, estado, imagen_alumno FROM alumnos WHERE matricula = :mat LIMIT 1');
$stmtAlumno->execute([':mat' => $matricula]);
$alumno = $stmtAlumno->fetch(PDO::FETCH_ASSOC);

if (!$alumno || strtolower((string) $alumno['estado']) !== 'activo') {
    $_SESSION = [];
    session_destroy();
    session_start();
    notificarError('Tu registro de estudiante se encuentra inactivo. La sesión ha sido finalizada.');
    header('Location: ../login.php');
    exit;
}

$directorioBase = realpath(__DIR__ . '/../assets/img/alumnos');
if ($directorioBase === false) {
    $rutaCrear = __DIR__ . '/../assets/img/alumnos';
    if (!is_dir($rutaCrear) && !mkdir($rutaCrear, 0755, true) && !is_dir($rutaCrear)) {
        notificarError('No se pudo preparar el directorio de imágenes en el servidor.');
        redirigirPRG('mi_informacion.php');
    }
    $directorioBase = realpath($rutaCrear);
}

/**
 * Elimina de forma segura un archivo previo dentro de assets/img/alumnos/.
 */
function eliminarArchivoFotoAnterior(?string $rutaRelativa, string $directorioBase): void
{
    if ($rutaRelativa === null || trim($rutaRelativa) === '') {
        return;
    }

    $nombreArchivo = basename($rutaRelativa);
    if ($nombreArchivo === '' || $nombreArchivo === '.' || $nombreArchivo === '..') {
        return;
    }

    $rutaCompleta = realpath($directorioBase . DIRECTORY_SEPARATOR . $nombreArchivo);
    if ($rutaCompleta !== false && strpos($rutaCompleta, $directorioBase . DIRECTORY_SEPARATOR) === 0 && is_file($rutaCompleta)) {
        @unlink($rutaCompleta);
    }
}

$accion = strtolower(trim((string) ($_POST['accion'] ?? 'subir')));

// 5. Acción: Eliminar fotografía actual
if ($accion === 'eliminar') {
    try {
        $fotoAnterior = isset($alumno['imagen_alumno']) ? (string) $alumno['imagen_alumno'] : null;

        $stmtDel = $pdo->prepare('UPDATE alumnos SET imagen_alumno = NULL WHERE matricula = :mat LIMIT 1');
        $stmtDel->execute([':mat' => $matricula]);

        if ($directorioBase !== false) {
            eliminarArchivoFotoAnterior($fotoAnterior, $directorioBase);
        }

        unset($_SESSION['imagen_alumno']);
        notificarEliminacionExitosa('la fotografía de perfil', 'del estudiante');
    } catch (PDOException $e) {
        error_log('[Subir Foto Alumno] Error al eliminar: ' . $e->getMessage());
        notificarError('Ocurrió un error al eliminar tu fotografía de perfil. Inténtalo nuevamente.');
    }

    redirigirPRG('mi_informacion.php');
}

// 6. Acción: Subir o reemplazar fotografía de perfil
if (!isset($_FILES['foto_perfil']) || !is_array($_FILES['foto_perfil'])) {
    notificarError('No se recibió ninguna imagen. Selecciona un archivo válido.');
    redirigirPRG('mi_informacion.php');
}

$archivo = $_FILES['foto_perfil'];
$codigoError = (int) ($archivo['error'] ?? UPLOAD_ERR_NO_FILE);

if ($codigoError !== UPLOAD_ERR_OK) {
    $mensajesError = [
        UPLOAD_ERR_INI_SIZE   => 'La imagen supera el tamaño máximo permitido por el servidor.',
        UPLOAD_ERR_FORM_SIZE  => 'La imagen supera el tamaño máximo permitido por el formulario.',
        UPLOAD_ERR_PARTIAL    => 'La imagen se subió de forma incompleta. Inténtalo de nuevo.',
        UPLOAD_ERR_NO_FILE    => 'Debes seleccionar una imagen antes de guardar.',
    ];
    notificarError($mensajesError[$codigoError] ?? 'No se pudo procesar la imagen seleccionada.');
    redirigirPRG('mi_informacion.php');
}

$tamanoArchivo = (int) ($archivo['size'] ?? 0);
if ($tamanoArchivo <= 0) {
    notificarError('El archivo seleccionado está vacío o no es válido.');
    redirigirPRG('mi_informacion.php');
}

$rutaTemporal = (string) ($archivo['tmp_name'] ?? '');
if ($rutaTemporal === '' || !is_uploaded_file($rutaTemporal)) {
    notificarError('Archivo de carga no válido.');
    redirigirPRG('mi_informacion.php');
}

// Verificar MIME real e integridad de imagen
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeReal = (string) $finfo->file($rutaTemporal);
$mimesPermitidos = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!isset($mimesPermitidos[$mimeReal])) {
    notificarError('Formato de imagen no permitido. Usa únicamente JPG, PNG o WEBP.');
    redirigirPRG('mi_informacion.php');
}

$infoImagen = @getimagesize($rutaTemporal);
if ($infoImagen === false || empty($infoImagen[0]) || empty($infoImagen[1])) {
    notificarError('El archivo seleccionado no es una imagen válida.');
    redirigirPRG('mi_informacion.php');
}

$matriculaSegura = preg_replace('/[^A-Za-z0-9_-]/', '', $matricula) ?: 'alumno';
$nombreNuevo = 'alumno_' . $matriculaSegura . '_' . bin2hex(random_bytes(6)) . '.webp';
$rutaDestinoFisica = $directorioBase . DIRECTORY_SEPARATOR . $nombreNuevo;
$rutaRelativaBD = 'assets/img/alumnos/' . $nombreNuevo;

if (!function_exists('imagewebp')) {
    notificarError('El servidor no tiene habilitada la conversión a WebP.');
    redirigirPRG('mi_informacion.php');
}

$imagenOrigen = match ($mimeReal) {
    'image/jpeg' => @imagecreatefromjpeg($rutaTemporal),
    'image/png'  => @imagecreatefrompng($rutaTemporal),
    'image/webp' => @imagecreatefromwebp($rutaTemporal),
    default      => false,
};

if ($imagenOrigen === false) {
    notificarError('No se pudo procesar la imagen seleccionada.');
    redirigirPRG('mi_informacion.php');
}

// Corregir orientación EXIF en fotografías JPEG tomadas desde móvil
if ($mimeReal === 'image/jpeg' && function_exists('exif_read_data')) {
    $exif = @exif_read_data($rutaTemporal);
    $orientacion = (int) ($exif['Orientation'] ?? 1);
    if ($orientacion === 3) {
        $rotada = imagerotate($imagenOrigen, 180, 0);
        if ($rotada !== false) {
            unset($imagenOrigen);
            $imagenOrigen = $rotada;
        }
    } elseif ($orientacion === 6) {
        $rotada = imagerotate($imagenOrigen, -90, 0);
        if ($rotada !== false) {
            unset($imagenOrigen);
            $imagenOrigen = $rotada;
        }
    } elseif ($orientacion === 8) {
        $rotada = imagerotate($imagenOrigen, 90, 0);
        if ($rotada !== false) {
            unset($imagenOrigen);
            $imagenOrigen = $rotada;
        }
    }
}

$anchoOrig = imagesx($imagenOrigen);
$altoOrig  = imagesy($imagenOrigen);
$ladoMax   = 800;

if ($anchoOrig > $ladoMax || $altoOrig > $ladoMax) {
    $escala = min($ladoMax / $anchoOrig, $ladoMax / $altoOrig);
    $anchoFinal = max(1, (int) round($anchoOrig * $escala));
    $altoFinal  = max(1, (int) round($altoOrig * $escala));
} else {
    $anchoFinal = $anchoOrig;
    $altoFinal  = $altoOrig;
}

$lienzo = imagecreatetruecolor($anchoFinal, $altoFinal);
if ($lienzo === false) {
    $imagenOrigen = null;
    notificarError('No se pudo optimizar la imagen seleccionada.');
    redirigirPRG('mi_informacion.php');
}

imagealphablending($lienzo, false);
imagesavealpha($lienzo, true);
$transparente = imagecolorallocatealpha($lienzo, 0, 0, 0, 127);
imagefilledrectangle($lienzo, 0, 0, $anchoFinal, $altoFinal, $transparente);
imagecopyresampled($lienzo, $imagenOrigen, 0, 0, 0, 0, $anchoFinal, $altoFinal, $anchoOrig, $altoOrig);
$imagenOrigen = null;

$guardadoWebp = @imagewebp($lienzo, $rutaDestinoFisica, 85);
$lienzo = null;

if (!$guardadoWebp || !is_file($rutaDestinoFisica)) {
    @unlink($rutaDestinoFisica);
    notificarError('No se pudo guardar la imagen en formato WebP. Inténtalo de nuevo.');
    redirigirPRG('mi_informacion.php');
}

try {
    $fotoAnterior = isset($alumno['imagen_alumno']) ? (string) $alumno['imagen_alumno'] : null;

    $stmtUpd = $pdo->prepare('UPDATE alumnos SET imagen_alumno = :img WHERE matricula = :mat LIMIT 1');
    $stmtUpd->execute([
        ':img' => $rutaRelativaBD,
        ':mat' => $matricula,
    ]);

    eliminarArchivoFotoAnterior($fotoAnterior, $directorioBase);
    $_SESSION['imagen_alumno'] = $rutaRelativaBD;

    notificarActualizacionExitosa('la fotografía de perfil', 'del estudiante');
} catch (PDOException $e) {
    @unlink($rutaDestinoFisica);
    error_log('[Subir Foto Alumno] Error BD: ' . $e->getMessage());
    notificarError('No se pudo actualizar tu fotografía de perfil. Inténtalo nuevamente.');
}

redirigirPRG('mi_informacion.php');
