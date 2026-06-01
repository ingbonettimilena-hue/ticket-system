<?php
/**
 * Script de depuración para crear cuenta de email
 */

// Activar errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simular sesión de administrador
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['logged_in'] = true;
$_SESSION['role'] = 'admin';
$_SESSION['full_name'] = 'Test Admin';

echo "<h2>🔍 Debug: Crear Cuenta de Email</h2>";

// Cargar dependencias
echo "<h3>1. Cargando dependencias...</h3>";
try {
    require_once __DIR__ . '/../config/settings.php';
    echo "✅ settings.php cargado<br>";
    
    require_once __DIR__ . '/../classes/Database.php';
    echo "✅ Database.php cargado<br>";
    
    require_once __DIR__ . '/../classes/EmailAccount.php';
    echo "✅ EmailAccount.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    die();
}

// Verificar constantes
echo "<h3>2. Verificando constantes...</h3>";
echo "DB_HOST: " . (defined('DB_HOST') ? '✅ ' . DB_HOST : '❌ No definido') . "<br>";
echo "DB_NAME: " . (defined('DB_NAME') ? '✅ ' . DB_NAME : '❌ No definido') . "<br>";
echo "DB_USER: " . (defined('DB_USER') ? '✅ ' . DB_USER : '❌ No definido') . "<br>";
echo "EMAIL_ENCRYPTION_KEY: " . (defined('EMAIL_ENCRYPTION_KEY') ? '✅ Definido' : '❌ No definido') . "<br>";

// Probar conexión a BD
echo "<h3>3. Probando conexión a base de datos...</h3>";
try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión exitosa<br>";
} catch (Exception $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "<br>";
    die();
}

// Verificar tabla email_accounts
echo "<h3>4. Verificando tabla email_accounts...</h3>";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'email_accounts'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabla existe<br>";
        
        // Mostrar estructura
        $stmt = $db->query("DESCRIBE email_accounts");
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th></tr>";
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>{$row['Field']}</td>";
            echo "<td>{$row['Type']}</td>";
            echo "<td>{$row['Null']}</td>";
            echo "<td>{$row['Key']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "❌ Tabla no existe. Ejecuta la migración primero.<br>";
        die();
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    die();
}

// Datos de prueba (los que proporcionaste)
echo "<h3>5. Intentando crear cuenta con tus datos...</h3>";
$testData = [
    'name' => 'vibolab',
    'email' => 'contacto@vibolabdev.com',
    'imap_host' => 'mail.vibolabdev.com',
    'imap_port' => 993,
    'imap_encryption' => 'ssl',
    'imap_username' => 'contacto@vibolabdev.com',
    'imap_password' => 'test_password_123',
    'smtp_host' => 'mail.vibolabdev.com',
    'smtp_port' => 587,  // Puerto SMTP que faltaba
    'smtp_encryption' => 'tls',
    'smtp_username' => 'contacto@vibolabdev.com',
    'smtp_password' => 'test_password_123',
    'default_category_id' => 2,
    'default_priority' => 'media',
    'auto_assign_to' => null,
    'is_active' => true,
    'check_interval' => 300
];

echo "<pre>";
print_r($testData);
echo "</pre>";

try {
    $emailAccount = new EmailAccount();
    $id = $emailAccount->create($testData);
    
    if ($id) {
        echo "✅ <strong>Cuenta creada exitosamente con ID: $id</strong><br>";
        
        // Verificar que se guardó
        $account = $emailAccount->getById($id);
        echo "<h4>Datos guardados:</h4>";
        echo "<pre>";
        print_r($account);
        echo "</pre>";
    } else {
        echo "❌ Error al crear la cuenta (retornó false)<br>";
    }
} catch (Exception $e) {
    echo "❌ Excepción: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<hr>";
echo "<p><a href='test-email-api.php'>← Volver al test principal</a></p>";

// Made with Bob
