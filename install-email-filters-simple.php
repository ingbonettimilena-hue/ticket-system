<?php
/**
 * Instalador Simple del Sistema de Filtros de Email
 */

require_once __DIR__ . '/config/database.php';

echo "=== Instalador Simple del Sistema de Filtros de Email ===\n\n";

// Conectar usando mysqli para evitar problemas de PDO
$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($mysqli->connect_error) {
    die("ERROR de conexión: " . $mysqli->connect_error . "\n");
}

$mysqli->set_charset("utf8mb4");

echo "✓ Conectado a la base de datos\n\n";

// Leer y ejecutar el archivo SQL
$sqlFile = __DIR__ . '/install/create-email-filters-table.sql';

if (!file_exists($sqlFile)) {
    die("ERROR: No se encuentra el archivo SQL\n");
}

$sql = file_get_contents($sqlFile);

// Ejecutar usando multi_query
if ($mysqli->multi_query($sql)) {
    echo "✓ SQL ejecutado exitosamente\n";
    
    // Limpiar resultados
    do {
        if ($result = $mysqli->store_result()) {
            $result->free();
        }
    } while ($mysqli->more_results() && $mysqli->next_result());
    
} else {
    echo "⚠ Error ejecutando SQL: " . $mysqli->error . "\n";
}

echo "\nVerificando instalación...\n";

// Verificar tablas
$result = $mysqli->query("SHOW TABLES LIKE 'email_filters'");
if ($result && $result->num_rows > 0) {
    echo "✓ Tabla 'email_filters' creada\n";
    
    $result = $mysqli->query("SELECT COUNT(*) as total FROM email_filters");
    $row = $result->fetch_assoc();
    echo "  - {$row['total']} filtros instalados\n";
} else {
    echo "✗ Tabla 'email_filters' no encontrada\n";
}

$result = $mysqli->query("SHOW TABLES LIKE 'filtered_emails'");
if ($result && $result->num_rows > 0) {
    echo "✓ Tabla 'filtered_emails' creada\n";
} else {
    echo "✗ Tabla 'filtered_emails' no encontrada\n";
}

echo "\n=== Instalación Completada ===\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "1. Revise la guía completa: GUIA-FILTROS-EMAIL.md\n";
echo "2. Configure filtros personalizados según sus necesidades\n";
echo "3. Pruebe enviando emails de prueba\n";
echo "4. Monitoree los emails filtrados\n\n";

$mysqli->close();

?>

// Made with Bob
