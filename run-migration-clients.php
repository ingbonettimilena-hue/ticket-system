<?php
/**
 * Script para ejecutar la migración de clientes
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/config/database.php';

try {
    $db = Database::getInstance()->getConnection();
    
    echo "Ejecutando migración de clientes...\n";
    
    // Leer el archivo SQL
    $sql = file_get_contents('install/migration_clients.sql');
    
    if (!$sql) {
        throw new Exception("No se pudo leer el archivo de migración");
    }
    
    // Ejecutar la migración
    $db->exec($sql);
    
    echo "✓ Migración de clientes ejecutada exitosamente\n";
    echo "✓ Tabla 'clients' creada\n";
    echo "✓ Columna 'client_id' agregada a la tabla 'tickets'\n";
    echo "✓ Datos de clientes migrados desde tickets\n";
    
} catch (PDOException $e) {
    echo "✗ Error de base de datos: " . $e->getMessage() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}

// Made with Bob
