<?php
/**
 * Configuración General del Sistema
 *
 * Funciones auxiliares y configuración de sesión
 */

// Cargar configuración de base de datos primero
require_once __DIR__ . '/database.php';

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración de zona horaria
date_default_timezone_set('America/Buenos_Aires');

// Configuración de errores (cambiar en producción)
// Para APIs, desactivar display_errors para evitar contaminar JSON
if (php_sapi_name() !== 'cli') {
    ini_set('display_errors', 0);
    ini_set('display_startup_errors', 0);
}
error_reporting(E_ALL);

// Constantes del sistema
define('SITE_NAME', 'Sistema de Gestión de Tickets');
define('SITE_URL', 'http://localhost');
define('UPLOAD_DIR', __DIR__ . '/../uploads/attachments/');
define('MAX_FILE_SIZE', 5242880); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar']);

// Roles del sistema
define('ROLE_ADMIN', 'admin');
define('ROLE_SUPERVISOR', 'supervisor');
define('ROLE_TECNICO', 'tecnico');
define('ROLE_CLIENTE', 'cliente');

/**
 * Verificar si el usuario está autenticado
 * 
 * @return bool True si está autenticado
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Requerir autenticación
 * Redirige al login si no está autenticado
 */
function requireAuth() {
    if (!isAuthenticated()) {
        header('Location: ' . getBaseUrl() . '/login.html?error=' . urlencode('Debe iniciar sesión'));
        exit;
    }
    
    // Verificar timeout de sesión (1 hora por defecto)
    $timeout = 3600;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        session_unset();
        session_destroy();
        header('Location: ' . getBaseUrl() . '/login.html?error=' . urlencode('Sesión expirada'));
        exit;
    }
    
    $_SESSION['last_activity'] = time();
}

/**
 * Verificar rol del usuario
 *
 * @param string|array $roles Rol o roles permitidos
 * @return bool True si tiene el rol
 */
function hasRole($roles) {
    if (!isAuthenticated()) {
        return false;
    }
    
    if (is_string($roles)) {
        $roles = [$roles];
    }
    
    $userRole = $_SESSION['user_role'] ?? $_SESSION['role'] ?? null;
    return $userRole && in_array($userRole, $roles);
}

/**
 * Requerir rol específico
 * 
 * @param string|array $roles Rol o roles requeridos
 */
function requireRole($roles) {
    requireAuth();
    
    if (!hasRole($roles)) {
        http_response_code(403);
        die(json_encode([
            'success' => false,
            'message' => 'No tiene permisos para realizar esta acción'
        ]));
    }
}

/**
 * Obtener ID del usuario actual
 * 
 * @return int|null ID del usuario o null
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Obtener rol del usuario actual
 *
 * @return string|null Rol del usuario o null
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? $_SESSION['role'] ?? null;
}

/**
 * Obtener nombre del usuario actual
 * 
 * @return string|null Nombre del usuario o null
 */
function getCurrentUserName() {
    return $_SESSION['full_name'] ?? null;
}

/**
 * Generar token CSRF
 * 
 * @return string Token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 * 
 * @param string $token Token a verificar
 * @return bool True si es válido
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validar token CSRF de la petición
 */
function validateCSRFToken() {
    $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    
    if (!verifyCSRFToken($token)) {
        http_response_code(403);
        die(json_encode([
            'success' => false,
            'message' => 'Token CSRF inválido'
        ]));
    }
}

/**
 * Sanitizar entrada de usuario
 * 
 * @param string $data Datos a sanitizar
 * @return string Datos sanitizados
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validar email
 * 
 * @param string $email Email a validar
 * @return bool True si es válido
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Formatear fecha
 * 
 * @param string $date Fecha a formatear
 * @param string $format Formato de salida
 * @return string Fecha formateada
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date)) {
        return '';
    }
    
    $timestamp = strtotime($date);
    return date($format, $timestamp);
}

/**
 * Obtener URL base del sitio
 * 
 * @return string URL base
 */
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = dirname($_SERVER['SCRIPT_NAME']);
    
    return $protocol . '://' . $host . $script;
}

