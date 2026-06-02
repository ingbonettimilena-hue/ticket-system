<?php
/**
 * Script para probar conexión SMTP
 * Ayuda a diagnosticar problemas de conexión
 */

require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/EmailAccount.php';

header('Content-Type: text/html; charset=utf-8');

$accountId = $_GET['id'] ?? null;

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Conexión SMTP</title>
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
        .test-section {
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
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background-color: #667eea;
            color: white;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
        }
        .solution-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔌 Test de Conexión SMTP</h1>

        <?php
        try {
            $emailAccount = new EmailAccount();
            $accounts = $emailAccount->getAll(true);

            if (empty($accounts)) {
                echo "<div class='test-section'>";
                echo "<p class='error'>❌ No hay cuentas de email configuradas</p>";
                echo "<p><a href='settings.html' class='btn'>Configurar Cuenta de Email</a></p>";
                echo "</div>";
                exit;
            }

            // Si no se especifica ID, usar la primera cuenta
            if (!$accountId) {
                $accountId = $accounts[0]['id'];
            }

            // Obtener cuenta específica
            $account = null;
            foreach ($accounts as $acc) {
                if ($acc['id'] == $accountId) {
                    $account = $acc;
                    break;
                }
            }

            if (!$account) {
                echo "<div class='test-section'>";
                echo "<p class='error'>❌ Cuenta no encontrada</p>";
                echo "</div>";
                exit;
            }

            // Mostrar cuentas disponibles
            echo "<div class='test-section'>";
            echo "<h2>📧 Cuentas de Email Disponibles</h2>";
            echo "<table>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>SMTP Host</th><th>Puerto</th><th>Acción</th></tr>";
            
            foreach ($accounts as $acc) {
                $selected = ($acc['id'] == $accountId) ? " (Seleccionada)" : "";
                echo "<tr>";
                echo "<td>{$acc['id']}</td>";
                echo "<td>{$acc['name']}$selected</td>";
                echo "<td>{$acc['email']}</td>";
                echo "<td>{$acc['smtp_host']}</td>";
                echo "<td>{$acc['smtp_port']}</td>";
                echo "<td><a href='?id={$acc['id']}' class='btn'>Probar</a></td>";
                echo "</tr>";
            }
            
            echo "</table>";
            echo "</div>";

            // Mostrar configuración actual
            echo "<div class='test-section'>";
            echo "<h2>⚙️ Configuración SMTP Actual</h2>";
            echo "<table>";
            echo "<tr><th>Parámetro</th><th>Valor</th></tr>";
            echo "<tr><td>Host SMTP</td><td>{$account['smtp_host']}</td></tr>";
            echo "<tr><td>Puerto SMTP</td><td>{$account['smtp_port']}</td></tr>";
            echo "<tr><td>Usuario SMTP</td><td>{$account['smtp_username']}</td></tr>";
            echo "<tr><td>Encriptación</td><td>" . strtoupper($account['smtp_encryption']) . "</td></tr>";
            echo "<tr><td>Email</td><td>{$account['email']}</td></tr>";
            echo "</table>";
            echo "</div>";

            // Test 1: Verificar puerto común
            echo "<div class='test-section'>";
            echo "<h2>Test 1: Verificar Puerto SMTP</h2>";
            
            $commonPorts = [
                25 => 'SMTP sin encriptación (bloqueado por muchos ISP)',
                587 => 'SMTP con STARTTLS (recomendado)',
                465 => 'SMTP con SSL/TLS',
                2525 => 'Puerto alternativo (usado por algunos proveedores)'
            ];
            
            echo "<table>";
            echo "<tr><th>Puerto</th><th>Descripción</th><th>Estado</th></tr>";
            
            foreach ($commonPorts as $port => $description) {
                $isConfigured = ($port == $account['smtp_port']) ? " ✓" : "";
                $status = ($port == $account['smtp_port']) ? "<span class='info'>Configurado</span>" : "";
                
                echo "<tr>";
                echo "<td>$port$isConfigured</td>";
                echo "<td>$description</td>";
                echo "<td>$status</td>";
                echo "</tr>";
            }
            
            echo "</table>";
            
            if ($account['smtp_port'] == 587 && $account['smtp_encryption'] != 'tls') {
                echo "<p class='warning'>⚠️ Puerto 587 requiere encriptación TLS</p>";
            }
            
            if ($account['smtp_port'] == 465 && $account['smtp_encryption'] != 'ssl') {
                echo "<p class='warning'>⚠️ Puerto 465 requiere encriptación SSL</p>";
            }
            
            echo "</div>";

            // Test 2: Probar conexión básica
            echo "<div class='test-section'>";
            echo "<h2>Test 2: Probar Conexión al Servidor</h2>";
            
            $host = $account['smtp_host'];
            $port = $account['smtp_port'];
            
            echo "<p class='info'>⏳ Intentando conectar a $host:$port...</p>";
            
            $errno = 0;
            $errstr = '';
            
            // Intentar conexión sin SSL primero
            $socket = @fsockopen($host, $port, $errno, $errstr, 10);
            
            if ($socket) {
                echo "<p class='success'>✅ Conexión exitosa al servidor SMTP</p>";
                
                // Leer respuesta del servidor
                $response = fgets($socket, 512);
                echo "<p><strong>Respuesta del servidor:</strong></p>";
                echo "<pre>" . htmlspecialchars($response) . "</pre>";
                
                fclose($socket);
            } else {
                echo "<p class='error'>❌ No se pudo conectar al servidor SMTP</p>";
                echo "<p><strong>Error:</strong> $errstr (Código: $errno)</p>";
                
                // Intentar con SSL
                echo "<p class='info'>⏳ Intentando con SSL...</p>";
                
                $socket = @fsockopen("ssl://$host", $port, $errno, $errstr, 10);
                
                if ($socket) {
                    echo "<p class='success'>✅ Conexión exitosa con SSL</p>";
                    $response = fgets($socket, 512);
                    echo "<pre>" . htmlspecialchars($response) . "</pre>";
                    fclose($socket);
                } else {
                    echo "<p class='error'>❌ Tampoco se pudo conectar con SSL</p>";
                    echo "<p><strong>Error:</strong> $errstr (Código: $errno)</p>";
                }
            }
            
            echo "</div>";

            // Diagnóstico del error
            if ($errno == 10060 || strpos($errstr, '10060') !== false) {
                echo "<div class='solution-box'>";
                echo "<h2>🔍 Diagnóstico del Error 10060</h2>";
                echo "<p><strong>Este error indica un problema de timeout de conexión. Posibles causas:</strong></p>";
                echo "<ol>";
                echo "<li><strong>Firewall bloqueando el puerto:</strong> Windows Firewall o antivirus pueden estar bloqueando la conexión SMTP</li>";
                echo "<li><strong>Puerto incorrecto:</strong> Verifique que el puerto sea el correcto para su proveedor</li>";
                echo "<li><strong>Servidor SMTP inaccesible:</strong> El servidor puede estar caído o no permitir conexiones desde su IP</li>";
                echo "<li><strong>ISP bloqueando puerto 25/587:</strong> Algunos proveedores de internet bloquean estos puertos</li>";
                echo "</ol>";
                
                echo "<h3>✅ Soluciones Recomendadas:</h3>";
                echo "<ol>";
                echo "<li><strong>Verificar configuración del proveedor:</strong></li>";
                echo "<ul>";
                echo "<li><strong>Gmail:</strong> smtp.gmail.com, puerto 587, TLS, usar contraseña de aplicación</li>";
                echo "<li><strong>Outlook/Hotmail:</strong> smtp-mail.outlook.com, puerto 587, TLS</li>";
                echo "<li><strong>Yahoo:</strong> smtp.mail.yahoo.com, puerto 587, TLS</li>";
                echo "</ul>";
                
                echo "<li><strong>Configurar Firewall de Windows:</strong></li>";
                echo "<pre>
1. Abrir 'Windows Defender Firewall'
2. Clic en 'Configuración avanzada'
3. Clic en 'Reglas de salida'
4. Clic en 'Nueva regla'
5. Seleccionar 'Puerto' → Siguiente
6. TCP, puertos específicos: 587,465 → Siguiente
7. Permitir la conexión → Siguiente
8. Aplicar a todos los perfiles → Siguiente
9. Nombre: 'SMTP Saliente' → Finalizar
</pre>";
                
                echo "<li><strong>Probar con puerto alternativo:</strong></li>";
                echo "<p>Si su ISP bloquea el puerto 587, intente con el puerto 2525 (si su proveedor lo soporta)</p>";
                
                echo "<li><strong>Usar servicio SMTP local (Laragon):</strong></li>";
                echo "<pre>
Host: localhost o 127.0.0.1
Puerto: 25
Sin autenticación
Sin encriptación
</pre>";
                echo "<p class='warning'>⚠️ Nota: El SMTP local de Laragon puede no funcionar para envíos externos</p>";
                
                echo "<li><strong>Alternativa: Usar API de envío de emails:</strong></li>";
                echo "<ul>";
                echo "<li>SendGrid (gratis hasta 100 emails/día)</li>";
                echo "<li>Mailgun (gratis hasta 5,000 emails/mes)</li>";
                echo "<li>Amazon SES</li>";
                echo "</ul>";
                
                echo "</ol>";
                echo "</div>";
            }

            // Configuraciones recomendadas por proveedor
            echo "<div class='test-section'>";
            echo "<h2>📋 Configuraciones SMTP Comunes</h2>";
            echo "<table>";
            echo "<tr><th>Proveedor</th><th>Host SMTP</th><th>Puerto</th><th>Encriptación</th><th>Notas</th></tr>";
            echo "<tr><td>Gmail</td><td>smtp.gmail.com</td><td>587</td><td>TLS</td><td>Requiere contraseña de aplicación</td></tr>";
            echo "<tr><td>Outlook/Hotmail</td><td>smtp-mail.outlook.com</td><td>587</td><td>TLS</td><td>-</td></tr>";
            echo "<tr><td>Yahoo</td><td>smtp.mail.yahoo.com</td><td>587</td><td>TLS</td><td>Requiere contraseña de aplicación</td></tr>";
            echo "<tr><td>Office 365</td><td>smtp.office365.com</td><td>587</td><td>TLS</td><td>-</td></tr>";
            echo "<tr><td>Laragon Local</td><td>localhost</td><td>25</td><td>Ninguna</td><td>Solo para desarrollo local</td></tr>";
            echo "</table>";
            echo "</div>";

        } catch (Exception $e) {
            echo "<div class='test-section'>";
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        ?>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center;">
            <a href="settings.html" class="btn">Configurar Email</a>
            <a href="debug-forgot-password.php" class="btn">Probar Recuperación</a>
            <a href="test-email-system.php" class="btn">Test Sistema Email</a>
        </div>
    </div>
</body>
</html>

// Made with Bob
