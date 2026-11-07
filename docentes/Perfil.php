<?php
declare(strict_types=1);

// Redirige canónicamente a la nueva ubicación modular en perfil/Index.php
require_once __DIR__ . '/../includes/auth_docente.php';
$queryString = $_SERVER['QUERY_STRING'] ?? '';
$urlDestino = 'perfil/Index.php' . ($queryString !== '' ? '?' . $queryString : '');
header('Location: ' . $urlDestino, true, 301);
exit;