/**
 * Redirigir a una URL
 * 
 * @param string $url URL de destino
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Enviar respuesta JSON
 * 
 * @param array $data Datos a enviar
 * @param int $statusCode Código de estado HTTP
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

/**
 * Manejar subida de archivos
 * 
 * @param array $file Archivo de $_FILES
 * @param string $uploadDir Directorio de destino
 * @return array Información del archivo subido
 */
function handleFileUpload($file, $uploadDir = UPLOAD_DIR) {
    // Verificar errores
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Error al subir el archivo');
    }
    
    // Verificar tamaño
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new Exception('El archivo excede el tamaño máximo permitido');
    }
    
    // Verificar extensión
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_EXTENSIONS)) {
        throw new Exception('Tipo de archivo no permitido');
    }
    
    // Generar nombre único
    $filename = uniqid() . '_' . time() . '.' . $extension;
    $filepath = $uploadDir . $filename;
    
    // Crear directorio si no existe
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Mover archivo
    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Error al guardar el archivo');
    }
    
    return [
        'filename' => $filename,
        'original_filename' => $file['name'],
        'file_path' => $filepath,
        'file_size' => $file['size'],
        'mime_type' => $file['type']
    ];
}

/**
 * Eliminar archivo
 * 
 * @param string $filepath Ruta del archivo
 * @return bool True si se eliminó correctamente
 */
function deleteFile($filepath) {
    if (file_exists($filepath)) {
        return unlink($filepath);
    }
    return false;
}

/**
 * Obtener extensión de archivo
 * 
 * @param string $filename Nombre del archivo
 * @return string Extensión
 */
function getFileExtension($filename) {
    return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
}

/**
 * Formatear tamaño de archivo
 * 
 * @param int $bytes Tamaño en bytes
 * @return string Tamaño formateado
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    
    return round($bytes, 2) . ' ' . $units[$i];
}

/**
 * Registrar actividad en log
 * 
 * @param string $message Mensaje a registrar
 * @param string $level Nivel de log (info, warning, error)
 */
function logActivity($message, $level = 'info') {
    $logFile = __DIR__ . '/../logs/activity.log';
    $logDir = dirname($logFile);
    
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $userId = getCurrentUserId() ?? 'guest';
    $logMessage = "[{$timestamp}] [{$level}] [User: {$userId}] {$message}" . PHP_EOL;
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
}

/**
 * Obtener traducción de estado
 * 
 * @param string $status Estado
 * @return string Traducción
 */
function getStatusLabel($status) {
    $labels = [
        'abierto' => 'Abierto',
        'en_proceso' => 'En Proceso',
        'pendiente_cliente' => 'Pendiente Cliente',
        'resuelto' => 'Resuelto',
        'cerrado' => 'Cerrado'
    ];
    
    return $labels[$status] ?? $status;
}

/**
 * Obtener traducción de prioridad
 * 
 * @param string $priority Prioridad
 * @return string Traducción
 */
function getPriorityLabel($priority) {
    $labels = [
        'baja' => 'Baja',
        'media' => 'Media',
        'alta' => 'Alta',
        'urgente' => 'Urgente'
    ];
    
    return $labels[$priority] ?? $priority;
}

/**
 * Obtener traducción de rol
 * 
 * @param string $role Rol
 * @return string Traducción
 */
function getRoleLabel($role) {
    $labels = [
        'admin' => 'Administrador',
        'supervisor' => 'Supervisor',
        'tecnico' => 'Técnico',
        'cliente' => 'Cliente'
    ];
    
    return $labels[$role] ?? $role;
}

/**
 * Generar contraseña aleatoria
 * 
 * @param int $length Longitud de la contraseña
 * @return string Contraseña generada
 */
function generateRandomPassword($length = 12) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*';
    $password = '';
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, strlen($chars) - 1)];
    }
    
    return $password;
}

// Made with Bob
