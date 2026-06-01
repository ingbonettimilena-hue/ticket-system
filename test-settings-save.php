<?php
/**
 * Script de prueba para guardar configuraciones
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/SystemSettings.php';

// Requerir autenticación
requireAuth();

echo "<h1>Test de Guardado de Configuraciones</h1>";

$settings = new SystemSettings();

// Test 1: Guardar una configuración simple
echo "<h2>Test 1: Guardar configuración simple</h2>";
$result1 = $settings->set('test_key', 'test_value', 'string', 'general', 'Test description');
echo "Resultado: " . ($result1 ? "✅ Éxito" : "❌ Error") . "<br>";

// Test 2: Leer la configuración
echo "<h2>Test 2: Leer configuración</h2>";
$value = $settings->get('test_key');
echo "Valor leído: " . ($value ? $value : "NULL") . "<br>";

// Test 3: Guardar múltiples configuraciones (formato objeto)
echo "<h2>Test 3: Guardar múltiples configuraciones (formato objeto)</h2>";
$multipleSettings = [
    'test_setting_1' => ['value' => 'valor1', 'type' => 'string', 'category' => 'general'],
    'test_setting_2' => ['value' => 123, 'type' => 'number', 'category' => 'general'],
    'test_setting_3' => ['value' => true, 'type' => 'boolean', 'category' => 'general']
];

$result3 = $settings->updateMultiple($multipleSettings);
echo "Resultado: " . ($result3 ? "✅ Éxito" : "❌ Error") . "<br>";

// Test 4: Verificar que se guardaron
echo "<h2>Test 4: Verificar configuraciones guardadas</h2>";
$allSettings = $settings->getByCategory('general');
echo "<pre>";
print_r($allSettings);
echo "</pre>";

// Test 5: Simular petición POST como lo hace settings.html
echo "<h2>Test 5: Simular petición POST</h2>";
$postData = [
    'settings' => [
        'system_name' => ['value' => 'Sistema de Tickets Test', 'type' => 'string', 'category' => 'general'],
        'timezone' => ['value' => 'America/Buenos_Aires', 'type' => 'string', 'category' => 'general']
    ]
];

echo "Datos a enviar:<br><pre>";
print_r($postData);
echo "</pre>";

if (isset($postData['settings']) && is_array($postData['settings'])) {
    $result5 = $settings->updateMultiple($postData['settings']);
    echo "Resultado: " . ($result5 ? "✅ Éxito" : "❌ Error") . "<br>";
} else {
    echo "❌ Formato de datos incorrecto<br>";
}

// Test 6: Verificar errores de base de datos
echo "<h2>Test 6: Verificar conexión a base de datos</h2>";
try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión a base de datos exitosa<br>";
    
    // Verificar que la tabla existe
    $stmt = $db->query("SHOW TABLES LIKE 'system_settings'");
    $tableExists = $stmt->fetch();
    echo "Tabla system_settings: " . ($tableExists ? "✅ Existe" : "❌ No existe") . "<br>";
    
    // Verificar estructura de la tabla
    if ($tableExists) {
        $stmt = $db->query("DESCRIBE system_settings");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "<br>Estructura de la tabla:<br><pre>";
        print_r($columns);
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "❌ Error de base de datos: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<a href='settings.html'>Volver a Configuración</a>";
?>

// Made with Bob
