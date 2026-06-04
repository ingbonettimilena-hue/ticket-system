<?php
/**
 * Instalador del Sistema de Filtros de Email
 * 
 * Este script:
 * 1. Crea las tablas necesarias (email_filters, filtered_emails)
 * 2. Inserta filtros predeterminados
 * 3. Verifica la instalación
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

echo "=== Instalador del Sistema de Filtros de Email ===\n\n";

try {
    $db = Database::getInstance()->getConnection();
    
    // Leer el archivo SQL
    $sqlFile = __DIR__ . '/install/create-email-filters-table.sql';
    
    if (!file_exists($sqlFile)) {
        die("ERROR: No se encuentra el archivo SQL: $sqlFile\n");
    }
    
    echo "Leyendo archivo SQL...\n";
    $sql = file_get_contents($sqlFile);
    
    // Dividir en statements individuales
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && 
                   !preg_match('/^--/', $stmt) && 
                   !preg_match('/^\/\*/', $stmt);
        }
    );
    
    echo "Ejecutando statements SQL...\n\n";
    
    $executed = 0;
    foreach ($statements as $statement) {
        if (trim($statement)) {
            try {
                $db->exec($statement);
                $executed++;
            } catch (PDOException $e) {
                // Ignorar errores de "tabla ya existe" o "registro duplicado"
                if (strpos($e->getMessage(), 'already exists') === false &&
                    strpos($e->getMessage(), 'Duplicate entry') === false) {
                    echo "⚠ Advertencia: " . $e->getMessage() . "\n";
                }
            }
        }
    }
    
    echo "✓ $executed statements ejecutados\n\n";
    
    // Verificar instalación
    echo "Verificando instalación...\n";
    
    // Verificar tabla email_filters
    $stmt = $db->query("SHOW TABLES LIKE 'email_filters'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Tabla 'email_filters' creada\n";
        
        $stmt = $db->query("SELECT COUNT(*) as total FROM email_filters");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "  - {$result['total']} filtros predeterminados instalados\n";
    } else {
        echo "✗ ERROR: Tabla 'email_filters' no encontrada\n";
    }
    
    // Verificar tabla filtered_emails
    $stmt = $db->query("SHOW TABLES LIKE 'filtered_emails'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Tabla 'filtered_emails' creada\n";
    } else {
        echo "✗ ERROR: Tabla 'filtered_emails' no encontrada\n";
    }
    
    // Mostrar filtros instalados
    echo "\n=== Filtros Predeterminados Instalados ===\n";
    $stmt = $db->query("
        SELECT name, filter_type, filter_value, action, priority, active 
        FROM email_filters 
        ORDER BY priority DESC, name ASC
    ");
    $filters = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($filters as $filter) {
        $status = $filter['active'] ? '✓' : '✗';
        echo "$status [{$filter['priority']}] {$filter['name']}\n";
        echo "   Tipo: {$filter['filter_type']} | Valor: {$filter['filter_value']} | Acción: {$filter['action']}\n";
    }
    
    echo "\n=== Instalación Completada ===\n\n";
    
    echo "PRÓXIMOS PASOS:\n";
    echo "---------------\n";
    echo "1. Revise los filtros predeterminados en la base de datos\n";
    echo "2. Active/desactive filtros según sus necesidades\n";
    echo "3. Agregue filtros personalizados usando la API o directamente en la BD\n";
    echo "4. Pruebe enviando emails de prueba\n";
    echo "5. Revise los emails filtrados en la tabla 'filtered_emails'\n\n";
    
    echo "GESTIÓN DE FILTROS:\n";
    echo "-------------------\n";
    echo "- API: api/email-filters.php (próximamente)\n";
    echo "- Clase: classes/EmailFilter.php\n";
    echo "- Logs: tabla filtered_emails\n\n";
    
    echo "TIPOS DE FILTROS DISPONIBLES:\n";
    echo "------------------------------\n";
    echo "- sender_email: Filtra por email del remitente (contiene)\n";
    echo "- sender_domain: Filtra por dominio del remitente\n";
    echo "- subject_keyword: Filtra por palabra clave en asunto\n";
    echo "- body_keyword: Filtra por palabra clave en cuerpo\n";
    echo "- sender_blacklist: Lista negra exacta de emails\n";
    echo "- sender_whitelist: Lista blanca (siempre permite)\n\n";
    
    echo "ACCIONES DISPONIBLES:\n";
    echo "---------------------\n";
    echo "- block: Bloquea el email (no crea ticket)\n";
    echo "- allow: Permite el email (crea ticket)\n";
    echo "- mark_spam: Marca como spam (no crea ticket)\n\n";
    
} catch (PDOException $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    echo "\nERROR: " . $e->getMessage() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
    exit(1);
} catch (Exception $e) {
    echo "\nERROR: " . $e->getMessage() . "\n";
    exit(1);
}

?>

// Made with Bob
