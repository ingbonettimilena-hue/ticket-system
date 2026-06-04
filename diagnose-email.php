<?php
/**
 * Script de diagnóstico para verificar configuración de email
 * Verifica cuentas configuradas, conexiones IMAP/SMTP y estado del sistema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/IMAPReader.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Diagnóstico de Email - Sistema de Tickets</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        h2 { color: #667eea; margin-top: 30px; }
        .section { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f1f1f1; }
        .badge { padding: 4px 8px; border-radius: 3px; font-size: 12px; }
        .badge-success { background: #28a745; color: white; }
        .badge-danger { background: #dc3545; color: white; }
        .badge-warning { background: #ffc107; color: black; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
        .test-button { background: #667eea; color: white; padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; }
        .test-button:hover { background: #5568d3; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔍 Diagnóstico del Sistema de Email</h1>
    <p><strong>Fecha:</strong> " . date('Y-m-d H:i:s') . "</p>
";

// 1. Verificar extensiones PHP necesarias
echo "<div class='section'>
    <h2>1. Extensiones PHP Requeridas</h2>";

$extensions = ['imap', 'openssl', 'pdo', 'pdo_mysql'];
$allExtensionsOk = true;

echo "<table>
    <tr><th>Extensión</th><th>Estado</th></tr>";

foreach ($extensions as $ext) {
    $loaded = extension_loaded($ext);
    $allExtensionsOk = $allExtensionsOk && $loaded;
    $status = $loaded ? "<span class='success'>✓ Instalada</span>" : "<span class='error'>✗ No instalada</span>";
    echo "<tr><td>$ext</td><td>$status</td></tr>";
}

echo "</table>";

if (!$allExtensionsOk) {
    echo "<p class='error'>⚠️ Faltan extensiones PHP necesarias. Instálalas para que el sistema funcione correctamente.</p>";
}

echo "</div>";

// 2. Verificar conexión a base de datos
echo "<div class='section'>
    <h2>2. Conexión a Base de Datos</h2>";

try {
    $db = Database::getInstance()->getConnection();
    echo "<p class='success'>✓ Conexión exitosa a la base de datos</p>";
    
    // Verificar si existe la tabla email_accounts
    $stmt = $db->query("SHOW TABLES LIKE 'email_accounts'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✓ Tabla 'email_accounts' existe</p>";
    } else {
        echo "<p class='error'>✗ Tabla 'email_accounts' no existe. Ejecuta las migraciones.</p>";
    }
    
    // Verificar si existe la tabla processed_emails
    $stmt = $db->query("SHOW TABLES LIKE 'processed_emails'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✓ Tabla 'processed_emails' existe</p>";
    } else {
        echo "<p class='warning'>⚠️ Tabla 'processed_emails' no existe. Los emails podrían procesarse múltiples veces.</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Error de conexión: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// 3. Verificar cuentas de email configuradas
echo "<div class='section'>
    <h2>3. Cuentas de Email Configuradas</h2>";

try {
    $emailAccount = new EmailAccount();
    $accounts = $emailAccount->getAll();
    
    if (empty($accounts)) {
        echo "<p class='warning'>⚠️ No hay cuentas de email configuradas.</p>";
        echo "<p>Para configurar una cuenta, ve a la sección de Configuración > Cuentas de Email en el sistema.</p>";
    } else {
        echo "<p class='info'>Se encontraron " . count($accounts) . " cuenta(s) configurada(s):</p>";
        
        echo "<table>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>IMAP</th>
                <th>SMTP</th>
                <th>Estado</th>
                <th>Última Verificación</th>
                <th>Acciones</th>
            </tr>";
        
        foreach ($accounts as $account) {
            $isActive = $account['is_active'] == 1;
            $statusBadge = $isActive ? 
                "<span class='badge badge-success'>Activa</span>" : 
                "<span class='badge badge-danger'>Inactiva</span>";
            
            $lastCheck = $account['last_check'] ? date('d/m/Y H:i', strtotime($account['last_check'])) : 'Nunca';
            
            // Verificar si es la cuenta de contacto@vibolabdev.com
            $isTargetAccount = (strpos($account['email'], 'contacto@vibolabdev.com') !== false);
            $highlight = $isTargetAccount ? "style='background: #fff3cd;'" : "";
            
            echo "<tr $highlight>
                <td>{$account['id']}</td>
                <td>" . htmlspecialchars($account['name']) . "</td>
                <td>" . htmlspecialchars($account['email']) . 
                    ($isTargetAccount ? " <strong class='warning'>← CUENTA OBJETIVO</strong>" : "") . "</td>
                <td>{$account['imap_host']}:{$account['imap_port']}</td>
                <td>{$account['smtp_host']}:{$account['smtp_port']}</td>
                <td>$statusBadge</td>
                <td>$lastCheck</td>
                <td>
                    <button class='test-button' onclick='testIMAP({$account['id']})'>Test IMAP</button>
                    <button class='test-button' onclick='testSMTP({$account['id']})'>Test SMTP</button>
                    <button class='test-button' onclick='checkNow({$account['id']})'>Verificar Ahora</button>
                </td>
            </tr>";
        }
        
        echo "</table>";
        
        // Verificar si existe la cuenta objetivo
        $targetAccountExists = false;
        foreach ($accounts as $account) {
            if (strpos($account['email'], 'contacto@vibolabdev.com') !== false) {
                $targetAccountExists = true;
                if ($account['is_active'] != 1) {
                    echo "<p class='error'>⚠️ La cuenta contacto@vibolabdev.com está INACTIVA. Actívala para recibir emails.</p>";
                }
                break;
            }
        }
        
        if (!$targetAccountExists) {
            echo "<p class='error'>⚠️ No se encontró la cuenta contacto@vibolabdev.com configurada en el sistema.</p>";
            echo "<p>Debes agregar esta cuenta en Configuración > Cuentas de Email.</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Error al obtener cuentas: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "</div>";

// 4. Verificar worker de email
echo "<div class='section'>
    <h2>4. Worker de Verificación de Emails</h2>";

$workerFile = __DIR__ . '/workers/email_checker.php';
if (file_exists($workerFile)) {
    echo "<p class='success'>✓ Worker encontrado: $workerFile</p>";
    
    // Verificar si hay un cron configurado (solo en Linux)
    if (PHP_OS_FAMILY !== 'Windows') {
        echo "<p class='info'>Para verificar emails automáticamente, configura un cron job:</p>";
        echo "<pre>*/5 * * * * /usr/bin/php $workerFile >> " . __DIR__ . "/logs/email_checker.log 2>&1</pre>";
    } else {
        echo "<p class='info'>En Windows, puedes usar el Programador de Tareas para ejecutar el worker periódicamente.</p>";
    }
    
    // Verificar log del worker
    $logFile = __DIR__ . '/logs/email_checker.log';
    if (file_exists($logFile)) {
        $logSize = filesize($logFile);
        $lastModified = date('d/m/Y H:i:s', filemtime($logFile));
        echo "<p class='info'>Log del worker: $logFile (Tamaño: " . round($logSize/1024, 2) . " KB, Última modificación: $lastModified)</p>";
        
        // Mostrar últimas líneas del log
        $lines = file($logFile);
        $lastLines = array_slice($lines, -10);
        echo "<p><strong>Últimas 10 líneas del log:</strong></p>";
        echo "<pre>" . htmlspecialchars(implode('', $lastLines)) . "</pre>";
    } else {
        echo "<p class='warning'>⚠️ No se encontró el archivo de log. El worker no se ha ejecutado aún.</p>";
    }
    
} else {
    echo "<p class='error'>✗ Worker no encontrado</p>";
}

