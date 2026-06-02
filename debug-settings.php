<?php
/**
 * Script de diagnóstico para configuraciones del sistema
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/logs/debug-settings.log');

// Capturar todos los errores
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    $msg = "Error [$errno]: $errstr en $errfile línea $errline";
    error_log($msg);
    echo "<div style='background: #fee; padding: 10px; margin: 10px 0; border-left: 4px solid #f00;'>$msg</div>";
});

echo "<h1>🔍 Diagnóstico de Configuraciones del Sistema</h1>";
echo "<hr>";

// Test 1: Verificar archivos requeridos
echo "<h2>1. Verificando archivos requeridos</h2>";
$files = [
    'config/settings.php',
    'classes/Database.php',
    'classes/SystemSettings.php'
];

foreach ($files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file NO existe<br>";
    }
}
echo "<br>";

// Test 2: Cargar archivos
echo "<h2>2. Cargando archivos</h2>";
try {
    require_once __DIR__ . '/config/settings.php';
    echo "✅ config/settings.php cargado<br>";
    
    require_once __DIR__ . '/classes/Database.php';
    echo "✅ classes/Database.php cargado<br>";
    
    require_once __DIR__ . '/classes/SystemSettings.php';
    echo "✅ classes/SystemSettings.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error al cargar archivos: " . $e->getMessage() . "<br>";
    exit;
}
echo "<br>";

// Test 3: Verificar sesión
echo "<h2>3. Verificando sesión</h2>";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['user_id'])) {
    echo "✅ Usuario autenticado: ID " . $_SESSION['user_id'] . "<br>";
    echo "✅ Rol: " . ($_SESSION['role'] ?? 'No definido') . "<br>";
} else {
    echo "⚠️ No hay sesión activa. Iniciando sesión de prueba...<br>";
    $_SESSION['user_id'] = 1;
    $_SESSION['role'] = 'admin';
    echo "✅ Sesión de prueba iniciada<br>";
}
echo "<br>";

// Test 4: Verificar conexión a base de datos
echo "<h2>4. Verificando conexión a base de datos</h2>";
try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión exitosa<br>";
    
    // Verificar tabla system_settings
    $stmt = $db->query("SHOW TABLES LIKE 'system_settings'");
    if ($stmt->fetch()) {
        echo "✅ Tabla system_settings existe<br>";
        
        // Verificar estructura
        $stmt = $db->query("DESCRIBE system_settings");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "✅ Columnas: " . implode(", ", $columns) . "<br>";
    } else {
        echo "❌ Tabla system_settings NO existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error de base de datos: " . $e->getMessage() . "<br>";
}
echo "<br>";

// Test 5: Crear instancia de SystemSettings
echo "<h2>5. Creando instancia de SystemSettings</h2>";
try {
    $settings = new SystemSettings();
    echo "✅ Instancia creada correctamente<br>";
} catch (Exception $e) {
    echo "❌ Error al crear instancia: " . $e->getMessage() . "<br>";
    exit;
}
echo "<br>";

// Test 6: Probar lectura de configuraciones
echo "<h2>6. Probando lectura de configuraciones</h2>";
try {
    $allSettings = $settings->getAll();
    echo "✅ Lectura exitosa. Total de categorías: " . count($allSettings) . "<br>";
    
    if (!empty($allSettings)) {
        echo "<details><summary>Ver configuraciones</summary><pre>";
        print_r($allSettings);
        echo "</pre></details>";
    }
} catch (Exception $e) {
    echo "❌ Error al leer: " . $e->getMessage() . "<br>";
}
echo "<br>";

// Test 7: Probar guardado simple
echo "<h2>7. Probando guardado simple</h2>";
try {
    $testKey = 'debug_test_' . time();
    $result = $settings->set($testKey, 'test_value', 'string', 'general', 'Test de diagnóstico');
    
    if ($result) {
        echo "✅ Guardado exitoso<br>";
        
        // Verificar que se guardó
        $value = $settings->get($testKey);
        if ($value === 'test_value') {
            echo "✅ Verificación exitosa: valor leído correctamente<br>";
            
            // Limpiar
            $settings->delete($testKey);
            echo "✅ Limpieza completada<br>";
        } else {
            echo "⚠️ Valor leído no coincide: '$value'<br>";
        }
    } else {
        echo "❌ Guardado falló<br>";
    }
} catch (Exception $e) {
    echo "❌ Error al guardar: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
echo "<br>";

// Test 8: Simular petición POST del frontend
echo "<h2>8. Simulando petición POST del frontend</h2>";
$testData = [
    'settings' => [
        'test_setting_1' => ['value' => 'valor1', 'type' => 'string', 'category' => 'general'],
        'test_setting_2' => ['value' => 123, 'type' => 'number', 'category' => 'general'],
        'test_setting_3' => ['value' => true, 'type' => 'boolean', 'category' => 'general']
    ]
];

echo "Datos de prueba:<br><pre>" . json_encode($testData, JSON_PRETTY_PRINT) . "</pre>";

try {
    if (isset($testData['settings']) && is_array($testData['settings'])) {
        $success = true;
        $count = 0;
        
        foreach ($testData['settings'] as $key => $config) {
            $value = $config['value'];
            $type = $config['type'] ?? 'string';
            $category = $config['category'] ?? 'general';
            $description = $config['description'] ?? null;
            
            echo "Guardando '$key'... ";
            if ($settings->set($key, $value, $type, $category, $description)) {
                echo "✅<br>";
                $count++;
            } else {
                echo "❌<br>";
                $success = false;
            }
        }
        
        if ($success && $count > 0) {
            echo "<br>✅ Todas las configuraciones guardadas ($count)<br>";
            
            // Limpiar
            foreach ($testData['settings'] as $key => $config) {
                $settings->delete($key);
            }
            echo "✅ Limpieza completada<br>";
        } else {
            echo "<br>❌ Algunas configuraciones fallaron<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error en simulación: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}
echo "<br>";

// Test 9: Verificar permisos de escritura
echo "<h2>9. Verificando permisos</h2>";
$logDir = __DIR__ . '/logs';
if (is_writable($logDir)) {
    echo "✅ Directorio logs tiene permisos de escritura<br>";
} else {
    echo "⚠️ Directorio logs NO tiene permisos de escritura<br>";
}
echo "<br>";

// Test 10: Revisar logs recientes
echo "<h2>10. Logs recientes</h2>";
$logFile = __DIR__ . '/logs/debug-settings.log';
if (file_exists($logFile)) {
    $logs = file_get_contents($logFile);
    if (!empty($logs)) {
        echo "<pre style='background: #f5f5f5; padding: 10px; max-height: 300px; overflow: auto;'>";
        echo htmlspecialchars($logs);
        echo "</pre>";
    } else {
        echo "✅ No hay errores registrados<br>";
    }
} else {
    echo "✅ No hay archivo de log (no se han registrado errores)<br>";
}

echo "<hr>";
echo "<h2>✅ Diagnóstico completado</h2>";
echo "<p><a href='settings.html'>Ir a Configuración</a> | <a href='test-settings-save.php'>Probar guardado</a></p>";
?>

// Made with Bob
