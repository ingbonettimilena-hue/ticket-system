<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../reset-password.html?error=' . urlencode('Método no permitido'));
    exit;
}

// Obtener datos del formulario
$token = trim($_POST['token'] ?? '');
$password = trim($_POST['password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

// Validar token vacío
if (empty($token)) {
    header('Location: ../reset-password.html?error=' . urlencode('Token no válido'));
    exit;
}

// Validar contraseña vacía
if (empty($password)) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('Por favor ingrese una contraseña'));
    exit;
}

// Validar longitud mínima
if (strlen($password) < 8) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('La contraseña debe tener al menos 8 caracteres'));
    exit;
}

// Validar requisitos de contraseña
if (!preg_match('/[a-z]/', $password)) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('La contraseña debe contener al menos una letra minúscula'));
    exit;
}

if (!preg_match('/[A-Z]/', $password)) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('La contraseña debe contener al menos una letra mayúscula'));
    exit;
}

if (!preg_match('/[0-9]/', $password)) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('La contraseña debe contener al menos un número'));
    exit;
}

// Validar que las contraseñas coincidan
if ($password !== $confirmPassword) {
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('Las contraseñas no coinciden'));
    exit;
}

try {
    // Conectar a la base de datos
    $db = Database::getInstance()->getConnection();
    
    // Buscar usuario con el token válido
    $query = "SELECT id, username, email, full_name, reset_token, reset_token_expires 
              FROM users 
              WHERE reset_token IS NOT NULL 
              AND reset_token_expires > NOW() 
              AND active = 1";
    
    $stmt = $db->prepare($query);
    $stmt->execute();
    
    $user = null;
    
    // Verificar el token hasheado
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if (password_verify($token, $row['reset_token'])) {
            $user = $row;
            break;
        }
    }
    
    if (!$user) {
        header('Location: ../reset-password.html?error=' . urlencode('Token inválido o expirado. Por favor solicite un nuevo enlace de recuperación.'));
        exit;
    }
    
    // Hashear la nueva contraseña
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // Actualizar contraseña y limpiar token
    $updateQuery = "UPDATE users SET 
                    password = :password,
                    reset_token = NULL,
                    reset_token_expires = NULL,
                    updated_at = NOW()
                    WHERE id = :id";
    
    $stmt = $db->prepare($updateQuery);
    $stmt->bindParam(':password', $hashedPassword);
    $stmt->bindParam(':id', $user['id']);
    
    if ($stmt->execute()) {
        // Log de actividad
        error_log("Password reset successful for user: {$user['email']}");
        
        // Redirigir al login con mensaje de éxito
        header('Location: ../login.html?success=' . urlencode('Contraseña restablecida exitosamente. Ya puede iniciar sesión con su nueva contraseña.'));
        exit;
    } else {
        header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('Error al actualizar la contraseña. Por favor intente nuevamente.'));
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Error en reset-password: " . $e->getMessage());
    header('Location: ../reset-password.html?token=' . urlencode($token) . '&error=' . urlencode('Error en el servidor. Por favor intente más tarde.'));
    exit;
}
?>

// Made with Bob
