<?php
/**
 * Script para verificar cuentas de email en la base de datos
 */

require_once 'config/database.php';
require_once 'classes/Database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar Cuentas de Email</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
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
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        pre {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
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
    </style>
</head>
<body>
    <div class="container">
        <h1>📧 Verificar Cuentas de Email</h1>

        <?php
        try {
            $db = Database::getInstance()->getConnection();
            
            // Verificar si la tabla existe
            echo "<h2>1. Verificar Tabla email_accounts</h2>";
            $stmt = $db->query("SHOW TABLES LIKE 'email_accounts'");
            $tableExists = $stmt->rowCount() > 0;
            
            if ($tableExists) {
                echo "<p class='success'>✅ Tabla email_accounts existe</p>";
            } else {
                echo "<p class='error'>❌ Tabla email_accounts NO existe</p>";
                echo "<p>Debe ejecutar la migración de email_accounts</p>";
                exit;
            }
            
            // Mostrar estructura de la tabla
            echo "<h2>2. Estructura de la Tabla</h2>";
            $stmt = $db->query("DESCRIBE email_accounts");
            $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<table>";
            echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
            foreach ($columns as $column) {
                echo "<tr>";
                echo "<td>{$column['Field']}</td>";
                echo "<td>{$column['Type']}</td>";
                echo "<td>{$column['Null']}</td>";
                echo "<td>{$column['Key']}</td>";
                echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Contar registros
            echo "<h2>3. Registros en la Tabla</h2>";
            $stmt = $db->query("SELECT COUNT(*) as total FROM email_accounts");
            $count = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo "<p><strong>Total de registros:</strong> {$count['total']}</p>";
            
            // Mostrar todos los registros (incluyendo inactivos)
            echo "<h2>4. Todas las Cuentas (Activas e Inactivas)</h2>";
            $stmt = $db->query("SELECT * FROM email_accounts ORDER BY id");
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($accounts) > 0) {
                echo "<table>";
                echo "<tr>";
                echo "<th>ID</th>";
                echo "<th>Nombre</th>";
                echo "<th>Email</th>";
                echo "<th>SMTP Host</th>";
                echo "<th>SMTP Puerto</th>";
                echo "<th>SMTP Encriptación</th>";
                echo "<th>IMAP Host</th>";
                echo "<th>IMAP Puerto</th>";
                echo "<th>Activa</th>";
                echo "<th>Creada</th>";
                echo "</tr>";
                
                foreach ($accounts as $account) {
                    $activeClass = $account['is_active'] ? 'success' : 'error';
                    $activeText = $account['is_active'] ? '✅ Sí' : '❌ No';
                    
                    echo "<tr>";
                    echo "<td>{$account['id']}</td>";
                    echo "<td>{$account['name']}</td>";
                    echo "<td>{$account['email']}</td>";
                    echo "<td>{$account['smtp_host']}</td>";
                    echo "<td>{$account['smtp_port']}</td>";
                    echo "<td>" . strtoupper($account['smtp_encryption']) . "</td>";
                    echo "<td>{$account['imap_host']}</td>";
                    echo "<td>{$account['imap_port']}</td>";
                    echo "<td class='$activeClass'>$activeText</td>";
                    echo "<td>{$account['created_at']}</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
                
                // Mostrar contraseñas (hasheadas)
                echo "<h2>5. Verificar Credenciales</h2>";
                echo "<p class='warning'>⚠️ Las contraseñas están encriptadas (esto es correcto)</p>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Email</th><th>Usuario SMTP</th><th>Contraseña (encriptada)</th></tr>";
                
                foreach ($accounts as $account) {
                    echo "<tr>";
                    echo "<td>{$account['id']}</td>";
                    echo "<td>{$account['email']}</td>";
                    echo "<td>{$account['smtp_username']}</td>";
                    echo "<td>" . substr($account['smtp_password'], 0, 20) . "...</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
                
            } else {
                echo "<p class='warning'>⚠️ No hay cuentas de email configuradas</p>";
            }
            
            // Verificar cuentas activas específicamente
            echo "<h2>6. Solo Cuentas Activas</h2>";
            $stmt = $db->query("SELECT * FROM email_accounts WHERE is_active = 1");
            $activeAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($activeAccounts) > 0) {
                echo "<p class='success'>✅ Hay " . count($activeAccounts) . " cuenta(s) activa(s)</p>";
            } else {
                echo "<p class='error'>❌ No hay cuentas activas</p>";
                echo "<p>Debe activar al menos una cuenta o crear una nueva</p>";
            }
            
            // SQL para reactivar cuentas
            if (count($accounts) > 0 && count($activeAccounts) == 0) {
                echo "<h2>7. Reactivar Cuentas</h2>";
                echo "<p>Si desea reactivar todas las cuentas, ejecute este SQL:</p>";
                echo "<pre>UPDATE email_accounts SET is_active = 1;</pre>";
                
                echo "<form method='POST' action='' style='margin: 20px 0;'>";
                echo "<input type='hidden' name='action' value='reactivate'>";
                echo "<button type='submit' class='btn'>Reactivar Todas las Cuentas</button>";
                echo "</form>";
            }
            
            // Procesar reactivación
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reactivate') {
                $stmt = $db->query("UPDATE email_accounts SET is_active = 1");
                echo "<p class='success'>✅ Todas las cuentas han sido reactivadas</p>";
                echo "<script>setTimeout(function(){ location.reload(); }, 2000);</script>";
            }
            
        } catch (Exception $e) {
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
        ?>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 2px solid #ddd; text-align: center;">
            <a href="settings.html" class="btn">Ir a Configuración</a>
            <a href="test-email-system.php" class="btn">Test Sistema Email</a>
            <a href="debug-forgot-password.php" class="btn">Probar Recuperación</a>
        </div>
    </div>
</body>
</html>

// Made with Bob
