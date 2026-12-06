<?php
$host     = 'localhost';
$db       = getenv('DB_NAME') ?: 'control_asistencia_ingles_test';
$user     = 'root';
$password = '';
$charset  = 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,      
    PDO::ATTR_EMULATE_PREPARES   => false,                  
];

try {
    $conexion = new PDO($dsn, $user, $password, $options);
    $pdo = $conexion;
} catch (PDOException $e) {
    error_log('[BD Error] Fallo de conexión: ' . $e->getMessage());
    http_response_code(500);
    die('Error de servicio: No se pudo conectar con la base de datos. Por favor, contacte al administrador.');
}
