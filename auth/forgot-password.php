<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';
require_once '../classes/SMTPSender.php';
require_once '../classes/EmailAccount.php';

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
    $db = Database::getInstance()->getConnection();
    
    // Buscar usuario por email
    $query = "SELECT id, username, email, full_name FROM users WHERE email = :email AND active = 1 LIMIT 1";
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
        
        // Enviar email de recuperación
        $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/../reset-password.html?token=" . urlencode($token);
        
        // Obtener cuenta de email activa
        $emailAccount = new EmailAccount();
        $accounts = $emailAccount->getAll(true);
        
        if (!empty($accounts)) {
            $accountId = $accounts[0]['id'];
            $smtpSender = new SMTPSender();
            
            $subject = "Recuperación de Contraseña - Sistema de Tickets";
            $body = getPasswordResetEmailTemplate($user['full_name'], $reset_link);
            
            $result = $smtpSender->sendEmail($accountId, $email, $subject, $body, true);
            
            if (!$result['success']) {
                error_log("Error al enviar email de recuperación: " . $result['message']);
                // No mostrar error al usuario por seguridad
            }
        } else {
            error_log("No hay cuentas de email configuradas para enviar recuperación de contraseña");
        }
        
        // Log para desarrollo
        error_log("Reset password link for {$email}: {$reset_link}");
    }
    
    // Siempre redirigir con mensaje de éxito (por seguridad)
    header('Location: ../forgot-password.html?success=' . urlencode('Si el email existe en nuestro sistema, recibirá un enlace de recuperación.'));
    exit;
    
} catch (PDOException $e) {
    error_log("Error en forgot-password: " . $e->getMessage());
    header('Location: ../forgot-password.html?error=' . urlencode('Error en el servidor. Por favor intente más tarde.'));
    exit;
}

/**
 * Template para email de recuperación de contraseña
 */
function getPasswordResetEmailTemplate($userName, $resetLink) {
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
            .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 8px 8px; }
            .info-box { background: white; padding: 20px; margin: 20px 0; border-left: 4px solid #667eea; border-radius: 4px; }
            .button { display: inline-block; padding: 14px 28px; background: #667eea; color: white !important; text-decoration: none; border-radius: 6px; margin: 20px 0; font-weight: bold; }
            .button:hover { background: #5568d3; }
            .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 4px; }
            .footer { text-align: center; padding: 20px; color: #6c757d; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🔑 Recuperación de Contraseña</h1>
            </div>
            <div class='content'>
                <p>Hola <strong>" . htmlspecialchars($userName) . "</strong>,</p>
                <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta en el Sistema de Gestión de Tickets.</p>
                
                <div class='info-box'>
                    <p><strong>Para restablecer tu contraseña, haz clic en el siguiente botón:</strong></p>
                    <center>
                        <a href='" . htmlspecialchars($resetLink) . "' class='button'>Restablecer Contraseña</a>
                    </center>
                    <p style='margin-top: 20px; font-size: 13px; color: #6c757d;'>
                        O copia y pega este enlace en tu navegador:<br>
                        <code style='background: #e9ecef; padding: 8px; display: block; margin-top: 8px; word-break: break-all;'>" . htmlspecialchars($resetLink) . "</code>
                    </p>
                </div>
                
                <div class='warning'>
                    <p><strong>⚠️ Importante:</strong></p>
                    <ul style='margin: 10px 0; padding-left: 20px;'>
                        <li>Este enlace es válido por <strong>1 hora</strong></li>
                        <li>Si no solicitaste este cambio, ignora este email</li>
                        <li>Tu contraseña actual seguirá siendo válida hasta que la cambies</li>
                    </ul>
                </div>
                
                <p style='margin-top: 20px;'>Si tienes problemas o no solicitaste este cambio, contacta al administrador del sistema.</p>
            </div>
            <div class='footer'>
                <p>Este es un mensaje automático, por favor no respondas a este email.</p>
                <p>© " . date('Y') . " Sistema de Gestión de Tickets</p>
            </div>
        </div>
    </body>
    </html>
    ";
}
?>

// Made with Bob
