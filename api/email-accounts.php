<?php
/**
 * API para gestionar cuentas de email
 * Endpoints: GET, POST, PUT, DELETE
 */

// Configurar headers primero
header('Content-Type: application/json');

// Capturar errores
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once __DIR__ . '/../classes/Database.php';
    require_once __DIR__ . '/../classes/EmailAccount.php';

    // NOTA: Autenticación deshabilitada temporalmente para facilitar configuración
    // TODO: Habilitar autenticación en producción
    /*
    require_once __DIR__ . '/../config/settings.php';
    requireAuth();
    if (getCurrentUserRole() !== ROLE_ADMIN) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }
    */
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de inicialización: ' . $e->getMessage()
    ]);
    exit;
}

$emailAccount = new EmailAccount();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($emailAccount);
            break;
            
        case 'POST':
            handlePost($emailAccount);
            break;
            
        case 'PUT':
            handlePut($emailAccount);
            break;
            
        case 'DELETE':
            handleDelete($emailAccount);
            break;
            
        default:
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            break;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}

/**
 * GET - Obtener cuentas de email
 */
function handleGet($emailAccount) {
    if (isset($_GET['id'])) {
        // Obtener una cuenta específica
        $id = intval($_GET['id']);
        $account = $emailAccount->getById($id);
        
        if ($account) {
            echo json_encode([
                'success' => true,
                'data' => $account
            ]);
        } else {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => 'Cuenta no encontrada'
            ]);
        }
    } elseif (isset($_GET['action'])) {
        // Acciones especiales
        $action = $_GET['action'];
        $id = intval($_GET['id'] ?? 0);
        
        switch ($action) {
            case 'test_imap':
                $result = $emailAccount->testIMAPConnection($id);
                echo json_encode($result);
                break;
                
            case 'test_smtp':
                $result = $emailAccount->testSMTPConnection($id);
                echo json_encode($result);
                break;
                
            case 'check_now':
                // Forzar verificación inmediata
                require_once __DIR__ . '/../classes/IMAPReader.php';
                $imapReader = new IMAPReader();
                $account = $emailAccount->getById($id, true);
                
                if ($account) {
                    $result = $imapReader->processAccount($account);
                    echo json_encode($result);
                } else {
                    http_response_code(404);
                    echo json_encode([
                        'success' => false,
                        'message' => 'Cuenta no encontrada'
                    ]);
                }
                break;
                
            default:
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Acción no válida'
                ]);
        }
    } else {
        // Obtener todas las cuentas
        $activeOnly = isset($_GET['active_only']) && $_GET['active_only'] === 'true';
        $accounts = $emailAccount->getAll($activeOnly);
        
        echo json_encode([
            'success' => true,
            'data' => $accounts,
            'count' => count($accounts)
        ]);
    }
}

/**
 * POST - Crear nueva cuenta de email
 */
function handlePost($emailAccount) {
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
    $requiredFields = [
        'name', 'email',
        'imap_host', 'imap_username', 'imap_password',
        'smtp_host', 'smtp_username', 'smtp_password'
    ];
    
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => "Campo requerido faltante: $field"
            ]);
            return;
        }
    }
    
    // Validar email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email inválido'
        ]);
        return;
    }
    
    $id = $emailAccount->create($data);
    
    if ($id) {
        http_response_code(201);
        echo json_encode([
            'success' => true,
            'message' => 'Cuenta creada exitosamente',
            'id' => $id
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al crear la cuenta'
        ]);
    }
}

/**
 * PUT - Actualizar cuenta de email
 */
function handlePut($emailAccount) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!$data || !isset($data['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID requerido'
        ]);
        return;
    }
    
    $id = intval($data['id']);
    unset($data['id']);
    
    // Validar email si se proporciona
    if (isset($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Email inválido'
        ]);
        return;
    }
    
    $success = $emailAccount->update($id, $data);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Cuenta actualizada exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar la cuenta'
        ]);
    }
}

/**
 * DELETE - Eliminar cuenta de email
 */
function handleDelete($emailAccount) {
    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'ID requerido'
        ]);
        return;
    }
    
    $id = intval($_GET['id']);
    $success = $emailAccount->delete($id);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Cuenta eliminada exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar la cuenta'
        ]);
    }
}

// Made with Bob
