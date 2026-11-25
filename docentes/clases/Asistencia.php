<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth_docente.php';

// Redirección centralizada: el pase de lista ahora está integrado en Mis Grupos
$query = $_SERVER['QUERY_STRING'] ?? '';
$destino = '../grupos/Index.php?tab=asistencia' . ($query !== '' ? '&' . $query : '');
header('Location: ' . $destino, true, 302);
exit;
