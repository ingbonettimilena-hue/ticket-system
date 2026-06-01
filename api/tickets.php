<?php
/**
 * API de Tickets
 * 
 * Endpoints para operaciones CRUD de tickets
 */

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../classes/Ticket.php';
require_once __DIR__ . '/../classes/User.php';

// Requerir autenticación
requireAuth();

// Configurar headers
header('Content-Type: application/json');

// Obtener método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Instanciar clases
$ticket = new Ticket();
$user = new User();

try {
    switch ($method) {
        case 'GET':
            handleGet($ticket);
            break;
            
        case 'POST':
            handlePost($ticket);
            break;
            
        case 'PUT':
            handlePut($ticket);
            break;
            
        case 'DELETE':
            handleDelete($ticket);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
    
} catch (Exception $e) {
    logActivity("Error en API tickets: " . $e->getMessage(), 'error');
    jsonResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}

/**
 * Manejar peticiones GET
 */
function handleGet($ticket) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Listar tickets con filtros
            $filters = [
                'status' => $_GET['status'] ?? null,
                'priority' => $_GET['priority'] ?? null,
                'category_id' => $_GET['category'] ?? null,
                'search' => $_GET['search'] ?? null
            ];
            
            // Filtrar por rol
            $role = getCurrentUserRole();
            if ($role === ROLE_CLIENTE) {
                $filters['client_id'] = getCurrentUserId();
            } elseif ($role === ROLE_TECNICO) {
                $filters['assigned_to'] = getCurrentUserId();
            }
            
            // Remover filtros vacíos
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);
            
            $tickets = $ticket->getAllTickets($filters, $page, $perPage);
            $total = $ticket->countTickets($filters);
            
            jsonResponse([
                'success' => true,
                'data' => $tickets,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
            break;
            
        case 'get':
            // Obtener ticket específico
            $id = $_GET['id'] ?? null;
            
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
            }
            
            $ticketData = $ticket->getTicketById($id);
            
            if (!$ticketData) {
                jsonResponse(['success' => false, 'message' => 'Ticket no encontrado'], 404);
            }
            
            // Verificar permisos
            $role = getCurrentUserRole();
            $userId = getCurrentUserId();
            
            if ($role === ROLE_CLIENTE && $ticketData['client_id'] != $userId) {
                jsonResponse(['success' => false, 'message' => 'No tiene permisos'], 403);
            }
            
            // Obtener comentarios
            $includeInternal = in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO]);
            $comments = $ticket->getComments($id, $includeInternal);
            
            // Obtener adjuntos
            $attachments = $ticket->getAttachments($id);
            
            // Obtener historial
            $history = $ticket->getHistory($id);
            
            jsonResponse([
                'success' => true,
                'data' => [
                    'ticket' => $ticketData,
                    'comments' => $comments,
                    'attachments' => $attachments,
                    'history' => $history
                ]
            ]);
            break;
            
        case 'stats':
            // Obtener estadísticas
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $stats = $ticket->getStatistics();
            
            jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
            break;
            
        case 'recent':
            // Obtener tickets recientes
            $limit = (int)($_GET['limit'] ?? 10);
            $recent = $ticket->getRecentTickets($limit);
            
            jsonResponse([
                'success' => true,
                'data' => $recent
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones POST
 */
function handlePost($ticket) {
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            // Crear nuevo ticket
            $data = [
                'subject' => sanitizeInput($_POST['subject'] ?? ''),
                'description' => sanitizeInput($_POST['description'] ?? ''),
                'priority' => $_POST['priority'] ?? 'media',
                'category_id' => !empty($_POST['category_id']) ? $_POST['category_id'] : null,
                'due_date' => !empty($_POST['due_date']) ? $_POST['due_date'] : null
            ];
            
            // Determinar cliente según rol
            $role = getCurrentUserRole();
            if ($role === ROLE_CLIENTE) {
                $data['client_id'] = getCurrentUserId();
            } else {
                $data['client_id'] = $_POST['client_id'] ?? null;
            }
            
            // Asignación (solo admin/supervisor)
            if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
                $data['assigned_to'] = $_POST['assigned_to'] ?? null;
            }
            
            // Validar datos requeridos
            if (empty($data['subject'])) {
                jsonResponse(['success' => false, 'message' => 'El asunto es requerido'], 400);
            }
            
            if (empty($data['description'])) {
                jsonResponse(['success' => false, 'message' => 'La descripción es requerida'], 400);
            }
            
            if (strlen($data['description']) < 20) {
                jsonResponse(['success' => false, 'message' => 'La descripción debe tener al menos 20 caracteres'], 400);
            }
            
            if (!isset($data['client_id']) || $data['client_id'] === null || $data['client_id'] === '') {
                jsonResponse(['success' => false, 'message' => 'El cliente es requerido'], 400);
            }
            
            if (!isset($data['category_id']) || $data['category_id'] === null || $data['category_id'] === '') {
                jsonResponse(['success' => false, 'message' => 'La categoría es requerida'], 400);
            }
            
            // Obtener información del cliente desde la tabla clients
            require_once __DIR__ . '/../classes/Client.php';
            $clientObj = new Client();
            $clientData = $clientObj->getById($data['client_id']);
            
            if ($clientData) {
                $data['client_email'] = $clientData['email'];
                $data['client_name'] = $clientData['full_name'];
            } else {
                jsonResponse(['success' => false, 'message' => 'Cliente no encontrado'], 404);
            }
            
            $ticketId = $ticket->createTicket($data);
            
            if ($ticketId) {
                // Manejar archivos adjuntos
                if (!empty($_FILES['attachments']['name'][0])) {
                    foreach ($_FILES['attachments']['name'] as $key => $name) {
                        if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                            $file = [
                                'name' => $_FILES['attachments']['name'][$key],
                                'type' => $_FILES['attachments']['type'][$key],
                                'tmp_name' => $_FILES['attachments']['tmp_name'][$key],
                                'error' => $_FILES['attachments']['error'][$key],
                                'size' => $_FILES['attachments']['size'][$key]
                            ];
                            
                            try {
                                $fileData = handleFileUpload($file);
                                $ticket->addAttachment([
                                    'ticket_id' => $ticketId,
                                    'filename' => $fileData['filename'],
                                    'original_filename' => $fileData['original_filename'],
                                    'file_path' => $fileData['file_path'],
                                    'file_size' => $fileData['file_size'],
                                    'mime_type' => $fileData['mime_type'],
                                    'uploaded_by' => getCurrentUserId()
                                ]);
                            } catch (Exception $e) {
                                logActivity("Error al subir archivo: " . $e->getMessage(), 'error');
                            }
                        }
                    }
                }
                
                logActivity("Ticket #{$ticketId} creado", 'info');
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Ticket creado exitosamente',
                    'ticket_id' => $ticketId
                ], 201);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al crear ticket'], 500);
            }
            break;
            
        case 'comment':
            // Agregar comentario
            $ticketId = $_POST['ticket_id'] ?? null;
            $comment = sanitizeInput($_POST['comment'] ?? '');
            // Convertir is_internal a entero (0 o 1)
            $isInternal = (isset($_POST['is_internal']) && $_POST['is_internal'] === '1') ? 1 : 0;
            
            if (!$ticketId || empty($comment)) {
                jsonResponse(['success' => false, 'message' => 'Datos incompletos'], 400);
            }
            
            // Verificar permisos para comentarios internos
            if ($isInternal === 1) {
                requireRole([ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO]);
            }
            
            // Pasar todos los parámetros explícitamente, incluyendo is_from_email como 0
            $commentId = $ticket->addComment($ticketId, getCurrentUserId(), $comment, $isInternal, 0, null, null);
            
            if ($commentId) {
                logActivity("Comentario agregado al ticket #{$ticketId}", 'info');
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Comentario agregado',
                    'comment_id' => $commentId
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al agregar comentario'], 500);
            }
            break;
            
        case 'assign':
            // Asignar ticket
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $ticketId = $_POST['ticket_id'] ?? null;
            $technicianId = $_POST['technician_id'] ?? null;
            
            if (!$ticketId || !$technicianId) {
                jsonResponse(['success' => false, 'message' => 'Datos incompletos'], 400);
            }
            
            if ($ticket->assignTicket($ticketId, $technicianId, getCurrentUserId())) {
                logActivity("Ticket #{$ticketId} asignado al técnico #{$technicianId}", 'info');
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Ticket asignado exitosamente'
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al asignar ticket'], 500);
            }
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones PUT
 */
