<?php
/**
 * Script para Configurar Sistema de Notificaciones
 * Soluciona problemas de configuración detectados
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/classes/Database.php';

echo "<h1>🔧 Configuración del Sistema de Notificaciones</h1>";
echo "<pre>";

$db = Database::getInstance()->getConnection();

// 1. Verificar y agregar columna 'active' a email_accounts
echo "=== 1. VERIFICANDO TABLA email_accounts ===\n";
try {
    // Verificar si la columna existe
    $stmt = $db->query("SHOW COLUMNS FROM email_accounts LIKE 'active'");
    
    if ($stmt->rowCount() == 0) {
        echo "⚠️ Columna 'active' no existe, agregando...\n";
        
        $db->exec("ALTER TABLE email_accounts ADD COLUMN active TINYINT(1) DEFAULT 1 AFTER smtp_encryption");
        
        echo "✅ Columna 'active' agregada exitosamente\n";
        
        // Activar todas las cuentas existentes
        $db->exec("UPDATE email_accounts SET active = 1");
        echo "✅ Todas las cuentas existentes marcadas como activas\n";
    } else {
        echo "✅ Columna 'active' ya existe\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 2. Configurar notificaciones en system_settings
echo "\n=== 2. CONFIGURANDO NOTIFICACIONES ===\n";
try {
    // Verificar si existe la configuración
    $stmt = $db->prepare("SELECT * FROM system_settings WHERE setting_key = 'email_notifications'");
    $stmt->execute();
    $setting = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$setting) {
        echo "⚠️ Configuración 'email_notifications' no existe, creando...\n";
        
        $stmt = $db->prepare("
            INSERT INTO system_settings (setting_key, setting_value, setting_type, description)
            VALUES ('email_notifications', '1', 'boolean', 'Habilitar notificaciones por email a clientes')
        ");
        $stmt->execute();
        
        echo "✅ Notificaciones habilitadas en configuración\n";
    } else {
        // Actualizar a habilitado
        $stmt = $db->prepare("UPDATE system_settings SET setting_value = '1' WHERE setting_key = 'email_notifications'");
        $stmt->execute();
        
        echo "✅ Notificaciones actualizadas a habilitado\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 3. Verificar cuentas de email
echo "\n=== 3. VERIFICANDO CUENTAS DE EMAIL ===\n";
try {
    $stmt = $db->query("SELECT id, email, smtp_host, active FROM email_accounts");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($accounts)) {
        echo "⚠️ NO hay cuentas de email configuradas\n";
        echo "   Debe agregar una cuenta SMTP en settings.html\n";
    } else {
        echo "✅ Cuentas encontradas: " . count($accounts) . "\n";
        foreach ($accounts as $account) {
            $status = $account['active'] ? '✅ Activa' : '❌ Inactiva';
            echo "   - {$account['email']} ({$account['smtp_host']}) - $status\n";
        }
        
        // Contar activas
        $activeCount = array_filter($accounts, function($a) { return $a['active']; });
        if (empty($activeCount)) {
            echo "\n⚠️ ADVERTENCIA: No hay cuentas activas\n";
            echo "   Activar al menos una cuenta en settings.html\n";
        }
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 4. Verificar tabla de log
echo "\n=== 4. VERIFICANDO TABLA DE LOG ===\n";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'email_notifications_log'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabla email_notifications_log existe\n";
    } else {
        echo "⚠️ Tabla email_notifications_log NO existe\n";
        echo "   Creando tabla...\n";
        
        $sql = "CREATE TABLE IF NOT EXISTS email_notifications_log (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ticket_id INT NOT NULL,
            recipient VARCHAR(255) NOT NULL,
            notification_type VARCHAR(50) NOT NULL,
            related_id INT NULL,
            details TEXT NULL,
            sent_at DATETIME NOT NULL,
            INDEX idx_ticket (ticket_id),
            INDEX idx_sent_at (sent_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $db->exec($sql);
        echo "✅ Tabla email_notifications_log creada\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 5. Resumen final
echo "\n=== 5. RESUMEN ===\n";
echo "✅ Configuración completada\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "1. Verificar que tienes al menos una cuenta SMTP configurada\n";
echo "   → Ir a settings.html → Pestaña 'Cuentas de Email'\n";
echo "2. Probar el sistema con test-send-notification.php\n";
echo "3. Agregar un comentario en un ticket para verificar\n";

echo "\n</pre>";
echo "<p><a href='test-notification-system.php'>Ejecutar Diagnóstico Completo</a></p>";
echo "<p><a href='test-send-notification.php'>Probar Envío de Notificación</a></p>";
echo "<p><a href='settings.html'>Ir a Configuración</a></p>";
?>

// Made with Bob
