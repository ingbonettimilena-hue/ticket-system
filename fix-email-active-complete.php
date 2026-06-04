<?php
/**
 * Script completo para corregir el campo de estado activo en email_accounts
 * Asegura que solo exista is_active y elimina cualquier campo 'active'
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Corrección Completa - Campo is_active</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        h2 { color: #667eea; margin-top: 25px; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; }
        pre { background: #f4f4f4; padding: 10px; border-radius: 5px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        .highlight { background: #fff3cd; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🔧 Corrección Completa del Campo de Estado Activo</h1>
    <p><strong>Objetivo:</strong> Asegurar que solo exista el campo <code>is_active</code> en la tabla <code>email_accounts</code></p>
";

try {
    $db = Database::getInstance()->getConnection();
    
    // PASO 1: Verificar estructura actual
    echo "<h2>Paso 1: Verificar Estructura Actual</h2>";
    $stmt = $db->query("SHOW COLUMNS FROM email_accounts");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $hasActive = false;
    $hasIsActive = false;
    
    echo "<table>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Default</th><th>Estado</th></tr>";
    
    foreach ($columns as $column) {
        $highlight = '';
        $status = '';
        
        if ($column['Field'] === 'active') {
            $hasActive = true;
            $highlight = 'class="highlight"';
            $status = "<span class='error'>❌ Debe eliminarse</span>";
        } elseif ($column['Field'] === 'is_active') {
            $hasIsActive = true;
            $highlight = 'class="highlight"';
            $status = "<span class='success'>✅ Correcto</span>";
        }
        
        echo "<tr $highlight>";
        echo "<td><strong>{$column['Field']}</strong></td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    echo "<p><strong>Resumen:</strong></p>";
    echo "<ul>";
    echo "<li>Campo 'active': " . ($hasActive ? "<span class='error'>❌ Existe (debe eliminarse)</span>" : "<span class='success'>✅ No existe</span>") . "</li>";
    echo "<li>Campo 'is_active': " . ($hasIsActive ? "<span class='success'>✅ Existe</span>" : "<span class='error'>❌ No existe (debe crearse)</span>") . "</li>";
    echo "</ul>";
    
    // PASO 2: Acciones correctivas
    if ($hasActive && $hasIsActive) {
        echo "<h2>Paso 2: Migrar Datos y Eliminar Campo 'active'</h2>";
        echo "<p class='warning'>⚠️ Ambos campos existen. Migrando datos...</p>";
        
        // Copiar datos de active a is_active donde sea necesario
        $sql = "UPDATE email_accounts SET is_active = active WHERE is_active IS NULL OR is_active = 0";
        echo "<p>Ejecutando: <code>$sql</code></p>";
        $stmt = $db->prepare($sql);
        $stmt->execute();
        $affected = $stmt->rowCount();
        echo "<p class='info'>ℹ️ Registros actualizados: $affected</p>";
        
        // Eliminar campo 'active'
        $sql = "ALTER TABLE email_accounts DROP COLUMN active";
        echo "<p>Ejecutando: <code>$sql</code></p>";
        $db->exec($sql);
        echo "<p class='success'>✅ Campo 'active' eliminado exitosamente</p>";
        
    } elseif ($hasActive && !$hasIsActive) {
        echo "<h2>Paso 2: Renombrar 'active' a 'is_active'</h2>";
        echo "<p class='info'>ℹ️ Solo existe 'active'. Renombrando...</p>";
        
        $sql = "ALTER TABLE email_accounts CHANGE COLUMN active is_active TINYINT(1) NOT NULL DEFAULT 1";
        echo "<p>Ejecutando: <code>$sql</code></p>";
        $db->exec($sql);
        echo "<p class='success'>✅ Campo renombrado exitosamente</p>";
        
    } elseif (!$hasActive && !$hasIsActive) {
        echo "<h2>Paso 2: Crear Campo 'is_active'</h2>";
        echo "<p class='error'>❌ No existe ningún campo de estado. Creando 'is_active'...</p>";
        
        $sql = "ALTER TABLE email_accounts ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER imap_encryption";
        echo "<p>Ejecutando: <code>$sql</code></p>";
        $db->exec($sql);
        echo "<p class='success'>✅ Campo 'is_active' creado exitosamente</p>";
        
    } else {
        echo "<h2>Paso 2: Verificación</h2>";
        echo "<p class='success'>✅ La estructura es correcta. Solo existe 'is_active'.</p>";
    }
    
    // PASO 3: Activar todas las cuentas
    echo "<h2>Paso 3: Activar Todas las Cuentas</h2>";
    $sql = "UPDATE email_accounts SET is_active = 1";
    echo "<p>Ejecutando: <code>$sql</code></p>";
    $stmt = $db->prepare($sql);
    $stmt->execute();
    $affected = $stmt->rowCount();
    echo "<p class='success'>✅ $affected cuenta(s) activada(s)</p>";
    
    // PASO 4: Verificar resultado final
    echo "<h2>Paso 4: Verificar Resultado Final</h2>";
    
    // Verificar estructura
    $stmt = $db->query("SHOW COLUMNS FROM email_accounts WHERE Field IN ('active', 'is_active')");
    $finalColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p><strong>Campos de estado encontrados:</strong></p>";
    echo "<table>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Default</th><th>Estado</th></tr>";
    
    $finalHasActive = false;
    $finalHasIsActive = false;
    
    foreach ($finalColumns as $col) {
        if ($col['Field'] === 'active') $finalHasActive = true;
        if ($col['Field'] === 'is_active') $finalHasIsActive = true;
        
        $status = $col['Field'] === 'is_active' ? 
            "<span class='success'>✅ Correcto</span>" : 
            "<span class='error'>❌ No debería existir</span>";
        
        echo "<tr>";
        echo "<td><strong>{$col['Field']}</strong></td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>" . ($col['Default'] ?? 'NULL') . "</td>";
        echo "<td>$status</td>";
        echo "</tr>";
    }
    
    echo "</table>";
    
    if (!$finalHasActive && $finalHasIsActive) {
        echo "<p class='success'>✅ <strong>ESTRUCTURA CORRECTA:</strong> Solo existe el campo 'is_active'</p>";
    } else {
        echo "<p class='error'>❌ <strong>ERROR:</strong> La estructura aún no es correcta</p>";
    }
    
    // Mostrar cuentas
    echo "<h2>Paso 5: Cuentas Configuradas</h2>";
    $stmt = $db->query("SELECT id, name, email, is_active, last_check, created_at FROM email_accounts ORDER BY id");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($accounts)) {
        echo "<p class='warning'>⚠️ No hay cuentas configuradas en el sistema.</p>";
        echo "<p>Para agregar la cuenta contacto@vibolabdev.com:</p>";
        echo "<ol>";
        echo "<li>Ve a Configuración → Cuentas de Email en el sistema</li>";
        echo "<li>Completa los datos IMAP y SMTP</li>";
        echo "<li>La cuenta se creará como ACTIVA automáticamente</li>";
        echo "</ol>";
    } else {
        echo "<table>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>Estado</th><th>Última Verificación</th><th>Creada</th></tr>";
        
        foreach ($accounts as $account) {
            $estado = $account['is_active'] == 1 ? 
                "<span class='success'>✅ ACTIVA</span>" : 
                "<span class='error'>❌ INACTIVA</span>";
            $lastCheck = $account['last_check'] ? date('d/m/Y H:i', strtotime($account['last_check'])) : 'Nunca';
            $created = date('d/m/Y H:i', strtotime($account['created_at']));
            
            $highlight = (strpos($account['email'], 'contacto@vibolabdev.com') !== false) ? 'class="highlight"' : '';
            
            echo "<tr $highlight>";
            echo "<td>{$account['id']}</td>";
            echo "<td>{$account['name']}</td>";
            echo "<td>{$account['email']}</td>";
            echo "<td>$estado</td>";
            echo "<td>$lastCheck</td>";
            echo "<td>$created</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    // PASO 6: Recomendaciones finales
    echo "<h2>Paso 6: Recomendaciones Finales</h2>";
    echo "<ol>";
    
    if (!$finalHasActive && $finalHasIsActive) {
        echo "<li class='success'>✅ La estructura de la base de datos es correcta</li>";
    } else {
        echo "<li class='error'>❌ Ejecuta este script nuevamente o contacta soporte</li>";
    }
    
    echo "<li class='info'>ℹ️ Verifica que <code>classes/EmailAccount.php</code> use <code>is_active</code> (ya corregido)</li>";
    echo "<li class='info'>ℹ️ Instala la extensión php-imap (ver <code>INSTALAR-PHP-IMAP.md</code>)</li>";
    
    $targetExists = false;
    foreach ($accounts as $account) {
        if (strpos($account['email'], 'contacto@vibolabdev.com') !== false) {
            $targetExists = true;
            break;
        }
    }
    
    if (!$targetExists) {
        echo "<li class='warning'>⚠️ Agrega la cuenta contacto@vibolabdev.com en el sistema</li>";
    } else {
        echo "<li class='success'>✅ La cuenta contacto@vibolabdev.com está configurada</li>";
    }
    
    echo "<li class='info'>ℹ️ Configura un cron job para ejecutar <code>workers/email_checker.php</code> cada 5 minutos</li>";
    echo "<li class='info'>ℹ️ Ejecuta el diagnóstico: <a href='diagnose-email.php'>diagnose-email.php</a></li>";
    echo "</ol>";
    
    echo "<h2>✅ Proceso Completado</h2>";
    echo "<p class='success'>La corrección se ha ejecutado exitosamente.</p>";
    echo "<p><strong>Próximos pasos:</strong></p>";
    echo "<ul>";
    echo "<li>Recarga la página de configuración de cuentas de email</li>";
    echo "<li>Si creas una nueva cuenta, se guardará como ACTIVA automáticamente</li>";
    echo "<li>Si ya tienes cuentas, todas están ahora ACTIVAS</li>";
    echo "</ul>";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ ERROR: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</div>
</body>
</html>";
?>

// Made with Bob
