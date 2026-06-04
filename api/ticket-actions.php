<?php
/**
 * API de Acciones de Tickets
 * Maneja comentarios, cambios de estado y otras acciones con notificaciones automáticas
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Ticket.php';
require_once __DIR__ . '/../classes/TicketNotifier.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

$ticket = new Ticket();
$notifier = new TicketNotifier();

try {
    switch ($action) {
        case 'add_comment':
            handleAddComment($ticket, $notifier);
            break;
            
        case 'change_status':
            handleChangeStatus($ticket, $notifier);
            break;
            
        case 'assign':
            handleAssign($ticket, $notifier);
            break;
            
        case 'resolve':
            handleResolve($ticket, $notifier);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}

/**
 * Agregar comentario y notificar al cliente
 */
function handleAddComment($ticket, $notifier) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['ticket_id']) || empty($data['comment'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Insertar comentario
    $stmt = $db->prepare("
        INSERT INTO comments (ticket_id, user_id, comment, is_internal)
        VALUES (:ticket_id, :user_id, :comment, :is_internal)
    ");
    
    $isInternal = $data['is_internal'] ?? 0;
    
    $result = $stmt->execute([
        ':ticket_id' => $data['ticket_id'],
        ':user_id' => $_SESSION['user_id'],
        ':comment' => $data['comment'],
        ':is_internal' => $isInternal
    ]);
    
    if ($result) {
        $commentId = $db->lastInsertId();
        
        // Enviar notificación al cliente (solo si no es comentario interno)
        $notificationResult = ['success' => true, 'message' => 'Notificación omitida (comentario interno)'];
        if (!$isInternal) {
            $notificationResult = $notifier->notifyNewComment($data['ticket_id'], $commentId);
        }
        
        echo json_encode([
            'success' => true,
            'message' => 'Comentario agregado exitosamente',
            'comment_id' => $commentId,
            'notification' => $notificationResult
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al agregar comentario']);
    }
}

/**
 * Cambiar estado y notificar al cliente
 */
function handleChangeStatus($ticket, $notifier) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['ticket_id']) || empty($data['new_status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Obtener estado actual
    $stmt = $db->prepare("SELECT status FROM tickets WHERE id = :id");
    $stmt->execute([':id' => $data['ticket_id']]);
    $currentTicket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$currentTicket) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Ticket no encontrado']);
        return;
    }
    
    $oldStatus = $currentTicket['status'];
    $newStatus = $data['new_status'];
    
    // Actualizar estado
    $stmt = $db->prepare("
        UPDATE tickets 
        SET status = :status, updated_at = NOW()
        WHERE id = :id
    ");
    
    $result = $stmt->execute([
        ':status' => $newStatus,
        ':id' => $data['ticket_id']
    ]);
    
    if ($result) {
        // Registrar en historial
        $stmt = $db->prepare("
            INSERT INTO ticket_history (ticket_id, user_id, action, old_value, new_value)
            VALUES (:ticket_id, :user_id, 'status_change', :old_value, :new_value)
        ");
        $stmt->execute([
            ':ticket_id' => $data['ticket_id'],
            ':user_id' => $_SESSION['user_id'],
            ':old_value' => $oldStatus,
            ':new_value' => $newStatus
        ]);
        
        // Enviar notificación al cliente
        $notificationResult = $notifier->notifyStatusChange($data['ticket_id'], $oldStatus, $newStatus, $_SESSION['user_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Estado actualizado exitosamente',
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'notification' => $notificationResult
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al actualizar estado']);
    }
}

/**
 * Asignar técnico y notificar al cliente
 */
function handleAssign($ticket, $notifier) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['ticket_id']) || empty($data['technician_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Actualizar asignación
    $stmt = $db->prepare("
        UPDATE tickets 
        SET assigned_to = :technician_id, updated_at = NOW()
        WHERE id = :id
    ");
    
    $result = $stmt->execute([
        ':technician_id' => $data['technician_id'],
        ':id' => $data['ticket_id']
    ]);
    
    if ($result) {
        // Registrar en historial
        $stmt = $db->prepare("
            INSERT INTO ticket_history (ticket_id, user_id, action, new_value)
            VALUES (:ticket_id, :user_id, 'assignment', :new_value)
        ");
        $stmt->execute([
            ':ticket_id' => $data['ticket_id'],
            ':user_id' => $_SESSION['user_id'],
            ':new_value' => $data['technician_id']
        ]);
        
        // Enviar notificación al cliente
        $notificationResult = $notifier->notifyAssignment($data['ticket_id'], $data['technician_id']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ticket asignado exitosamente',
            'notification' => $notificationResult
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al asignar ticket']);
    }
}

/**
 * Marcar como resuelto y notificar al cliente
 */
function handleResolve($ticket, $notifier) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['ticket_id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    $resolutionNote = $data['resolution_note'] ?? null;
    
    // Actualizar estado a resuelto
    $stmt = $db->prepare("
        UPDATE tickets 
        SET status = 'resuelto', 
            resolved_at = NOW(),
            updated_at = NOW()
        WHERE id = :id
    ");
    
    $result = $stmt->execute([':id' => $data['ticket_id']]);
    
    if ($result) {
        // Agregar nota de resolución como comentario si existe
        if ($resolutionNote) {
            $stmt = $db->prepare("
                INSERT INTO comments (ticket_id, user_id, comment, is_internal)
                VALUES (:ticket_id, :user_id, :comment, 0)
            ");
            $stmt->execute([
                ':ticket_id' => $data['ticket_id'],
                ':user_id' => $_SESSION['user_id'],
                ':comment' => "Resolución: " . $resolutionNote
            ]);
        }
        
        // Registrar en historial
        $stmt = $db->prepare("
            INSERT INTO ticket_history (ticket_id, user_id, action, new_value)
            VALUES (:ticket_id, :user_id, 'resolution', :new_value)
        ");
        $stmt->execute([
            ':ticket_id' => $data['ticket_id'],
            ':user_id' => $_SESSION['user_id'],
            ':new_value' => $resolutionNote
        ]);
        
        // Enviar notificación al cliente
        $notificationResult = $notifier->notifyResolution($data['ticket_id'], $resolutionNote);
        
        echo json_encode([
            'success' => true,
            'message' => 'Ticket marcado como resuelto',
            'notification' => $notificationResult
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al resolver ticket']);
    }
}

// Made with Bob