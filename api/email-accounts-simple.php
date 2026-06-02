<?php
/**
 * API simple para gestionar cuentas de email
 * Sin requerir autenticación para facilitar configuración inicial
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/EmailAccount.php';

$method = $_SERVER['REQUEST_METHOD'];
$emailAccount = new EmailAccount();

try {
    switch ($method) {
        case 'GET':
            // Obtener todas las cuentas o una específica
            if (isset($_GET['id'])) {
                $account = $emailAccount->getById($_GET['id'], true);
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
            } else {
                // Obtener todas las cuentas activas
                $accounts = $emailAccount->getAll(true);
                echo json_encode([
                    'success' => true,
                    'data' => $accounts
                ]);
            }
            break;
            
        case 'POST':
            // Crear nueva cuenta
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Datos inválidos'
                ]);
                break;
            }
            
            $result = $emailAccount->create($data);
            
            if ($result['success']) {
                http_response_code(201);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'PUT':
            // Actualizar cuenta existente
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!$data || !isset($data['id'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'ID requerido'
                ]);
                break;
            }
            
            $result = $emailAccount->update($data['id'], $data);
            
            if ($result['success']) {
                http_response_code(200);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        case 'DELETE':
            // Eliminar cuenta
            if (!isset($_GET['id'])) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'ID requerido'
                ]);
                break;
            }
            
            $result = $emailAccount->delete($_GET['id']);
            
            if ($result['success']) {
                http_response_code(200);
            } else {
                http_response_code(400);
            }
            
            echo json_encode($result);
            break;
            
        default:
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Método no permitido'
            ]);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}
?>

// Made with Bob
