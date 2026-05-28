<?php
/**
 * Cerrar Sesión
 */

session_start();

// Registrar actividad antes de cerrar sesión
if (isset($_SESSION['user_id'])) {
    $logFile = __DIR__ . '/../logs/activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $userId = $_SESSION['user_id'];
    $username = $_SESSION['username'] ?? 'unknown';
    $logMessage = "[{$timestamp}] [info] [User: {$userId}] Usuario {$username} cerró sesión" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la cookie de sesión si existe
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destruir la sesión
session_destroy();

// Redirigir al login
header('Location: ../login.html?success=' . urlencode('Sesión cerrada correctamente'));
exit;

// Made with Bob
