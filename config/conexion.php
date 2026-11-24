<?php
/**
 * Conexión a la Base de Datos - ASISTENCIA QR
 * Compatible con PHP 8.2+ y MariaDB/MySQL
 */

$host     = 'localhost';
$db       = getenv('DB_NAME') ?: 'control_asistencia_ingles_test';
$user     = 'root';
$password = '';
$charset  = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en caso de error
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Devuelve arrays asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Consultas preparadas reales (mayor seguridad)
];

try {
    $conexion = new PDO($dsn, $user, $password, $options);
    $pdo = $conexion;
} catch (PDOException $e) {
    // Registrar el error detallado internamente en los logs del servidor
    error_log('[BD Error] Fallo de conexión: ' . $e->getMessage());

    // Respuesta genérica y segura al usuario sin exponer credenciales
    http_response_code(500);
    die('Error de servicio: No se pudo conectar con la base de datos. Por favor, contacte al administrador.');
}
