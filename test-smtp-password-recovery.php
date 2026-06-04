<?php
/**
 * Script de prueba para envío de email de recuperación de contraseña
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/SMTPSender.php';

echo "=== Test de Envío de Email de Recuperación de Contraseña ===\n\n";

try {
    $db = Database::getInstance()->getConnection();
    $emailAccount = new EmailAccount();
    $smtpSender = new SMTPSender();
    
    // 1. Verificar cuentas de email activas
    echo "1. Verificando cuentas de email activas...\n";
    $accounts = $emailAccount->getAll(true);
    
    if (empty($accounts)) {
        echo "   ✗ ERROR: No hay cuentas de email activas configuradas\n";
        echo "   Configure una cuenta en Configuración > Cuentas de Email\n";
        exit(1);
    }
    
    echo "   ✓ Encontradas " . count($accounts) . " cuenta(s) activa(s)\n";
    $account = $accounts[0];
    echo "   Usando cuenta: {$account['name']} ({$account['email']})\n\n";
    
    // 2. Solicitar email de prueba
    echo "2. Ingrese el email de destino para la prueba: ";
    $testEmail = trim(fgets(STDIN));
    
    if (empty($testEmail) || !filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
        echo "   ✗ ERROR: Email inválido\n";
        exit(1);
    }
    
    echo "   ✓ Email válido: $testEmail\n\n";
    
    // 3. Generar token de prueba
    echo "3. Generando token de recuperación...\n";
    $token = bin2hex(random_bytes(32));
    $reset_link = "http://localhost/ticket-system/reset-password.html?token=" . urlencode($token);
    echo "   ✓ Token generado\n";
    echo "   Link: $reset_link\n\n";
    
    // 4. Preparar email
    echo "4. Preparando email de recuperación...\n";
    $subject = "Recuperación de Contraseña - Sistema de Tickets (PRUEBA)";
    $body = getPasswordResetEmailTemplate("Usuario de Prueba", $reset_link);
    echo "   ✓ Email preparado\n\n";
    
    // 5. Intentar enviar email
    echo "5. Enviando email...\n";
    echo "   Esto puede tomar unos segundos...\n";
    
    $result = $smtpSender->sendEmail($account['id'], $testEmail, $subject, $body, true);
    
    if ($result['success']) {
        echo "\n   ✓ ¡EMAIL ENVIADO EXITOSAMENTE!\n";
        echo "   Revise la bandeja de entrada de: $testEmail\n";
        echo "   (También revise la carpeta de spam/correo no deseado)\n\n";
        
        echo "=== DETALLES DEL EMAIL ===\n";
        echo "De: {$account['email']}\n";
        echo "Para: $testEmail\n";
        echo "Asunto: $subject\n";
        echo "Link de recuperación: $reset_link\n\n";
        
        echo "✓ El sistema de envío de emails funciona correctamente.\n";
        
    } else {
        echo "\n   ✗ ERROR AL ENVIAR EMAIL\n";
        echo "   Mensaje: {$result['message']}\n\n";
        
        echo "=== DIAGNÓSTICO ===\n";
        
        // Verificar configuración SMTP
        $accountDetails = $emailAccount->getById($account['id'], true);
        
        echo "Configuración SMTP:\n";
        echo "  Host: {$accountDetails['smtp_host']}\n";
        echo "  Puerto: {$accountDetails['smtp_port']}\n";
        echo "  Encriptación: {$accountDetails['smtp_encryption']}\n";
        echo "  Usuario: {$accountDetails['smtp_username']}\n\n";
        
        echo "Posibles causas:\n";
        echo "  1. Credenciales SMTP incorrectas\n";
        echo "  2. Servidor SMTP no accesible\n";
        echo "  3. Puerto bloqueado por firewall\n";
        echo "  4. Configuración de encriptación incorrecta\n";
        echo "  5. Límite de envío alcanzado\n\n";
        
        echo "Soluciones:\n";
        echo "  - Verificar credenciales en Configuración > Cuentas de Email\n";
        echo "  - Probar conexión SMTP con: php test-smtp-connection.php\n";
        echo "  - Revisar logs del servidor de email\n";
        echo "  - Contactar al proveedor de email\n";
    }
    
} catch (Exception $e) {
    echo "\n✗ ERROR CRÍTICO: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
    exit(1);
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
