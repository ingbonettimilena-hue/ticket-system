<?php
/**
 * Script para activar todas las cuentas de email inactivas
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "=== Activando cuentas de email inactivas ===\n\n";
    
    // Verificar cuentas inactivas
    $stmt = $db->query("SELECT id, name, email, is_active FROM email_accounts WHERE is_active = 0 OR is_active IS NULL");
    $inactiveCuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($inactiveCuentas)) {
        echo "✓ No hay cuentas inactivas. Todas las cuentas están activas.\n\n";
    } else {
        echo "Se encontraron " . count($inactiveCuentas) . " cuenta(s) inactiva(s):\n\n";
        
        foreach ($inactiveCuentas as $cuenta) {
            echo "  - ID: {$cuenta['id']}, Nombre: {$cuenta['name']}, Email: {$cuenta['email']}\n";
        }
        
        echo "\nActivando cuentas...\n";
        
        // Activar todas las cuentas
        $stmt = $db->prepare("UPDATE email_accounts SET is_active = 1 WHERE is_active = 0 OR is_active IS NULL");
        $stmt->execute();
        
        $affected = $stmt->rowCount();
        echo "✓ Se activaron $affected cuenta(s) exitosamente.\n\n";
    }
    
    // Mostrar estado final
    echo "=== Estado actual de todas las cuentas ===\n\n";
    $stmt = $db->query("SELECT id, name, email, is_active, last_check FROM email_accounts ORDER BY id");
    $cuentas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cuentas)) {
        echo "No hay cuentas configuradas en el sistema.\n";
        echo "\nPara agregar una cuenta:\n";
        echo "1. Ve a Configuración > Cuentas de Email en el sistema\n";
        echo "2. O usa la API: POST api/email-accounts.php\n\n";
    } else {
        echo str_pad("ID", 5) . str_pad("Nombre", 30) . str_pad("Email", 40) . str_pad("Estado", 12) . "\n";
        echo str_repeat("-", 87) . "\n";
        
        foreach ($cuentas as $cuenta) {
            $estado = $cuenta['is_active'] == 1 ? '✓ ACTIVA' : '✗ INACTIVA';
            echo str_pad($cuenta['id'], 5) . 
                 str_pad($cuenta['name'], 30) . 
                 str_pad($cuenta['email'], 40) . 
                 str_pad($estado, 12) . "\n";
        }
        echo "\n";
    }
    
    echo "Proceso completado exitosamente.\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>

// Made with Bob
