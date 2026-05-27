<?php
session_start();

// Destruir todas las variables de sesión
$_SESSION = array();

// Destruir la cookie de sesión si existe
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destruir la cookie de "recordarme" si existe
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time() - 3600, '/');
}

// Destruir la sesión
session_destroy();

// Redirigir al login con mensaje de éxito
header('Location: ../login.html?success=' . urlencode('Sesión cerrada exitosamente'));
exit;
?>

// Made with Bob
