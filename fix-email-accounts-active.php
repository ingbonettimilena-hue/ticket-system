<?php
/**
 * Script para agregar campo is_active a email_accounts
 */

require_once 'config/database.php';
require_once 'classes/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <title>Fix Email Accounts - Campo is_active</title>
    <style>
        body { font-family: Arial; max-width: 800px; margin: 50px auto; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>
    <h1>🔧 Agregar Campo is_active a email_accounts</h1>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Verificar si el campo ya existe
    echo "<h2>Paso 1: Verificar campo is_active</h2>";
    $stmt = $db->query("SHOW COLUMNS FROM email_accounts LIKE 'is_active'");
    $fieldExists = $stmt->rowCount() > 0;
    
    if ($fieldExists) {
        echo "<p class='info'>ℹ️ El campo is_active ya existe</p>";
    } else {
        echo "<p class='error'>❌ El campo is_active NO existe</p>";
        
        // Agregar el campo
        echo "<h2>Paso 2: Agregar campo is_active</h2>";
        $sql = "ALTER TABLE email_accounts ADD COLUMN is_active TINYINT(1) DEFAULT 1 AFTER imap_encryption";
        
        echo "<p>Ejecutando SQL:</p>";
        echo "<pre>$sql</pre>";
        
        $db->exec($sql);
        
        echo "<p class='success'>✅ Campo is_active agregado exitosamente</p>";
    }
    
    // Actualizar todas las cuentas existentes a activas
    echo "<h2>Paso 3: Activar todas las cuentas existentes</h2>";
    $sql = "UPDATE email_accounts SET is_active = 1";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $affected = $stmt->rowCount();
    
    echo "<p class='success'>✅ $affected cuenta(s) activada(s)</p>";
    
    // Verificar resultado
    echo "<h2>Paso 4: Verificar resultado</h2>";
    $stmt = $db->query("SELECT id, name, email, is_active FROM email_accounts");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($accounts) > 0) {
        echo "<table border='1' cellpadding='10' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr style='background: #667eea; color: white;'>";
        echo "<th>ID</th><th>Nombre</th><th>Email</th><th>Activa</th>";
        echo "</tr>";
        
        foreach ($accounts as $account) {
            $active = $account['is_active'] ? '✅ Sí' : '❌ No';
            echo "<tr>";
            echo "<td>{$account['id']}</td>";
            echo "<td>{$account['name']}</td>";
            echo "<td>{$account['email']}</td>";
            echo "<td>$active</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    echo "<h2 class='success'>✅ Proceso Completado</h2>";
    echo "<p>Ahora puede:</p>";
    echo "<ul>";
    echo "<li><a href='settings.html'>Ir a Configuración</a> - La cuenta debería aparecer ahora</li>";
    echo "<li><a href='check-email-accounts.php'>Verificar Cuentas</a> - Sin errores</li>";
    echo "<li><a href='debug-forgot-password.php'>Probar Recuperación</a> - Enviar email de prueba</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
?>

// Made with Bob
