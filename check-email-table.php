<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Estructura de la tabla email_accounts:\n\n";
    $stmt = $db->query('DESCRIBE email_accounts');
    
    echo str_pad("Campo", 25) . str_pad("Tipo", 20) . str_pad("Null", 10) . str_pad("Default", 15) . "\n";
    echo str_repeat("-", 70) . "\n";
    
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo str_pad($row['Field'], 25) . 
             str_pad($row['Type'], 20) . 
             str_pad($row['Null'], 10) . 
             str_pad($row['Default'] ?? 'NULL', 15) . "\n";
    }
    
    echo "\n\nCuentas existentes:\n\n";
    $stmt = $db->query('SELECT id, name, email, is_active, last_check, created_at FROM email_accounts');
    
    if ($stmt->rowCount() > 0) {
        echo str_pad("ID", 5) . str_pad("Nombre", 30) . str_pad("Email", 35) . str_pad("Estado", 12) . str_pad("Última Verificación", 20) . "\n";
        echo str_repeat("-", 102) . "\n";
        
        while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $estado = $row['is_active'] == 1 ? 'ACTIVA' : 'INACTIVA';
            $lastCheck = $row['last_check'] ? date('d/m/Y H:i', strtotime($row['last_check'])) : 'Nunca';
            
            echo str_pad($row['id'], 5) .
                 str_pad($row['name'], 30) .
                 str_pad($row['email'], 35) .
                 str_pad($estado, 12) .
                 str_pad($lastCheck, 20) . "\n";
        }
    } else {
        echo "No hay cuentas configuradas.\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>

// Made with Bob
