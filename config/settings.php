<?php
/**
 * Configuración General del Sistema
 * 
 * Este archivo contiene constantes y configuraciones globales del sistema.
 */

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Zona horaria
date_default_timezone_set('America/Buenos_Aires');

// Configuración de errores (cambiar en producción)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Rutas del sistema
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads/attachments/');
define('BASE_URL', 'http://localhost/ticket-system');

// Configuración de seguridad
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 3600); // 1 hora en segundos

// Configuración de archivos
define('MAX_FILE_SIZE', 5242880); // 5MB en bytes
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar']);

// Configuración de paginación
define('ITEMS_PER_PAGE', 20);

// Estados de tickets
define('TICKET_STATUS', [
    'abierto' => 'Abierto',
    'en_proceso' => 'En Proceso',
    'pendiente_cliente' => 'Pendiente Cliente',
    'resuelto' => 'Resuelto',
    'cerrado' => 'Cerrado'
]);

// Prioridades de tickets
define('TICKET_PRIORITY', [
    'baja' => 'Baja',
    'media' => 'Media',
    'alta' => 'Alta',
    'urgente' => 'Urgente'
]);

// Colores para prioridades
define('PRIORITY_COLORS', [
    'baja' => '#28a745',
    'media' => '#17a2b8',
    'alta' => '#ffc107',
    'urgente' => '#dc3545'
]);

// Colores para estados
define('STATUS_COLORS', [
    'abierto' => '#007bff',
    'en_proceso' => '#ffc107',
    'pendiente_cliente' => '#6c757d',
    'resuelto' => '#28a745',
    'cerrado' => '#343a40'
]);

// Roles de usuario
define('USER_ROLES', [
    'admin' => 'Administrador',
    'supervisor' => 'Supervisor',
    'tecnico' => 'Técnico',
    'cliente' => 'Cliente'
]);

// Permisos por rol
define('ROLE_PERMISSIONS', [
    'admin' => [
        'view_all_tickets',
        'create_ticket',
        'edit_ticket',
        'delete_ticket',
        'assign_ticket',
        'change_priority',
        'change_status',
        'view_reports',
        'manage_users',
        'manage_categories',
        'manage_settings',
        'view_all_comments',
        'add_internal_comment'
    ],
    'supervisor' => [
        'view_all_tickets',
        'create_ticket',
        'edit_ticket',
        'assign_ticket',
        'change_priority',
        'change_status',
        'view_reports',
        'view_all_comments',
        'add_internal_comment'
    ],
    'tecnico' => [
        'view_assigned_tickets',
        'edit_assigned_ticket',
        'change_status',
        'add_comment',
        'upload_attachment'
    ],
    'cliente' => [
        'view_own_tickets',
        'create_ticket',
        'add_comment',
        'upload_attachment'
    ]
]);

/**
 * Verificar si el usuario tiene un permiso específico
 * 
 * @param string $permission Permiso a verificar
 * @param string $role Rol del usuario (opcional, usa el rol de la sesión si no se proporciona)
 * @return bool True si tiene el permiso, false en caso contrario
 */
function hasPermission($permission, $role = null) {
    if ($role === null) {
        $role = $_SESSION['user_role'] ?? null;
    }
    
    if (!$role || !isset(ROLE_PERMISSIONS[$role])) {
        return false;
    }
    
    return in_array($permission, ROLE_PERMISSIONS[$role]);
}

/**
 * Verificar si el usuario está autenticado
 * 
 * @return bool True si está autenticado, false en caso contrario
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']);
}

/**
 * Verificar si la sesión ha expirado
 * 
 * @return bool True si ha expirado, false en caso contrario
 */
function isSessionExpired() {
    if (!isset($_SESSION['last_activity'])) {
        return true;
    }
    
    return (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT;
}

/**
 * Actualizar el tiempo de última actividad
 */
function updateLastActivity() {
    $_SESSION['last_activity'] = time();
}

/**
 * Generar token CSRF
 * 
 * @return string Token CSRF
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verificar token CSRF
 * 
 * @param string $token Token a verificar
 * @return bool True si es válido, false en caso contrario
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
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
 * Formatear fecha según configuración
 * 
 * @param string $date Fecha a formatear
 * @param string $format Formato (opcional)
 * @return string Fecha formateada
 */
function formatDate($date, $format = 'd/m/Y H:i') {
    if (empty($date)) {
        return '';
    }
    
    $timestamp = is_numeric($date) ? $date : strtotime($date);
    return date($format, $timestamp);
}

/**
 * Obtener color según prioridad
 * 
 * @param string $priority Prioridad
 * @return string Color hexadecimal
 */
function getPriorityColor($priority) {
    return PRIORITY_COLORS[$priority] ?? '#6c757d';
}

/**
 * Obtener color según estado
 * 
 * @param string $status Estado
 * @return string Color hexadecimal
 */
function getStatusColor($status) {
    return STATUS_COLORS[$status] ?? '#6c757d';
}

/**
 * Redirigir a una URL
 * 
 * @param string $url URL de destino
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Mostrar mensaje flash
 * 
 * @param string $type Tipo de mensaje (success, error, warning, info)
 * @param string $message Mensaje a mostrar
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
}

/**
 * Obtener y limpiar mensaje flash
 * 
 * @return array|null Mensaje flash o null si no existe
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Validar formato de email
 * 
 * @param string $email Email a validar
 * @return bool True si es válido, false en caso contrario
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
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
    $max = strlen($chars) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    
    return $password;
}

/**
 * Formatear tamaño de archivo
 * 
 * @param int $bytes Tamaño en bytes
 * @return string Tamaño formateado
 */
function formatFileSize($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

// Made with Bob
