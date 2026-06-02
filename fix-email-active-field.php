<?php
/**
 * Script para estandarizar campo de estado activo en email_accounts
 * El campo correcto es: is_active (según migration_email_accounts.sql)
 * Eliminar campo: active (usado incorrectamente en el código)
 */

require_once 'config/database.php';
require_once 'classes/Database.php';

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html lang='es'>
<head>
    <meta charset='UTF-8'>
    <title>Fix - Estandarizar Campo Active</title>
    <style>
        body { font-family: Arial; max-width: 900px; margin: 50px auto; padding: 20px; }
        .success { color: green; font-weight: bold; }
        .error { color: red; font-weight: bold; }
        .info { color: blue; }
        .warning { color: orange; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
    </style>
</head>
<body>
    <h1>🔧 Estandarizar Campo de Estado Activo</h1>
    <p><strong>Campo correcto:</strong> <code>is_active</code> (según migración original)</p>
    <p><strong>Campo a eliminar:</strong> <code>active</code> (usado incorrectamente)</p>";

try {
    $db = Database::getInstance()->getConnection();
    
    // Paso 1: Verificar campos existentes
    echo "<h2>Paso 1: Verificar Campos Existentes</h2>";
    $stmt = $db->query("DESCRIBE email_accounts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasActive = false;
    $hasIsActive = false;
    
    echo "<table>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th><th>Estado</th></tr>";
    
    foreach ($columns as $column) {
        $status = '';
        if ($column['Field'] === 'active') {
            $hasActive = true;
            $status = "<span class='error'>❌ Eliminar</span>";
        } elseif ($column['Field'] === 'is_active') {
            $hasIsActive = true;
            $status = "<span class='success'>✅ Correcto</span>";
        }
        
        if ($column['Field'] === 'active' || $column['Field'] === 'is_active') {
            echo "<tr style='background: #fff3cd;'>";
            echo "<td><strong>{$column['Field']}</strong></td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
            echo "<td>$status</td>";
            echo "</tr>";
        }
    }
    
    echo "</table>";
    
    // Paso 2: Migrar datos si ambos campos existen
    if ($hasActive && $hasIsActive) {
        echo "<h2>Paso 2: Migrar Datos de 'active' a 'is_active'</h2>";
        echo "<p class='warning'>⚠️ Ambos campos existen. Copiando datos...</p>";
        
        // Copiar datos de active a is_active donde is_active sea NULL
        $sql = "UPDATE email_accounts SET is_active = active WHERE is_active IS NULL OR is_active = 0";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $affected = $stmt->rowCount();
        
        echo "<p class='success'>✅ $affected registro(s) actualizado(s)</p>";
        
        // Paso 3: Eliminar campo 'active'
        echo "<h2>Paso 3: Eliminar Campo 'active'</h2>";
        $sql = "ALTER TABLE email_accounts DROP COLUMN active";
        echo "<p>Ejecutando SQL:</p>";
        echo "<pre>$sql</pre>";
        
        $db->exec($sql);
        echo "<p class='success'>✅ Campo 'active' eliminado exitosamente</p>";
        
    } elseif ($hasActive && !$hasIsActive) {
        echo "<h2>Paso 2: Renombrar 'active' a 'is_active'</h2>";
        echo "<p class='info'>ℹ️ Solo existe 'active'. Renombrando...</p>";
        
        $sql = "ALTER TABLE email_accounts CHANGE COLUMN active is_active TINYINT(1) NOT NULL DEFAULT 1";
        echo "<p>Ejecutando SQL:</p>";
        echo "<pre>$sql</pre>";
        
        $db->exec($sql);
        echo "<p class='success'>✅ Campo renombrado exitosamente</p>";
        
    } elseif (!$hasActive && $hasIsActive) {
        echo "<h2>Paso 2: Verificación</h2>";
        echo "<p class='success'>✅ Solo existe 'is_active' (correcto). No se requiere acción.</p>";
        
    } else {
        echo "<h2>Paso 2: Error</h2>";
        echo "<p class='error'>❌ No se encontró ningún campo de estado activo</p>";
        echo "<p>Agregando campo 'is_active'...</p>";
        
        $sql = "ALTER TABLE email_accounts ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER imap_encryption";
        $db->exec($sql);
        echo "<p class='success'>✅ Campo 'is_active' agregado</p>";
    }
    
    // Paso 4: Asegurar que todas las cuentas estén activas
    echo "<h2>Paso 4: Activar Todas las Cuentas</h2>";
    $sql = "UPDATE email_accounts SET is_active = 1";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $affected = $stmt->rowCount();
    
    echo "<p class='success'>✅ $affected cuenta(s) activada(s)</p>";
    
    // Paso 5: Verificar resultado final
    echo "<h2>Paso 5: Verificar Resultado Final</h2>";
    $stmt = $db->query("SELECT id, name, email, is_active, created_at FROM email_accounts");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($accounts) > 0) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>Activa (is_active)</th><th>Creada</th></tr>";
        
        foreach ($accounts as $account) {
            $active = $account['is_active'] ? '✅ Sí' : '❌ No';
            echo "<tr>";
            echo "<td>{$account['id']}</td>";
            echo "<td>{$account['name']}</td>";
            echo "<td>{$account['email']}</td>";
            echo "<td>$active</td>";
            echo "<td>{$account['created_at']}</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<p class='warning'>⚠️ No hay cuentas en la tabla</p>";
    }
    
    // Paso 6: Verificar estructura final
    echo "<h2>Paso 6: Estructura Final de la Tabla</h2>";
    $stmt = $db->query("DESCRIBE email_accounts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasActiveNow = false;
    $hasIsActiveNow = false;
    
    foreach ($columns as $column) {
        if ($column['Field'] === 'active') $hasActiveNow = true;
        if ($column['Field'] === 'is_active') $hasIsActiveNow = true;
    }
    
    if (!$hasActiveNow && $hasIsActiveNow) {
        echo "<p class='success'>✅ Estructura correcta: Solo existe 'is_active'</p>";
    } else {
        echo "<p class='error'>❌ Aún hay problemas con la estructura</p>";
    }
    
    echo "<h2 class='success'>✅ Proceso Completado</h2>";
    echo "<p><strong>Próximos pasos:</strong></p>";
    echo "<ol>";
    echo "<li>Verificar que <code>classes/EmailAccount.php</code> use <code>is_active</code></li>";
    echo "<li>Recargar <a href='settings.html'>settings.html</a></li>";
    echo "<li>Probar <a href='debug-forgot-password.php'>recuperación de contraseña</a></li>";
    echo "</ol>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</body></html>";
?>

// Made with Bob
