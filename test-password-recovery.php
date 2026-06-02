<?php
/**
 * Script de prueba para el sistema de recuperación de contraseña
 * Verifica toda la funcionalidad del flujo de recuperación
 */

require_once 'config/database.php';
require_once 'classes/Database.php';
require_once 'classes/EmailAccount.php';
require_once 'classes/SMTPSender.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test - Recuperación de Contraseña</title>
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
        h1 {
            color: #667eea;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        h2 {
            color: #764ba2;
            margin-top: 30px;
        }
        .test-section {
            background: #f8f9fa;
            padding: 20px;
            margin: 20px 0;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        .success {
            color: #28a745;
            font-weight: bold;
        }
        .error {
            color: #dc3545;
            font-weight: bold;
        }
        .warning {
            color: #ffc107;
            font-weight: bold;
        }
        .info {
            color: #17a2b8;
            font-weight: bold;
        }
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
        tr:hover {
            background-color: #f5f5f5;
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
        .btn:hover {
            background: #5568d3;
        }
        .test-form {
            background: white;
            padding: 20px;
            border: 2px solid #667eea;
            border-radius: 8px;
            margin: 20px 0;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .form-group input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        .form-group button {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .form-group button:hover {
            background: #5568d3;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔐 Test - Sistema de Recuperación de Contraseña</h1>
        <p>Este script verifica que el sistema de recuperación de contraseña esté funcionando correctamente.</p>

        <?php
        $db = Database::getInstance()->getConnection();
        $emailAccount = new EmailAccount();
        $smtpSender = new SMTPSender();

        // Test 1: Verificar estructura de tabla users
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 1: Verificar Campos en Tabla Users</h2>";
        
        try {
            $stmt = $db->query("DESCRIBE users");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $hasResetToken = false;
            $hasResetTokenExpires = false;
            
            echo "<table>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th></tr>";
            
            foreach ($columns as $column) {
                echo "<tr>";
                echo "<td>{$column['Field']}</td>";
                echo "<td>{$column['Type']}</td>";
                echo "<td>{$column['Null']}</td>";
                echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
                echo "</tr>";
                
                if ($column['Field'] === 'reset_token') $hasResetToken = true;
                if ($column['Field'] === 'reset_token_expires') $hasResetTokenExpires = true;
            }
            
            echo "</table>";
            
            if ($hasResetToken && $hasResetTokenExpires) {
                echo "<p class='success'>✅ Campos reset_token y reset_token_expires encontrados</p>";
            } else {
                echo "<p class='error'>❌ Faltan campos necesarios para recuperación de contraseña</p>";
                if (!$hasResetToken) echo "<p class='error'>- Falta campo: reset_token</p>";
                if (!$hasResetTokenExpires) echo "<p class='error'>- Falta campo: reset_token_expires</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        echo "</div>";

        // Test 2: Verificar usuarios activos
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 2: Usuarios Activos en el Sistema</h2>";
        
        try {
            $stmt = $db->query("SELECT id, username, email, full_name, role, active FROM users WHERE active = 1");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($users) > 0) {
                echo "<p class='success'>✅ Se encontraron " . count($users) . " usuarios activos</p>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Usuario</th><th>Email</th><th>Nombre</th><th>Rol</th></tr>";
                
                foreach ($users as $user) {
                    echo "<tr>";
                    echo "<td>{$user['id']}</td>";
                    echo "<td>{$user['username']}</td>";
                    echo "<td>{$user['email']}</td>";
                    echo "<td>{$user['full_name']}</td>";
                    echo "<td>{$user['role']}</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            } else {
                echo "<p class='warning'>⚠️ No hay usuarios activos en el sistema</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        echo "</div>";

        // Test 3: Verificar cuentas de email configuradas
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 3: Cuentas de Email Configuradas</h2>";
        
        try {
            $accounts = $emailAccount->getAll(true);
            
            if (count($accounts) > 0) {
                echo "<p class='success'>✅ Se encontraron " . count($accounts) . " cuentas de email activas</p>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>SMTP Host</th><th>Puerto</th></tr>";
                
                foreach ($accounts as $account) {
                    echo "<tr>";
                    echo "<td>{$account['id']}</td>";
                    echo "<td>{$account['name']}</td>";
                    echo "<td>{$account['email']}</td>";
                    echo "<td>{$account['smtp_host']}</td>";
                    echo "<td>{$account['smtp_port']}</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            } else {
                echo "<p class='error'>❌ No hay cuentas de email configuradas</p>";
                echo "<p class='warning'>⚠️ El sistema no podrá enviar emails de recuperación sin una cuenta configurada</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        echo "</div>";

        // Test 4: Verificar archivos del sistema
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 4: Archivos del Sistema de Recuperación</h2>";
        
        $files = [
            'forgot-password.html' => 'Formulario de solicitud de recuperación',
            'auth/forgot-password.php' => 'Procesador de solicitud de recuperación',
            'reset-password.html' => 'Formulario de nueva contraseña',
            'auth/reset-password.php' => 'Procesador de cambio de contraseña',
            'classes/SMTPSender.php' => 'Clase para envío de emails'
        ];
        
        echo "<table>";
        echo "<tr><th>Archivo</th><th>Descripción</th><th>Estado</th></tr>";
        
        foreach ($files as $file => $description) {
            $exists = file_exists($file);
            $status = $exists ? "<span class='success'>✅ Existe</span>" : "<span class='error'>❌ No existe</span>";
            
            echo "<tr>";
            echo "<td>$file</td>";
            echo "<td>$description</td>";
            echo "<td>$status</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        echo "</div>";

        // Test 5: Formulario de prueba
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 5: Probar Recuperación de Contraseña</h2>";
        
        if (count($users) > 0 && count($accounts) > 0) {
            echo "<div class='test-form'>";
            echo "<h3>Solicitar Recuperación de Contraseña</h3>";
            echo "<form method='POST' action='auth/forgot-password.php'>";
            echo "<div class='form-group'>";
            echo "<label>Email del usuario:</label>";
            echo "<input type='email' name='email' placeholder='Ingrese el email' required>";
            echo "</div>";
            echo "<div class='form-group'>";
            echo "<button type='submit'>Enviar Enlace de Recuperación</button>";
            echo "</div>";
            echo "</form>";
            echo "<p class='info'>💡 Ingrese el email de un usuario activo para probar el envío</p>";
            echo "</div>";
        } else {
            echo "<p class='warning'>⚠️ No se puede probar: faltan usuarios activos o cuentas de email configuradas</p>";
        }
        
        echo "</div>";

        // Test 6: Tokens activos
        echo "<div class='test-section'>";
        echo "<h2>✅ Test 6: Tokens de Recuperación Activos</h2>";
        
        try {
            $stmt = $db->query("
                SELECT id, username, email, reset_token_expires 
                FROM users 
                WHERE reset_token IS NOT NULL 
                AND reset_token_expires > NOW()
            ");
            $activeTokens = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($activeTokens) > 0) {
                echo "<p class='info'>ℹ️ Hay " . count($activeTokens) . " tokens de recuperación activos</p>";
                echo "<table>";
                echo "<tr><th>Usuario</th><th>Email</th><th>Expira</th></tr>";
                
                foreach ($activeTokens as $token) {
                    echo "<tr>";
                    echo "<td>{$token['username']}</td>";
                    echo "<td>{$token['email']}</td>";
                    echo "<td>{$token['reset_token_expires']}</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            } else {
                echo "<p class='success'>✅ No hay tokens de recuperación pendientes</p>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
        }
        echo "</div>";

        // Resumen final
        echo "<div class='test-section'>";
        echo "<h2>📋 Resumen del Sistema</h2>";
        
        $allGood = true;
        
        echo "<ul>";
        
        if ($hasResetToken && $hasResetTokenExpires) {
            echo "<li class='success'>✅ Estructura de base de datos correcta</li>";
        } else {
            echo "<li class='error'>❌ Falta estructura de base de datos</li>";
            $allGood = false;
        }
        
        if (count($users) > 0) {
            echo "<li class='success'>✅ Hay usuarios activos en el sistema</li>";
        } else {
            echo "<li class='error'>❌ No hay usuarios activos</li>";
            $allGood = false;
        }
        
        if (count($accounts) > 0) {
            echo "<li class='success'>✅ Hay cuentas de email configuradas</li>";
        } else {
            echo "<li class='error'>❌ No hay cuentas de email configuradas</li>";
            $allGood = false;
        }
        
        $allFilesExist = true;
        foreach ($files as $file => $description) {
            if (!file_exists($file)) {
                $allFilesExist = false;
                break;
            }
        }
        
        if ($allFilesExist) {
            echo "<li class='success'>✅ Todos los archivos necesarios existen</li>";
        } else {
            echo "<li class='error'>❌ Faltan archivos del sistema</li>";
            $allGood = false;
        }
        
        echo "</ul>";
        
        if ($allGood) {
            echo "<h3 class='success'>🎉 ¡Sistema de Recuperación de Contraseña Completamente Funcional!</h3>";
            echo "<p>Puede probar el flujo completo:</p>";
            echo "<ol>";
            echo "<li>Ir a <a href='forgot-password.html' class='btn'>forgot-password.html</a></li>";
            echo "<li>Ingresar un email de usuario activo</li>";
            echo "<li>Revisar el log del servidor o el email recibido</li>";
            echo "<li>Usar el enlace para restablecer la contraseña</li>";
            echo "</ol>";
        } else {
            echo "<h3 class='error'>⚠️ El sistema requiere configuración adicional</h3>";
            echo "<p>Revise los errores anteriores y complete la configuración necesaria.</p>";
        }
        
        echo "</div>";
        ?>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center;">
            <a href="forgot-password.html" class="btn">Ir a Recuperación de Contraseña</a>
            <a href="login.html" class="btn">Ir a Login</a>
            <a href="settings.html" class="btn">Configurar Email</a>
        </div>
    </div>
</body>
</html>

// Made with Bob
