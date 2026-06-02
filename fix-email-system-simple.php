<?php
/**
 * Script simplificado para corregir el sistema de recepción de emails
 * Ejecuta las migraciones statement por statement de forma segura
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h1>🔧 Corrección del Sistema de Recepción de Emails (Versión Simplificada)</h1>";
echo "<hr>";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    echo "✅ Conexión a base de datos exitosa<br><br>";
    
    echo "<h2>Ejecutando migraciones...</h2>";
    
    $migrations = [
        [
            'name' => 'Crear tabla processed_emails',
            'sql' => "CREATE TABLE IF NOT EXISTS processed_emails (
                id INT PRIMARY KEY AUTO_INCREMENT,
                email_account_id INT NOT NULL,
                message_id VARCHAR(255) NOT NULL,
                ticket_id INT NULL,
                processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_message (email_account_id, message_id),
                INDEX idx_message_id (message_id),
                INDEX idx_email_account (email_account_id),
                INDEX idx_processed (processed_at),
                FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
                FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        ],
        [
            'name' => 'Agregar campo default_priority',
            'sql' => "ALTER TABLE email_accounts 
                ADD COLUMN default_priority ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media' 
                AFTER default_category_id",
            'ignore_errors' => ['Duplicate column']
        ],
        [
            'name' => 'Agregar índice idx_email_references en tickets',
            'sql' => "ALTER TABLE tickets 
                ADD INDEX idx_email_references (email_message_id, email_in_reply_to)",
            'ignore_errors' => ['Duplicate key']
        ],
        [
            'name' => 'Agregar índice idx_email_from en comments',
            'sql' => "ALTER TABLE comments 
                ADD INDEX idx_email_from (email_from)",
            'ignore_errors' => ['Duplicate key']
        ],
        [
            'name' => 'Configuración: email_max_attachments',
            'sql' => "INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
                ('email_max_attachments', '10', 'integer', 'Número máximo de adjuntos por email')
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    setting_type = VALUES(setting_type),
                    description = VALUES(description)"
        ],
        [
            'name' => 'Configuración: email_process_batch_size',
            'sql' => "INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
                ('email_process_batch_size', '50', 'integer', 'Cantidad de emails a procesar por lote')
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    setting_type = VALUES(setting_type),
                    description = VALUES(description)"
        ],
        [
            'name' => 'Configuración: email_retry_failed',
            'sql' => "INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
                ('email_retry_failed', '1', 'boolean', 'Reintentar emails fallidos')
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    setting_type = VALUES(setting_type),
                    description = VALUES(description)"
        ],
        [
            'name' => 'Configuración: email_delete_after_process',
            'sql' => "INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
                ('email_delete_after_process', '0', 'boolean', 'Eliminar emails después de procesarlos')
                ON DUPLICATE KEY UPDATE 
                    setting_value = VALUES(setting_value),
                    setting_type = VALUES(setting_type),
                    description = VALUES(description)"
        ]
    ];
    
    $successCount = 0;
    $errorCount = 0;
    $skippedCount = 0;
    
    foreach ($migrations as $migration) {
        echo "<p><strong>{$migration['name']}</strong>: ";
        
        try {
            $pdo->exec($migration['sql']);
            echo "<span style='color: green;'>✅ Exitoso</span></p>";
            $successCount++;
        } catch (PDOException $e) {
            $errorMsg = $e->getMessage();
            $shouldIgnore = false;
            
            // Verificar si es un error que debemos ignorar
            if (isset($migration['ignore_errors'])) {
                foreach ($migration['ignore_errors'] as $ignorePattern) {
                    if (stripos($errorMsg, $ignorePattern) !== false) {
                        $shouldIgnore = true;
                        break;
                    }
                }
            }
            
            // También ignorar errores comunes
            if (stripos($errorMsg, 'already exists') !== false ||
                stripos($errorMsg, 'Duplicate') !== false) {
                $shouldIgnore = true;
            }
            
            if ($shouldIgnore) {
                echo "<span style='color: orange;'>ℹ️ Ya existe</span></p>";
                $skippedCount++;
            } else {
                echo "<span style='color: red;'>❌ Error: " . htmlspecialchars($errorMsg) . "</span></p>";
                $errorCount++;
            }
        }
    }
    
    echo "<br><hr>";
    echo "<h2>📊 Resumen de Migración</h2>";
    echo "<p>✅ Migraciones exitosas: <strong>$successCount</strong></p>";
    echo "<p>ℹ️ Ya existían: <strong>$skippedCount</strong></p>";
    if ($errorCount > 0) {
        echo "<p style='color: red;'>❌ Errores: <strong>$errorCount</strong></p>";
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
            
            // Mostrar estructura si es processed_emails
            if ($table === 'processed_emails') {
                $stmt = $pdo->query("DESCRIBE $table");
                $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo "<details style='margin-left: 2rem;'><summary>Ver estructura</summary>";
                echo "<table border='1' cellpadding='5' style='margin: 10px 0; border-collapse: collapse;'>";
                echo "<tr style='background: #007bff; color: white;'><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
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
    
    // Verificar campo default_priority
    echo "<br><h2>🔍 Verificación de Campos Nuevos</h2>";
    $stmt = $pdo->query("SHOW COLUMNS FROM email_accounts LIKE 'default_priority'");
    if ($stmt->fetch()) {
        echo "✅ Campo <code>default_priority</code> en email_accounts<br>";
    } else {
        echo "⚠️ Campo <code>default_priority</code> NO existe en email_accounts<br>";
    }
    
    // Verificar configuraciones
    echo "<br><h2>⚙️ Configuraciones del Sistema</h2>";
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'email_%' ORDER BY setting_key");
    $settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($settings) > 0) {
        echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
        echo "<tr style='background: #007bff; color: white;'><th>Configuración</th><th>Valor</th></tr>";
        foreach ($settings as $setting) {
            echo "<tr>";
            echo "<td>{$setting['setting_key']}</td>";
            echo "<td>{$setting['setting_value']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<br><hr>";
    if ($errorCount == 0) {
        echo "<h2 style='color: green;'>✅ Migración Completada Exitosamente</h2>";
        echo "<p>El sistema de recepción de emails ha sido corregido y está listo para usar.</p>";
    } else {
        echo "<h2 style='color: orange;'>⚠️ Migración Completada con Advertencias</h2>";
        echo "<p>Algunas migraciones fallaron. Revisa los errores arriba.</p>";
    }
    
    echo "<p><strong>Próximos pasos:</strong></p>";
    echo "<ol>";
    echo "<li>Probar el sistema: <a href='test-email-system.php'>test-email-system.php</a></li>";
    echo "<li>Configurar una cuenta de email en <a href='settings.html'>Configuración → Cuentas de Email</a></li>";
    echo "<li>Probar la conexión IMAP/SMTP</li>";
    echo "<li>Ejecutar manualmente: <code>php workers/email_checker.php</code></li>";
    echo "</ol>";
    
} catch (PDOException $e) {
    echo "<h2 style='color: red;'>❌ Error de Base de Datos</h2>";
    echo "<p style='color: red;'>" . htmlspecialchars($e->getMessage()) . "</p>";
} catch (Exception $e) {
    echo "<h2 style='color: red;'>❌ Error</h2>";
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
}
th {
    text-align: left;
}
details {
    margin: 10px 0;
}
summary {
    cursor: pointer;
    color: #007bff;
    font-weight: bold;
}
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>

// Made with Bob