echo "</div>";

// 5. Recomendaciones
echo "<div class='section'>
    <h2>5. Recomendaciones y Pasos Siguientes</h2>
    <ol>";

if (!$allExtensionsOk) {
    echo "<li class='error'>Instala las extensiones PHP faltantes (especialmente php-imap)</li>";
}

try {
    $accounts = $emailAccount->getAll();
    if (empty($accounts)) {
        echo "<li class='warning'>Configura al menos una cuenta de email en el sistema</li>";
    }
    
    $targetAccountExists = false;
    $targetAccountActive = false;
    foreach ($accounts as $account) {
        if (strpos($account['email'], 'contacto@vibolabdev.com') !== false) {
            $targetAccountExists = true;
            $targetAccountActive = ($account['is_active'] == 1);
            break;
        }
    }
    
    if (!$targetAccountExists) {
        echo "<li class='error'>Agrega la cuenta contacto@vibolabdev.com en Configuración > Cuentas de Email</li>";
    } elseif (!$targetAccountActive) {
        echo "<li class='error'>Activa la cuenta contacto@vibolabdev.com</li>";
    }
    
} catch (Exception $e) {
    // Ignorar
}

echo "<li class='info'>Configura un cron job o tarea programada para ejecutar el worker automáticamente</li>";
echo "<li class='info'>Verifica que los puertos IMAP (993) y SMTP (587/465) no estén bloqueados por firewall</li>";
echo "<li class='info'>Asegúrate de que las credenciales de email sean correctas</li>";
echo "<li class='info'>Si usas Gmail, habilita 'Acceso de aplicaciones menos seguras' o usa contraseñas de aplicación</li>";

echo "</ol>
</div>";

echo "
<script>
function testIMAP(accountId) {
    fetch('api/email-accounts.php?action=test_imap&id=' + accountId)
        .then(response => response.json())
        .then(data => {
            alert(data.success ? '✓ ' + data.message : '✗ ' + data.message);
        })
        .catch(error => alert('Error: ' + error));
}

function testSMTP(accountId) {
    fetch('api/email-accounts.php?action=test_smtp&id=' + accountId)
        .then(response => response.json())
        .then(data => {
            alert(data.success ? '✓ ' + data.message : '✗ ' + data.message);
        })
        .catch(error => alert('Error: ' + error));
}

function checkNow(accountId) {
    if (confirm('¿Verificar emails ahora para esta cuenta?')) {
        alert('Verificando... esto puede tomar unos segundos');
        fetch('api/email-accounts.php?action=check_now&id=' + accountId)
            .then(response => response.json())
            .then(data => {
                alert(data.success ? 
                    '✓ ' + data.message + '\\nEmails procesados: ' + (data.emails_processed || 0) : 
                    '✗ ' + data.message);
                location.reload();
            })
            .catch(error => alert('Error: ' + error));
    }
}
</script>
</div>
</body>
</html>";
?>

// Made with Bob
