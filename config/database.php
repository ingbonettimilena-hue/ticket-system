<?php
/**
 * Configuración de Base de Datos
 * 
 * Este archivo contiene la configuración para la conexión a la base de datos MySQL.
 * Asegúrese de actualizar estos valores según su entorno.
 */

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'ticket_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');
define('DB_CHARSET', 'utf8mb4');

// Clave de encriptación para contraseñas de email
define('EMAIL_ENCRYPTION_KEY', 'ticket_system_email_key_' . md5(DB_NAME . DB_HOST));

// Opciones de PDO
define('DB_OPTIONS', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);

/**
 * Obtener conexión a la base de datos
 * 
 * @return PDO Instancia de conexión PDO
 * @throws PDOException Si la conexión falla
 */
function getDBConnection() {
    static $pdo = null;
    
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, DB_OPTIONS);
        } catch (PDOException $e) {
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            throw new PDOException("Error al conectar con la base de datos");
        }
    }
    
    return $pdo;
}

// Made with Bob
