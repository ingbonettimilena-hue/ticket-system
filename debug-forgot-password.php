<?php
/**
 * Script de diagnóstico para recuperación de contraseña
 * Muestra paso a paso qué está pasando
 */

require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/EmailAccount.php';
require_once 'classes/SMTPSender.php';

header('Content-Type: text/html; charset=utf-8');

// Obtener email del parámetro GET
$testEmail = $_GET['email'] ?? '';

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug - Recuperación de Contraseña</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 { color: #667eea; }
        h2 { color: #764ba2; margin-top: 30px; }
        .step {
            background: #f8f9fa;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; font-weight: bold; }
        pre {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
            white-space: pre-wrap;
        }
        .form-test {
            background: #e7f3ff;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin: 10px 0;
        }
        button {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        button:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug - Recuperación de Contraseña</h1>

        <?php if (empty($testEmail)): ?>
            <div class="form-test">
                <h3>Ingrese un email para probar:</h3>
                <form method="GET">
                    <input type="email" name="email" placeholder="usuario@ejemplo.com" required>
                    <button type="submit">Probar Recuperación</button>
                </form>
            </div>
        <?php else: ?>
            
            <div class="step">
                <h2>📧 Email a probar: <?php echo htmlspecialchars($testEmail); ?></h2>
            </div>

            <?php
            try {
                $db = Database::getInstance()->getConnection();
                
                // PASO 1: Verificar usuario
                echo "<div class='step'>";
                echo "<h2>Paso 1: Verificar Usuario</h2>";
                
                $query = "SELECT id, username, email, full_name FROM users WHERE email = :email AND active = 1 LIMIT 1";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':email', $testEmail);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($user) {
                    echo "<p class='success'>✅ Usuario encontrado</p>";
                    echo "<pre>" . print_r($user, true) . "</pre>";
                } else {
                    echo "<p class='error'>❌ Usuario no encontrado o inactivo</p>";
                    echo "<p class='warning'>El email debe existir en la tabla users y estar activo (active = 1)</p>";
                    echo "</div>";
                    exit;
                }
                echo "</div>";
                
                // PASO 2: Generar token
                echo "<div class='step'>";
                echo "<h2>Paso 2: Generar Token</h2>";
                
                $token = bin2hex(random_bytes(32));
                $token_hash = password_hash($token, PASSWORD_DEFAULT);
                $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                echo "<p class='success'>✅ Token generado</p>";
                echo "<p><strong>Token (sin hashear):</strong></p>";
                echo "<pre>$token</pre>";
                echo "<p><strong>Token hasheado:</strong></p>";
                echo "<pre>$token_hash</pre>";
                echo "<p><strong>Expira:</strong> $expires</p>";
                echo "</div>";
                
                // PASO 3: Guardar token en BD
                echo "<div class='step'>";
                echo "<h2>Paso 3: Guardar Token en Base de Datos</h2>";
                
                $updateQuery = "UPDATE users SET 
                                reset_token = :token,
                                reset_token_expires = :expires
                                WHERE id = :id";
                
                $stmt = $db->prepare($updateQuery);
                $stmt->bindParam(':token', $token_hash);
                $stmt->bindParam(':expires', $expires);
                $stmt->bindParam(':id', $user['id']);
                
                if ($stmt->execute()) {
                    echo "<p class='success'>✅ Token guardado en base de datos</p>";
                } else {
                    echo "<p class='error'>❌ Error al guardar token</p>";
                    echo "</div>";
                    exit;
                }
                echo "</div>";
                
                // PASO 4: Verificar cuentas de email
                echo "<div class='step'>";
                echo "<h2>Paso 4: Verificar Cuentas de Email</h2>";
                
                $emailAccount = new EmailAccount();
                $accounts = $emailAccount->getAll(true);
                
                if (empty($accounts)) {
                    echo "<p class='error'>❌ No hay cuentas de email configuradas</p>";
                    echo "<p class='warning'>⚠️ Debe configurar al menos una cuenta de email en Configuración</p>";
                    echo "</div>";
                    exit;
                }
                
                echo "<p class='success'>✅ Se encontraron " . count($accounts) . " cuentas de email activas</p>";
                echo "<pre>" . print_r($accounts[0], true) . "</pre>";
                
                $accountId = $accounts[0]['id'];
                echo "</div>";
                
                // PASO 5: Construir enlace de recuperación
                echo "<div class='step'>";
                echo "<h2>Paso 5: Construir Enlace de Recuperación</h2>";
                
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['PHP_SELF']) . "/reset-password.html?token=" . urlencode($token);
                
                echo "<p class='success'>✅ Enlace generado</p>";
                echo "<p><strong>Enlace de recuperación:</strong></p>";
                echo "<pre>$reset_link</pre>";
                echo "<p class='info'>💡 Puede copiar este enlace y usarlo directamente para probar</p>";
                echo "</div>";
                
                // PASO 6: Preparar email
                echo "<div class='step'>";
                echo "<h2>Paso 6: Preparar Contenido del Email</h2>";
                
                $subject = "Recuperación de Contraseña - Sistema de Tickets";
                
                $body = "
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
                            <p>Hola <strong>" . htmlspecialchars($user['full_name']) . "</strong>,</p>
                            <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta en el Sistema de Gestión de Tickets.</p>
                            
                            <div class='info-box'>
                                <p><strong>Para restablecer tu contraseña, haz clic en el siguiente botón:</strong></p>
                                <center>
                                    <a href='" . htmlspecialchars($reset_link) . "' class='button'>Restablecer Contraseña</a>
                                </center>
                                <p style='margin-top: 20px; font-size: 13px; color: #6c757d;'>
                                    O copia y pega este enlace en tu navegador:<br>
                                    <code style='background: #e9ecef; padding: 8px; display: block; margin-top: 8px; word-break: break-all;'>" . htmlspecialchars($reset_link) . "</code>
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
                
                echo "<p class='success'>✅ Email preparado</p>";
                echo "<p><strong>Asunto:</strong> $subject</p>";
                echo "<p><strong>Destinatario:</strong> {$user['email']}</p>";
                echo "</div>";
                
                // PASO 7: Intentar enviar email
                echo "<div class='step'>";
                echo "<h2>Paso 7: Enviar Email</h2>";
                
                $smtpSender = new SMTPSender();
                
                echo "<p class='info'>⏳ Intentando enviar email...</p>";
                
                $result = $smtpSender->sendEmail($accountId, $user['email'], $subject, $body, true);
                
                if ($result['success']) {
                    echo "<p class='success'>✅ Email enviado exitosamente</p>";
                    echo "<p class='info'>💡 Revise la bandeja de entrada (y spam) de: {$user['email']}</p>";
                } else {
                    echo "<p class='error'>❌ Error al enviar email</p>";
                    echo "<p><strong>Mensaje de error:</strong></p>";
                    echo "<pre>" . htmlspecialchars($result['message']) . "</pre>";
                    
                    echo "<h3>Posibles causas:</h3>";
                    echo "<ul>";
                    echo "<li>Credenciales SMTP incorrectas</li>";
                    echo "<li>Puerto SMTP incorrecto (debe ser 587 para TLS o 465 para SSL)</li>";
                    echo "<li>Servidor SMTP bloqueando la conexión</li>";
                    echo "<li>Firewall bloqueando el puerto</li>";
                    echo "<li>Cuenta de email requiere 'contraseña de aplicación' (Gmail, Outlook)</li>";
                    echo "</ul>";
                }
                
                echo "</div>";
                
                // PASO 8: Verificar logs
                echo "<div class='step'>";
                echo "<h2>Paso 8: Verificar Logs del Servidor</h2>";
                
                $logFile = 'logs/activity.log';
                if (file_exists($logFile)) {
                    $logs = file_get_contents($logFile);
                    $lastLines = array_slice(explode("\n", $logs), -20);
                    
                    echo "<p class='info'>📋 Últimas 20 líneas del log:</p>";
                    echo "<pre>" . htmlspecialchars(implode("\n", $lastLines)) . "</pre>";
                } else {
                    echo "<p class='warning'>⚠️ Archivo de log no encontrado</p>";
                }
                
                echo "</div>";
                
                // Resumen
                echo "<div class='step'>";
                echo "<h2>📋 Resumen</h2>";
                
                if ($result['success']) {
                    echo "<p class='success'>✅ Proceso completado exitosamente</p>";
                    echo "<p>El email debería llegar en unos momentos. Si no llega:</p>";
                    echo "<ul>";
                    echo "<li>Revise la carpeta de spam</li>";
                    echo "<li>Verifique que el email sea correcto</li>";
                    echo "<li>Use el enlace directo mostrado arriba</li>";
                    echo "</ul>";
                } else {
                    echo "<p class='error'>❌ El email no pudo ser enviado</p>";
                    echo "<p>Puede usar el enlace directo para probar el sistema:</p>";
                    echo "<a href='$reset_link' target='_blank' style='display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 10px 0;'>Ir a Restablecer Contraseña</a>";
                }
                
                echo "</div>";
                
            } catch (Exception $e) {
                echo "<div class='step'>";
                echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
                echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
                echo "</div>";
            }
            ?>

            <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd;">
                <a href="debug-forgot-password.php" style="display: inline-block; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 5px;">Probar Otro Email</a>
                <a href="test-password-recovery.php" style="display: inline-block; padding: 10px 20px; background: #764ba2; color: white; text-decoration: none; border-radius: 5px; margin: 5px;">Ver Test Completo</a>
                <a href="settings.html" style="display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; margin: 5px;">Configurar Email</a>
            </div>

        <?php endif; ?>
    </div>
</body>
</html>

// Made with Bob
