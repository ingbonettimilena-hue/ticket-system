<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot-password.html?error=' . urlencode('Método no permitido'));
    exit;
}

// Obtener email del formulario
$email = trim($_POST['email'] ?? '');

// Validar email vacío
if (empty($email)) {
    header('Location: ../forgot-password.html?error=' . urlencode('Por favor ingrese su email'));
    exit;
}

// Validar formato de email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../forgot-password.html?error=' . urlencode('Email inválido'));
    exit;
}

try {
    // Conectar a la base de datos
    $database = new Database();
    $db = $database->getConnection();
    
    // Buscar usuario por email
    $query = "SELECT id, username, email, first_name, last_name FROM users WHERE email = :email AND status = 'active' LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Por seguridad, siempre mostrar el mismo mensaje aunque el email no exista
    if ($user) {
        // Generar token de recuperación
        $token = bin2hex(random_bytes(32));
        $token_hash = password_hash($token, PASSWORD_DEFAULT);
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Guardar token en la base de datos
        $updateQuery = "UPDATE users SET 
                        reset_token = :token,
                        reset_token_expires = :expires
                        WHERE id = :id";
        
        $stmt = $db->prepare($updateQuery);
        $stmt->bindParam(':token', $token_hash);
        $stmt->bindParam(':expires', $expires);
        $stmt->bindParam(':id', $user['id']);
        $stmt->execute();
        
        // En producción, aquí se enviaría un email con el enlace de recuperación
        // Por ahora, solo registramos en el log
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . "/reset-password.html?token=" . $token;
        error_log("Reset password link for {$email}: {$reset_link}");
        
        // TODO: Implementar envío de email
        // mail($email, "Recuperación de contraseña", "Use este enlace para restablecer su contraseña: {$reset_link}");
    }
    
    // Siempre redirigir con mensaje de éxito (por seguridad)
    header('Location: ../login.html?success=' . urlencode('Si el email existe en nuestro sistema, recibirá un enlace de recuperación.'));
    exit;
    
} catch (PDOException $e) {
    error_log("Error en forgot-password: " . $e->getMessage());
    header('Location: ../forgot-password.html?error=' . urlencode('Error en el servidor. Por favor intente más tarde.'));
    exit;
}
?>

// Made with Bob
