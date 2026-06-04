<?php
/**
 * Script para crear/verificar la tabla processed_emails
 * Esta tabla es necesaria para evitar procesar emails duplicados
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "=== Verificación y Corrección de Tabla processed_emails ===\n\n";
    
    // Verificar si la tabla existe
    $stmt = $db->query("SHOW TABLES LIKE 'processed_emails'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        echo "✓ La tabla 'processed_emails' ya existe.\n";
        
        // Verificar estructura
        $stmt = $db->query("DESCRIBE processed_emails");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        echo "  Columnas actuales: " . implode(', ', $columns) . "\n\n";
        
        // Contar registros
        $stmt = $db->query("SELECT COUNT(*) as total FROM processed_emails");
        $count = $stmt->fetch()['total'];
        echo "  Registros existentes: $count\n\n";
        
    } else {
        echo "⚠ La tabla 'processed_emails' NO existe. Creándola...\n\n";
        
        // Crear la tabla
        $sql = "
        CREATE TABLE IF NOT EXISTS processed_emails (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email_account_id INT NOT NULL,
            message_id VARCHAR(255) NOT NULL,
            ticket_id INT NOT NULL,
            processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_message (email_account_id, message_id),
            FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
            FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
            INDEX idx_account (email_account_id),
            INDEX idx_message (message_id),
            INDEX idx_processed_at (processed_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        $db->exec($sql);
        echo "✓ Tabla 'processed_emails' creada exitosamente.\n\n";
    }
    
    // Verificar cuentas de email activas
    echo "=== Verificación de Cuentas de Email ===\n\n";
    $stmt = $db->query("SELECT COUNT(*) as total FROM email_accounts WHERE is_active = 1");
    $activeAccounts = $stmt->fetch()['total'];
    
    if ($activeAccounts > 0) {
        echo "✓ Hay $activeAccounts cuenta(s) de email activa(s).\n\n";
        
        // Mostrar detalles
        $stmt = $db->query("SELECT id, name, email, imap_host, is_active FROM email_accounts");
        $accounts = $stmt->fetchAll();
        
        foreach ($accounts as $account) {
            $status = $account['is_active'] ? '✓ ACTIVA' : '✗ INACTIVA';
            echo "  - {$account['name']} ({$account['email']}) - $status\n";
            echo "    Host IMAP: {$account['imap_host']}\n";
        }
        echo "\n";
    } else {
        echo "⚠ No hay cuentas de email activas configuradas.\n";
        echo "  Configure al menos una cuenta en Configuración > Cuentas de Email\n\n";
    }
    
    // Verificar extensión IMAP
    echo "=== Verificación de Extensión PHP IMAP ===\n\n";
    if (extension_loaded('imap')) {
        echo "✓ La extensión php-imap está instalada y habilitada.\n\n";
    } else {
        echo "✗ ERROR: La extensión php-imap NO está instalada.\n";
        echo "  Debe instalar php-imap para que funcione la verificación de emails.\n";
        echo "  Ver instrucciones en: INSTALAR-PHP-IMAP.md\n\n";
    }
    
    // Verificar configuración del sistema
    echo "=== Verificación de Configuración del Sistema ===\n\n";
    $stmt = $db->query("SELECT * FROM system_settings WHERE setting_key = 'email_check_interval'");
    $setting = $stmt->fetch();
    
    if ($setting) {
        $interval = $setting['setting_value'];
        echo "✓ Intervalo de verificación configurado: $interval segundos\n";
        echo "  (Equivalente a " . ($interval / 60) . " minutos)\n\n";
    } else {
        echo "⚠ No hay intervalo de verificación configurado.\n";
        echo "  Usando valor por defecto: 300 segundos (5 minutos)\n\n";
    }
    
    echo "=== Resumen ===\n\n";
    echo "✓ Base de datos verificada correctamente.\n";
    echo "✓ Tabla processed_emails lista para usar.\n";
    
    if (!extension_loaded('imap')) {
        echo "⚠ IMPORTANTE: Debe instalar php-imap para verificar emails.\n";
    }
    
    if ($activeAccounts == 0) {
        echo "⚠ IMPORTANTE: Configure al menos una cuenta de email activa.\n";
    }
    
    echo "\n¡Verificación completada!\n";
    
} catch (PDOException $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>

// Made with Bob
