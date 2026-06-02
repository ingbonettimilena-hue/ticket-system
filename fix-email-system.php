<?php
/**
 * Script para corregir el sistema de recepción de emails
 * Ejecuta las migraciones necesarias en la base de datos
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h1>🔧 Corrección del Sistema de Recepción de Emails</h1>";
echo "<hr>";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true
        ]
    );
    
    echo "✅ Conexión a base de datos exitosa<br><br>";
    
    // Leer el archivo SQL
    $sqlFile = __DIR__ . '/install/fix-email-system.sql';
    if (!file_exists($sqlFile)) {
        throw new Exception("Archivo SQL no encontrado: $sqlFile");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // Ejecutar el archivo SQL completo
    echo "<h2>Ejecutando migraciones...</h2>";
    
    $successCount = 0;
    $errorCount = 0;
    
    try {
        // Ejecutar todo el SQL de una vez
        $pdo->exec($sql);
        echo "✅ Migraciones ejecutadas exitosamente<br>";
        $successCount++;
    } catch (PDOException $e) {
        // Si falla, intentar statement por statement
        echo "⚠️ Ejecutando statement por statement...<br><br>";
        
        // Dividir en statements individuales
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) {
                return !empty($stmt) &&
                       !preg_match('/^--/', $stmt) &&
                       !preg_match('/^\/\*/', $stmt) &&
                       strlen(trim($stmt)) > 10;
            }
        );
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (empty($statement)) continue;
            
            try {
                $pdo->exec($statement . ';');
                $successCount++;
                echo "✅ ";
            } catch (PDOException $e) {
                // Ignorar errores de "ya existe"
                if (strpos($e->getMessage(), 'already exists') !== false ||
                    strpos($e->getMessage(), 'Duplicate') !== false ||
                    strpos($e->getMessage(), 'Column') !== false && strpos($e->getMessage(), 'already exists') !== false) {
                    echo "ℹ️ Ya existe<br>";
                } else {
                    $errorCount++;
                    echo "❌ Error: " . htmlspecialchars(substr($e->getMessage(), 0, 200)) . "<br>";
                }
            }
        }
    }
    
    echo "<br><hr>";
    echo "<h2>📊 Resumen de Migración</h2>";
    echo "<p>✅ Statements ejecutados exitosamente: <strong>$successCount</strong></p>";
    if ($errorCount > 0) {
        echo "<p>❌ Errores encontrados: <strong>$errorCount</strong></p>";
    }
    
    // Verificar tablas creadas
    echo "<br><h2>🔍 Verificación de Tablas</h2>";
    
    $tables = [
        'processed_emails' => 'Tabla para evitar emails duplicados',
        'email_accounts' => 'Cuentas de email configuradas',
        'email_log' => 'Log de emails procesados',
        'tickets' => 'Tickets del sistema',
        'attachments' => 'Adjuntos de tickets'
    ];
    
    foreach ($tables as $table => $description) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->fetch()) {
            echo "✅ <strong>$table</strong>: $description<br>";
            
            // Mostrar estructura si es una tabla nueva
            if ($table === 'processed_emails') {
                $stmt = $pdo->query("DESCRIBE $table");
                $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo "<details style='margin-left: 2rem;'><summary>Ver estructura</summary>";
                echo "<table border='1' cellpadding='5' style='margin: 10px 0;'>";
                echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
                foreach ($columns as $col) {
                    echo "<tr>";
                    echo "<td>{$col['Field']}</td>";
                    echo "<td>{$col['Type']}</td>";
                    echo "<td>{$col['Null']}</td>";
                    echo "<td>{$col['Key']}</td>";
                    echo "</tr>";
                }
                echo "</table></details>";
            }
        } else {
            echo "❌ <strong>$table</strong>: NO EXISTE<br>";
        }
    }
    
    // Verificar campos agregados
    echo "<br><h2>🔍 Verificación de Campos Nuevos</h2>";
    
    $fieldsToCheck = [
        'email_accounts' => ['default_priority', 'created_by'],
        'attachments' => ['file_path']
    ];
    
    foreach ($fieldsToCheck as $table => $fields) {
        echo "<p><strong>Tabla: $table</strong></p>";
        foreach ($fields as $field) {
            $stmt = $pdo->query("SHOW COLUMNS FROM $table LIKE '$field'");
            if ($stmt->fetch()) {
                echo "✅ Campo <code>$field</code> existe<br>";
            } else {
                echo "⚠️ Campo <code>$field</code> NO existe<br>";
            }
        }
    }
    
    // Verificar configuraciones del sistema
    echo "<br><h2>⚙️ Configuraciones del Sistema</h2>";
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'email_%'");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($settings) > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Configuración</th><th>Valor</th></tr>";
        foreach ($settings as $setting) {
            echo "<tr>";
            echo "<td>{$setting['setting_key']}</td>";
            echo "<td>{$setting['setting_value']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><hr>";
    echo "<h2>✅ Migración Completada</h2>";
    echo "<p>El sistema de recepción de emails ha sido corregido y está listo para usar.</p>";
    echo "<p><strong>Próximos pasos:</strong></p>";
    echo "<ol>";
    echo "<li>Configurar una cuenta de email en <a href='settings.html'>Configuración → Cuentas de Email</a></li>";
    echo "<li>Probar la conexión IMAP/SMTP</li>";
    echo "<li>Ejecutar manualmente el worker: <code>php workers/email_checker.php</code></li>";
    echo "<li>Configurar un cron job para verificación automática</li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Error de Base de Datos</h2>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
} catch (Exception $e) {
    echo "<h2>❌ Error</h2>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
    margin: 20px auto;
    padding: 20px;
    background: #f5f5f5;
}
h1, h2 {
    color: #333;
}
code {
    background: #e0e0e0;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
}
table {
    background: white;
    border-collapse: collapse;
    margin: 10px 0;
}
th {
    background: #007bff;
    color: white;
    padding: 8px;
}
td {
    padding: 8px;
}
details {
    margin: 10px 0;
}
summary {
    cursor: pointer;
    color: #007bff;
}
</style>

// Made with Bob
