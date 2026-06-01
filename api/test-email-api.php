<?php
/**
 * Script de prueba para diagnosticar problemas con la API de email
 */

// Mostrar todos los errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Diagnóstico de API de Email</h2>";

echo "<h3>1. Verificando archivos requeridos...</h3>";

$files = [
    '../config/settings.php',
    '../config/database.php',
    '../classes/Database.php',
    '../classes/EmailAccount.php'
];

foreach ($files as $file) {
    $fullPath = __DIR__ . '/' . $file;
    if (file_exists($fullPath)) {
        echo "✅ $file existe<br>";
    } else {
        echo "❌ $file NO existe<br>";
    }
}

echo "<h3>2. Cargando archivos...</h3>";

try {
    require_once __DIR__ . '/../config/settings.php';
    echo "✅ settings.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error cargando settings.php: " . $e->getMessage() . "<br>";
    exit;
}

try {
    require_once __DIR__ . '/../classes/Database.php';
    echo "✅ Database.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error cargando Database.php: " . $e->getMessage() . "<br>";
    exit;
}

try {
    require_once __DIR__ . '/../classes/EmailAccount.php';
    echo "✅ EmailAccount.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error cargando EmailAccount.php: " . $e->getMessage() . "<br>";
    exit;
}

echo "<h3>3. Verificando constantes...</h3>";

$constants = ['DB_HOST', 'DB_NAME', 'DB_USER', 'ROLE_ADMIN'];
foreach ($constants as $const) {
    if (defined($const)) {
        echo "✅ $const definida<br>";
    } else {
        echo "❌ $const NO definida<br>";
    }
}

if (defined('EMAIL_ENCRYPTION_KEY')) {
    echo "✅ EMAIL_ENCRYPTION_KEY definida<br>";
} else {
    echo "⚠️ EMAIL_ENCRYPTION_KEY NO definida (se usará valor por defecto)<br>";
}

echo "<h3>4. Probando conexión a base de datos...</h3>";

try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión a base de datos exitosa<br>";
} catch (Exception $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "<br>";
    exit;
}

echo "<h3>5. Verificando tabla email_accounts...</h3>";

try {
    $stmt = $db->query("SHOW TABLES LIKE 'email_accounts'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabla email_accounts existe<br>";
        
        // Verificar estructura
        $stmt = $db->query("DESCRIBE email_accounts");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Columnas: " . implode(', ', $columns) . "<br>";
    } else {
        echo "❌ Tabla email_accounts NO existe<br>";
        echo "⚠️ Ejecuta el script install/migration_email_accounts.sql<br>";
    }
} catch (Exception $e) {
    echo "❌ Error verificando tabla: " . $e->getMessage() . "<br>";
}

echo "<h3>6. Probando clase EmailAccount...</h3>";

try {
    $emailAccount = new EmailAccount();
    echo "✅ Instancia de EmailAccount creada<br>";
    
    $accounts = $emailAccount->getAll();
    echo "✅ Método getAll() funciona<br>";
    echo "Cuentas encontradas: " . count($accounts) . "<br>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}

echo "<h3>7. Probando API directamente...</h3>";

try {
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SESSION['user_id'] = 1;
    $_SESSION['user_role'] = 'admin';
    
    ob_start();
    include __DIR__ . '/email-accounts.php';
    $output = ob_get_clean();
    
    echo "Respuesta de la API:<br>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<h3>✅ Diagnóstico completado</h3>";

// Made with Bob
