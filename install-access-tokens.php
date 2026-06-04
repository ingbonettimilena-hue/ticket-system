<?php
/**
 * Instalar Sistema de Tokens de Acceso Público
 * Permite a los clientes ver sus tickets sin iniciar sesión
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/classes/Database.php';

echo "<h1>🔐 Instalación de Sistema de Tokens de Acceso</h1>";
echo "<pre>";

$db = Database::getInstance()->getConnection();

// 1. Verificar si la columna ya existe
echo "=== 1. VERIFICANDO COLUMNA access_token ===\n";
try {
    $stmt = $db->query("SHOW COLUMNS FROM tickets LIKE 'access_token'");
    
    if ($stmt->rowCount() > 0) {
        echo "✅ La columna access_token ya existe\n";
    } else {
        echo "⚠️ Columna access_token no existe, agregando...\n";
        
        // Agregar columna
        $db->exec("
            ALTER TABLE tickets 
            ADD COLUMN access_token VARCHAR(64) NULL AFTER email_references,
            ADD INDEX idx_access_token (access_token)
        ");
        
        echo "✅ Columna access_token agregada exitosamente\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit;
}

// 2. Generar tokens para tickets existentes sin token
echo "\n=== 2. GENERANDO TOKENS PARA TICKETS EXISTENTES ===\n";
try {
    // Contar tickets sin token
    $stmt = $db->query("SELECT COUNT(*) as total FROM tickets WHERE access_token IS NULL");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $ticketsWithoutToken = $result['total'];
    
    if ($ticketsWithoutToken > 0) {
        echo "⚠️ Encontrados $ticketsWithoutToken tickets sin token\n";
        echo "Generando tokens...\n";
        
        // Generar tokens
        $db->exec("
            UPDATE tickets 
            SET access_token = SHA2(CONCAT(id, ticket_number, client_email, UNIX_TIMESTAMP(), RAND()), 256)
            WHERE access_token IS NULL
        ");
        
        echo "✅ Tokens generados para $ticketsWithoutToken tickets\n";
    } else {
        echo "✅ Todos los tickets ya tienen token\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 3. Verificar algunos tokens generados
echo "\n=== 3. VERIFICANDO TOKENS GENERADOS ===\n";
try {
    $stmt = $db->query("
        SELECT id, ticket_number, client_email, 
               LEFT(access_token, 16) as token_preview
        FROM tickets 
        WHERE access_token IS NOT NULL
        LIMIT 5
    ");
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($tickets)) {
        echo "✅ Ejemplos de tickets con token:\n";
        foreach ($tickets as $ticket) {
            echo "   - Ticket #{$ticket['ticket_number']}: {$ticket['token_preview']}...\n";
        }
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 4. Probar URL de acceso público
echo "\n=== 4. EJEMPLO DE URL PÚBLICA ===\n";
try {
    $stmt = $db->query("SELECT id, ticket_number, access_token FROM tickets LIMIT 1");
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($ticket) {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = $protocol . '://' . $host;
        
        if (isset($_SERVER['SCRIPT_NAME'])) {
            $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
            if ($scriptDir !== '/' && $scriptDir !== '\\') {
                $baseUrl .= $scriptDir;
            }
        }
        
        $publicUrl = $baseUrl . '/view-ticket.php?token=' . $ticket['access_token'];
        
        echo "✅ URL pública de ejemplo para ticket #{$ticket['ticket_number']}:\n";
        echo "   $publicUrl\n";
        echo "\n   Esta URL permite al cliente ver su ticket sin iniciar sesión\n";
    }
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}

// 5. Resumen
echo "\n=== 5. RESUMEN ===\n";
echo "✅ Sistema de tokens instalado correctamente\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "1. Los nuevos tickets generarán tokens automáticamente\n";
echo "2. Los emails incluirán enlaces a view-ticket.php\n";
echo "3. Los clientes podrán ver sus tickets sin iniciar sesión\n";
echo "4. Los tokens son únicos y seguros (SHA-256)\n";

echo "\n</pre>";
echo "<p><a href='view-ticket.php?token=" . ($ticket['access_token'] ?? '') . "'>Ver Ejemplo de Ticket Público</a></p>";
echo "<p><a href='test-send-notification.php'>Probar Envío de Notificación</a></p>";
?>

// Made with Bob
