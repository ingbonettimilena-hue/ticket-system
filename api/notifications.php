<?php
/**
 * API de Notificaciones
 * 
 * Endpoints para gestión de notificaciones
 */

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../classes/Notification.php';

// Requerir autenticación
requireAuth();

// Configurar headers
header('Content-Type: application/json');

// Obtener método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Instanciar clase
$notification = new Notification();
$userId = getCurrentUserId();

try {
    switch ($method) {
        case 'GET':
            handleGet($notification, $userId);
            break;
            
        case 'POST':
            handlePost($notification, $userId);
            break;
            
        case 'PUT':
            handlePut($notification, $userId);
            break;
            
        case 'DELETE':
            handleDelete($notification, $userId);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
    
} catch (Exception $e) {
    logActivity("Error en API notificaciones: " . $e->getMessage(), 'error');
    jsonResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}

/**
 * Manejar peticiones GET
 */
function handleGet($notification, $userId) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Listar notificaciones
            $unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === '1';
            $limit = (int)($_GET['limit'] ?? 50);
            
            $notifications = $notification->getUserNotifications($userId, $unreadOnly, $limit);
            
            jsonResponse([
                'success' => true,
                'data' => $notifications
            ]);
            break;
            
        case 'count_unread':
            // Contar no leídas
            $count = $notification->countUnread($userId);
            
            jsonResponse([
                'success' => true,
                'count' => $count
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones POST
 */
function handlePost($notification, $userId) {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'mark_all_read':
            // Marcar todas como leídas
            if ($notification->markAllAsRead($userId)) {
                jsonResponse([
                    'success' => true,
                    'message' => 'Todas las notificaciones marcadas como leídas'
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al marcar notificaciones'], 500);
            }
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones PUT
 */
function handlePut($notification, $userId) {
    parse_str(file_get_contents("php://input"), $_PUT);
    
    $notificationId = $_PUT['id'] ?? null;
    
    if (!$notificationId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    // Verificar que la notificación pertenece al usuario
    $notif = $notification->getUserNotifications($userId, false, 1000);
    $found = false;
    foreach ($notif as $n) {
        if ($n['id'] == $notificationId) {
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        jsonResponse(['success' => false, 'message' => 'Notificación no encontrada'], 404);
    }
    
    if ($notification->markAsRead($notificationId)) {
        jsonResponse([
            'success' => true,
            'message' => 'Notificación marcada como leída'
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al marcar notificación'], 500);
    }
}

/**
 * Manejar peticiones DELETE
 */
function handleDelete($notification, $userId) {
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    $notificationId = $_DELETE['id'] ?? null;
    
    if (!$notificationId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    // Verificar que la notificación pertenece al usuario
    $notif = $notification->getUserNotifications($userId, false, 1000);
    $found = false;
    foreach ($notif as $n) {
        if ($n['id'] == $notificationId) {
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        jsonResponse(['success' => false, 'message' => 'Notificación no encontrada'], 404);
    }
    
    if ($notification->delete($notificationId)) {
        jsonResponse([
            'success' => true,
            'message' => 'Notificación eliminada'
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al eliminar notificación'], 500);
    }
}

// Made with Bob