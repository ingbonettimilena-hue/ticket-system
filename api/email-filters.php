<?php
/**
 * API para gestión de filtros de email
 * Permite crear, leer, actualizar y eliminar filtros
 */

session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/EmailFilter.php';

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit;
}

// Verificar que sea administrador
if ($_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso denegado. Solo administradores.']);
    exit;
}

$emailFilter = new EmailFilter();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($emailFilter);
            break;
            
        case 'POST':
            handlePost($emailFilter);
            break;
            
        case 'PUT':
            handlePut($emailFilter);
            break;
            
        case 'DELETE':
            handleDelete($emailFilter);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}

/**
 * GET - Obtener filtros o estadísticas
 */
function handleGet($emailFilter) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Obtener todos los filtros
            $filters = $emailFilter->getAllFilters();
            echo json_encode([
                'success' => true,
                'filters' => $filters
            ]);
            break;
            
        case 'stats':
            // Obtener estadísticas
            $days = $_GET['days'] ?? 30;
            $stats = $emailFilter->getFilterStats($days);
            echo json_encode([
                'success' => true,
                'stats' => $stats,
                'period_days' => $days
            ]);
            break;
            
        case 'filtered':
            // Obtener emails filtrados recientes
            $limit = $_GET['limit'] ?? 50;
            $filtered = $emailFilter->getRecentFilteredEmails($limit);
            echo json_encode([
                'success' => true,
                'filtered_emails' => $filtered
            ]);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Acción no válida'
            ]);
    }
}

/**
 * POST - Crear nuevo filtro
 */
function handlePost($emailFilter) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Validar datos requeridos
    $required = ['name', 'filter_type', 'filter_value'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => "Campo requerido: $field"
            ]);
            return;
        }
    }
    
    // Validar tipo de filtro
    $validTypes = ['sender_domain', 'sender_email', 'subject_keyword', 'body_keyword', 'sender_blacklist', 'sender_whitelist'];
    if (!in_array($data['filter_type'], $validTypes)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Tipo de filtro no válido'
        ]);
        return;
    }
    
    // Validar acción
    $validActions = ['block', 'allow', 'mark_spam'];
    if (isset($data['action']) && !in_array($data['action'], $validActions)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Acción no válida'
        ]);
        return;
    }
    
    $result = $emailFilter->createFilter($data);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Filtro creado exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al crear el filtro'
        ]);
    }
}

/**
 * PUT - Actualizar filtro existente
 */
function handlePut($emailFilter) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID del filtro requerido'
        ]);
        return;
    }
    
    $result = $emailFilter->updateFilter($data['id'], $data);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Filtro actualizado exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar el filtro'
        ]);
    }
}

/**
 * DELETE - Eliminar filtro
 */
function handleDelete($emailFilter) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID del filtro requerido'
        ]);
        return;
    }
    
    $result = $emailFilter->deleteFilter($data['id']);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Filtro eliminado exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar el filtro'
        ]);
    }
}

// Made with Bob