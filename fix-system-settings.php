<?php
/**
 * Script para corregir la tabla system_settings
 * Agrega las columnas faltantes
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';

echo "<h1>Corrección de Tabla system_settings</h1>";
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
    
    // Verificar columnas actuales
    echo "<h2>1. Verificando estructura actual...</h2>";
    $stmt = $pdo->query("DESCRIBE system_settings");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "Columnas actuales: " . implode(", ", $columns) . "<br><br>";
    
    $needsCategory = !in_array('category', $columns);
    $needsUpdatedBy = !in_array('updated_by', $columns);
    
    if (!$needsCategory && !$needsUpdatedBy) {
        echo "✅ La tabla ya tiene todas las columnas necesarias<br>";
    } else {
        echo "<h2>2. Agregando columnas faltantes...</h2>";
        
        // Agregar columna category
        if ($needsCategory) {
            echo "Agregando columna 'category'... ";
            try {
                $pdo->exec("ALTER TABLE `system_settings` ADD COLUMN `category` varchar(50) DEFAULT 'general' AFTER `setting_type`");
                echo "✅ OK<br>";
            } catch (PDOException $e) {
                echo "❌ Error: " . $e->getMessage() . "<br>";
            }
        } else {
            echo "✅ Columna 'category' ya existe<br>";
        }
        
        // Agregar columna updated_by
        if ($needsUpdatedBy) {
            echo "Agregando columna 'updated_by'... ";
            try {
                $pdo->exec("ALTER TABLE `system_settings` ADD COLUMN `updated_by` int DEFAULT NULL AFTER `updated_at`");
                echo "✅ OK<br>";
            } catch (PDOException $e) {
                echo "❌ Error: " . $e->getMessage() . "<br>";
            }
        } else {
            echo "✅ Columna 'updated_by' ya existe<br>";
        }
        
        echo "<br>";
    }
    
    // Agregar índices
    echo "<h2>3. Agregando índices...</h2>";
    
    // Índice para category
    try {
        $pdo->exec("ALTER TABLE `system_settings` ADD INDEX `idx_category` (`category`)");
        echo "✅ Índice 'idx_category' agregado<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "✅ Índice 'idx_category' ya existe<br>";
        } else {
            echo "⚠️ Error al agregar índice 'idx_category': " . $e->getMessage() . "<br>";
        }
    }
    
    // Índice para updated_by
    try {
        $pdo->exec("ALTER TABLE `system_settings` ADD INDEX `idx_updated_by` (`updated_by`)");
        echo "✅ Índice 'idx_updated_by' agregado<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "✅ Índice 'idx_updated_by' ya existe<br>";
        } else {
            echo "⚠️ Error al agregar índice 'idx_updated_by': " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br>";
    
    // Agregar foreign key
    echo "<h2>4. Agregando foreign key...</h2>";
    try {
        $pdo->exec("ALTER TABLE `system_settings` ADD CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
        echo "✅ Foreign key 'fk_settings_user' agregada<br>";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate foreign key') !== false || strpos($e->getMessage(), 'already exists') !== false) {
            echo "✅ Foreign key 'fk_settings_user' ya existe<br>";
        } else {
            echo "⚠️ Error al agregar foreign key: " . $e->getMessage() . "<br>";
        }
    }
    
    echo "<br>";
    
    // Verificar estructura final
    echo "<h2>5. Verificando estructura final...</h2>";
    $stmt = $pdo->query("DESCRIBE system_settings");
    $finalColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse;'>";
    echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    foreach ($finalColumns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><hr>";
    echo "<h2>✅ Corrección completada exitosamente</h2>";
    echo "<p><a href='test-settings-save.php'>Probar guardado de configuraciones</a></p>";
    echo "<p><a href='settings.html'>Ir a Configuración</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Error de conexión</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>

// Made with Bob