function handlePut($ticket) {
    // Obtener datos del body
    parse_str(file_get_contents("php://input"), $_PUT);
    
    $ticketId = $_PUT['id'] ?? null;
    
    if (!$ticketId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    // Verificar permisos
    $ticketData = $ticket->getTicketById($ticketId);
    if (!$ticketData) {
        jsonResponse(['success' => false, 'message' => 'Ticket no encontrado'], 404);
    }
    
    $role = getCurrentUserRole();
    $userId = getCurrentUserId();
    
    // Clientes solo pueden actualizar sus propios tickets
    if ($role === ROLE_CLIENTE && $ticketData['client_id'] != $userId) {
        jsonResponse(['success' => false, 'message' => 'No tiene permisos'], 403);
    }
    
    // Preparar datos para actualizar
    $data = [];
    
    $allowedFields = ['subject', 'description', 'priority', 'status', 'category_id', 'assigned_to', 'due_date'];
    
    foreach ($allowedFields as $field) {
        if (isset($_PUT[$field])) {
            // Clientes no pueden cambiar estado ni asignación
            if ($role === ROLE_CLIENTE && in_array($field, ['status', 'assigned_to'])) {
                continue;
            }
            
            $data[$field] = $field === 'subject' || $field === 'description' 
                ? sanitizeInput($_PUT[$field]) 
                : $_PUT[$field];
        }
    }
    
    if (empty($data)) {
        jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
    }
    
    if ($ticket->updateTicket($ticketId, $data, $userId)) {
        logActivity("Ticket #{$ticketId} actualizado", 'info');
        
        jsonResponse([
            'success' => true,
            'message' => 'Ticket actualizado exitosamente'
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al actualizar ticket'], 500);
    }
}

/**
 * Manejar peticiones DELETE
 */
function handleDelete($ticket) {
    // Solo admin puede eliminar
    requireRole(ROLE_ADMIN);
    
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    $ticketId = $_DELETE['id'] ?? null;
    
    if (!$ticketId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    if ($ticket->deleteTicket($ticketId)) {
        logActivity("Ticket #{$ticketId} eliminado", 'info');
        
        jsonResponse([
            'success' => true,
            'message' => 'Ticket eliminado exitosamente'
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al eliminar ticket'], 500);
    }
}

// Made with Bob