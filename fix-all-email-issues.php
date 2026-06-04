<?php
/**
 * Script maestro para corregir TODOS los problemas de email
 * Ejecuta todas las correcciones necesarias en un solo paso
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Corrección Completa del Sistema de Email</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 4px solid #667eea; padding-bottom: 15px; margin-bottom: 30px; }
        h2 { color: #667eea; margin-top: 30px; padding: 10px; background: #f8f9fa; border-left: 4px solid #667eea; }
        .success { color: #28a745; font-weight: bold; padding: 10px; background: #d4edda; border-radius: 5px; margin: 10px 0; }
        .error { color: #dc3545; font-weight: bold; padding: 10px; background: #f8d7da; border-radius: 5px; margin: 10px 0; }
        .warning { color: #856404; font-weight: bold; padding: 10px; background: #fff3cd; border-radius: 5px; margin: 10px 0; }
        .info { color: #004085; padding: 10px; background: #d1ecf1; border-radius: 5px; margin: 10px 0; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; border-left: 3px solid #667eea; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        tr:hover { background: #f1f1f1; }
        .highlight { background: #fff3cd !important; }
        .step { background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #2196F3; }
        .check { color: #28a745; font-size: 20px; }
        .cross { color: #dc3545; font-size: 20px; }
        ul { line-height: 1.8; }
        .final-status { padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 8px; margin-top: 30px; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 Corrección Completa del Sistema de Email</h1>
    <p style='font-size: 1.1em; color: #6c757d;'>Este script corrige automáticamente todos los problemas detectados en el sistema de email.</p>
";

$allOk = true;
$issues = [];
$fixes = [];

try {
    $db = Database::getInstance()->getConnection();
    
    // ============================================
    // PASO 1: Verificar y corregir estructura de tabla
    // ============================================
    echo "<div class='step'>";
    echo "<h2>📋 Paso 1: Estructura de la Tabla email_accounts</h2>";
    
    $stmt = $db->query("SHOW COLUMNS FROM email_accounts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasActive = false;
    $hasIsActive = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'active') $hasActive = true;
        if ($column['Field'] === 'is_active') $hasIsActive = true;
    }
    
    echo "<p><strong>Estado actual:</strong></p>";
    echo "<ul>";
    echo "<li>Campo 'active': " . ($hasActive ? "<span class='cross'>✗</span> Existe (incorrecto)" : "<span class='check'>✓</span> No existe") . "</li>";
    echo "<li>Campo 'is_active': " . ($hasIsActive ? "<span class='check'>✓</span> Existe" : "<span class='cross'>✗</span> No existe") . "</li>";
    echo "</ul>";
    
    if ($hasActive || !$hasIsActive) {
        $allOk = false;
        $issues[] = "Estructura de tabla incorrecta";
        
        if ($hasActive && $hasIsActive) {
            echo "<p class='warning'>⚠️ Ambos campos existen. Migrando datos y eliminando 'active'...</p>";
            
            $sql = "UPDATE email_accounts SET is_active = active WHERE is_active IS NULL OR is_active = 0";
            $stmt = $db->prepare($sql);
            $stmt->execute();
            
            $sql = "ALTER TABLE email_accounts DROP COLUMN active";
            $db->exec($sql);
            
            $fixes[] = "Campo 'active' eliminado";
            echo "<p class='success'>✅ Campo 'active' eliminado exitosamente</p>";
            
        } elseif ($hasActive && !$hasIsActive) {
            echo "<p class='warning'>⚠️ Renombrando 'active' a 'is_active'...</p>";
            
            $sql = "ALTER TABLE email_accounts CHANGE COLUMN active is_active TINYINT(1) NOT NULL DEFAULT 1";
            $db->exec($sql);
            
            $fixes[] = "Campo 'active' renombrado a 'is_active'";
            echo "<p class='success'>✅ Campo renombrado exitosamente</p>";
            
        } elseif (!$hasActive && !$hasIsActive) {
            echo "<p class='error'>❌ Creando campo 'is_active'...</p>";
            
            $sql = "ALTER TABLE email_accounts ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER imap_encryption";
            $db->exec($sql);
            
            $fixes[] = "Campo 'is_active' creado";
            echo "<p class='success'>✅ Campo 'is_active' creado exitosamente</p>";
        }
    } else {
        echo "<p class='success'>✅ Estructura de tabla correcta</p>";
    }
    
    echo "</div>";
    
    // ============================================
    // PASO 2: Activar todas las cuentas
    // ============================================
    echo "<div class='step'>";
    echo "<h2>🔓 Paso 2: Activar Todas las Cuentas</h2>";
    
    $stmt = $db->query("SELECT COUNT(*) as total FROM email_accounts WHERE is_active = 0 OR is_active IS NULL");
    $inactiveCount = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    if ($inactiveCount > 0) {
        $allOk = false;
        $issues[] = "$inactiveCount cuenta(s) inactiva(s)";
        
        echo "<p class='warning'>⚠️ Se encontraron $inactiveCount cuenta(s) inactiva(s)</p>";
        
        $sql = "UPDATE email_accounts SET is_active = 1";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        
        $fixes[] = "$inactiveCount cuenta(s) activada(s)";
        echo "<p class='success'>✅ Todas las cuentas han sido activadas</p>";
    } else {
        echo "<p class='success'>✅ Todas las cuentas ya están activas</p>";
    }
    
    echo "</div>";
    
    // ============================================
    // PASO 3: Verificar cuentas configuradas
    // ============================================
    echo "<div class='step'>";
    echo "<h2>📧 Paso 3: Cuentas de Email Configuradas</h2>";
    
    $stmt = $db->query("SELECT id, name, email, is_active, imap_host, smtp_host, last_check, created_at FROM email_accounts ORDER BY id");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($accounts)) {
        echo "<p class='warning'>⚠️ No hay cuentas de email configuradas</p>";
        echo "<p><strong>Para agregar contacto@vibolabdev.com:</strong></p>";
        echo "<ol>";
        echo "<li>Ve a: <a href='settings.html'>Configuración → Cuentas de Email</a></li>";
        echo "<li>Click en 'Nueva Cuenta de Email'</li>";
        echo "<li>Completa los datos IMAP y SMTP</li>";
        echo "<li>Asegúrate de que el checkbox 'Cuenta activa' esté marcado</li>";
        echo "<li>Guarda la cuenta</li>";
        echo "</ol>";
        
        $allOk = false;
        $issues[] = "No hay cuentas configuradas";
    } else {
        echo "<p class='info'>ℹ️ Se encontraron " . count($accounts) . " cuenta(s) configurada(s):</p>";
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>IMAP</th><th>SMTP</th><th>Estado</th><th>Última Verificación</th></tr>";
        
        $targetAccountExists = false;
        
        foreach ($accounts as $account) {
            $isTarget = (strpos($account['email'], 'contacto@vibolabdev.com') !== false);
            if ($isTarget) $targetAccountExists = true;
            
            $estado = $account['is_active'] == 1 ? 
                "<span class='check'>✓</span> ACTIVA" : 
                "<span class='cross'>✗</span> INACTIVA";
            
            $lastCheck = $account['last_check'] ? date('d/m/Y H:i', strtotime($account['last_check'])) : 'Nunca';
            
            $rowClass = $isTarget ? "class='highlight'" : "";
            
            echo "<tr $rowClass>";
            echo "<td>{$account['id']}</td>";
            echo "<td>{$account['name']}</td>";
            echo "<td>{$account['email']}" . ($isTarget ? " <strong>← OBJETIVO</strong>" : "") . "</td>";
            echo "<td>{$account['imap_host']}</td>";
            echo "<td>{$account['smtp_host']}</td>";
            echo "<td>$estado</td>";
            echo "<td>$lastCheck</td>";
            echo "</tr>";
        }
        
        echo "</table>";
        
        if (!$targetAccountExists) {
            echo "<p class='warning'>⚠️ La cuenta contacto@vibolabdev.com NO está configurada</p>";
            $allOk = false;
            $issues[] = "Cuenta objetivo no configurada";
        } else {
            echo "<p class='success'>✅ La cuenta contacto@vibolabdev.com está configurada</p>";
        }
    }
    
    echo "</div>";
    
    // ============================================
    // PASO 4: Verificar extensión PHP IMAP
    // ============================================
    echo "<div class='step'>";
    echo "<h2>🔌 Paso 4: Extensión PHP IMAP</h2>";
    
    if (extension_loaded('imap')) {
        echo "<p class='success'>✅ La extensión php-imap está instalada y activa</p>";
    } else {
        echo "<p class='error'>❌ La extensión php-imap NO está instalada</p>";
        echo "<p><strong>Para instalar en XAMPP (Windows):</strong></p>";
        echo "<ol>";
        echo "<li>Abre: <code>C:\\xampp\\php\\php.ini</code></li>";
        echo "<li>Busca: <code>;extension=imap</code></li>";
        echo "<li>Quita el <code>;</code> para que quede: <code>extension=imap</code></li>";
        echo "<li>Guarda el archivo</li>";
        echo "<li>Reinicia Apache desde XAMPP Control Panel</li>";
        echo "</ol>";
        echo "<p>Ver guía completa en: <a href='INSTALAR-PHP-IMAP.md'>INSTALAR-PHP-IMAP.md</a></p>";
        
        $allOk = false;
        $issues[] = "Extensión php-imap no instalada";
    }
    
    echo "</div>";
    
    // ============================================
    // PASO 5: Verificar archivos del sistema
    // ============================================
    echo "<div class='step'>";
    echo "<h2>📁 Paso 5: Archivos del Sistema</h2>";
    
    $requiredFiles = [
        'classes/EmailAccount.php' => 'Clase de cuentas de email',
        'classes/IMAPReader.php' => 'Lector IMAP',
        'classes/SMTPSender.php' => 'Enviador SMTP',
        'workers/email_checker.php' => 'Worker de verificación',
        'api/email-accounts.php' => 'API de cuentas',
        'settings.html' => 'Interfaz de configuración'
    ];
    
    echo "<table>";
    echo "<tr><th>Archivo</th><th>Descripción</th><th>Estado</th></tr>";
    
    foreach ($requiredFiles as $file => $desc) {
        $exists = file_exists(__DIR__ . '/' . $file);
        $status = $exists ? 
            "<span class='check'>✓</span> Existe" : 
            "<span class='cross'>✗</span> No existe";
        
        echo "<tr>";
        echo "<td><code>$file</code></td>";
        echo "<td>$desc</td>";
        echo "<td>$status</td>";
        echo "</tr>";
        
        if (!$exists) {
            $allOk = false;
            $issues[] = "Falta archivo: $file";
        }
    }
    
    echo "</table>";
    echo "</div>";
    
    // ============================================
    // RESUMEN FINAL
    // ============================================
    echo "<div class='final-status'>";
    echo "<h2 style='color: white; border: none; margin-top: 0;'>📊 Resumen Final</h2>";
    
    if ($allOk && empty($issues)) {
        echo "<p style='font-size: 1.3em; margin: 20px 0;'><strong>🎉 ¡SISTEMA COMPLETAMENTE FUNCIONAL!</strong></p>";
        echo "<p>Todas las verificaciones pasaron exitosamente. El sistema está listo para recibir emails.</p>";
    } else {
        echo "<p style='font-size: 1.3em; margin: 20px 0;'><strong>⚠️ Se encontraron algunos problemas</strong></p>";
        
        if (!empty($fixes)) {
            echo "<p><strong>✅ Correcciones aplicadas:</strong></p>";
            echo "<ul>";
            foreach ($fixes as $fix) {
                echo "<li>$fix</li>";
            }
            echo "</ul>";
        }
        
        if (!empty($issues)) {
            echo "<p><strong>⚠️ Problemas pendientes:</strong></p>";
            echo "<ul>";
            foreach ($issues as $issue) {
                echo "<li>$issue</li>";
            }
            echo "</ul>";
        }
    }
    
    echo "<p style='margin-top: 20px;'><strong>Próximos pasos:</strong></p>";
    echo "<ol style='line-height: 2;'>";
    
    if (!extension_loaded('imap')) {
        echo "<li><strong>URGENTE:</strong> Instala la extensión php-imap (ver Paso 4)</li>";
    }
    
    if (empty($accounts)) {
        echo "<li>Configura la cuenta contacto@vibolabdev.com en <a href='settings.html' style='color: white; text-decoration: underline;'>Configuración</a></li>";
    }
    
    echo "<li>Configura un cron job o tarea programada para ejecutar <code>workers/email_checker.php</code> cada 5 minutos</li>";
    echo "<li>Envía un email de prueba a contacto@vibolabdev.com</li>";
    echo "<li>Verifica que se cree un ticket automáticamente</li>";
    echo "<li>Ejecuta el diagnóstico: <a href='diagnose-email.php' style='color: white; text-decoration: underline;'>diagnose-email.php</a></li>";
    echo "</ol>";
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Error Crítico</h2>";
    echo "<p><strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "<p style='text-align: center; margin-top: 30px; color: #6c757d;'>
    <small>Script ejecutado el " . date('d/m/Y H:i:s') . "</small>
</p>";

echo "</div>
</body>
</html>";
?>

// Made with Bob
