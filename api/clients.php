<?php
/**
 * API de Clientes
 * Gestiona las operaciones CRUD de clientes
 */

// Configuración de errores para producción
ini_set('display_errors', 0);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Iniciar sesión
session_start();

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autenticado']);
    exit;
}

// Incluir clases necesarias
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/Client.php';

// Función helper para obtener el ID del usuario actual
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

// Función helper para verificar permisos de admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

try {
    $client = new Client();
    $method = $_SERVER['REQUEST_METHOD'];
    
    switch ($method) {
        case 'GET':
            handleGet($client);
            break;
            
        case 'POST':
            handlePost($client);
            break;
            
        case 'PUT':
            handlePut($client);
            break;
            
        case 'DELETE':
            handleDelete($client);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            break;
    }
    
} catch (Exception $e) {
    error_log("API Clients Error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error en el servidor: ' . $e->getMessage()
    ]);
}

/**
 * Manejar peticiones GET
 */
function handleGet($client) {
    // Obtener cliente por ID
    if (isset($_GET['id'])) {
        $clientData = $client->getById($_GET['id']);
        
        if ($clientData) {
            echo json_encode([
                'success' => true,
                'data' => $clientData
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Cliente no encontrado'
            ]);
        }
        return;
    }
    
    // Obtener cliente por email
    if (isset($_GET['email'])) {
        $clientData = $client->getByEmail($_GET['email']);
        
        if ($clientData) {
            echo json_encode([
                'success' => true,
                'data' => $clientData
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Cliente no encontrado'
            ]);
        }
        return;
    }
    
    // Obtener tickets de un cliente
    if (isset($_GET['client_id']) && isset($_GET['tickets'])) {
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
        
        $tickets = $client->getTickets($_GET['client_id'], $page, $perPage);
        
        echo json_encode([
            'success' => true,
            'data' => $tickets,
            'page' => $page,
            'per_page' => $perPage
        ]);
        return;
    }
    
    // Listar todos los clientes
    $filters = [];
    
    if (isset($_GET['search'])) {
        $filters['search'] = $_GET['search'];
    }
    
    if (isset($_GET['active'])) {
        $filters['active'] = $_GET['active'];
    }
    
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 20;
    
    $clients = $client->getAll($filters, $page, $perPage);
    $total = $client->count($filters);
    
    echo json_encode([
        'success' => true,
        'data' => $clients,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => ceil($total / $perPage)
        ]
    ]);
}

/**
 * Manejar peticiones POST (crear)
 */
function handlePost($client) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Datos inválidos'
        ]);
        return;
    }
    
    // Validar campos requeridos
    if (empty($data['email']) || empty($data['full_name'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email y nombre completo son requeridos'
        ]);
        return;
    }
    
    // Validar formato de email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email inválido'
        ]);
        return;
    }
    
    try {
        $clientId = $client->create($data);
        
        if ($clientId) {
            $newClient = $client->getById($clientId);
            
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'message' => 'Cliente creado exitosamente',
                'data' => $newClient
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error al crear el cliente'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

/**
 * Manejar peticiones PUT (actualizar)
 */
function handlePut($client) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID de cliente requerido'
        ]);
        return;
    }
    
    $clientId = $data['id'];
    unset($data['id']);
    
    // Validar email si se está actualizando
    if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email inválido'
        ]);
        return;
    }
    
    try {
        $result = $client->update($clientId, $data);
        
        if ($result) {
            $updatedClient = $client->getById($clientId);
            
            echo json_encode([
                'success' => true,
                'message' => 'Cliente actualizado exitosamente',
                'data' => $updatedClient
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error al actualizar el cliente'
            ]);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
    }
}

/**
 * Manejar peticiones DELETE
 */
function handleDelete($client) {
    // Solo administradores pueden eliminar clientes
    if (!isAdmin()) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'No tiene permisos para eliminar clientes'
        ]);
        return;
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID de cliente requerido'
        ]);
        return;
    }
    
    $result = $client->delete($data['id']);
    
    if ($result) {
        echo json_encode([
            'success' => true,
            'message' => 'Cliente eliminado exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar el cliente'
        ]);
    }
}

// Made with Bob
