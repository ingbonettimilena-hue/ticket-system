<?php
/**
 * API para gestionar configuraciones del sistema
 * Endpoints: GET, POST, PUT, DELETE
 */

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once __DIR__ . '/../config/settings.php';
    require_once __DIR__ . '/../classes/Database.php';
    require_once __DIR__ . '/../classes/SystemSettings.php';
    
    // Requerir autenticación y rol de administrador
    requireAuth();
    if (getCurrentUserRole() !== ROLE_ADMIN) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
        exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de inicialización: ' . $e->getMessage()
    ]);
    exit;
}

$settings = new SystemSettings();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($settings);
            break;
            
        case 'POST':
        case 'PUT':
            handleSave($settings);
            break;
            
        case 'DELETE':
            handleDelete($settings);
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
 * GET - Obtener configuraciones
 */
function handleGet($settings) {
    if (isset($_GET['key'])) {
        // Obtener una configuración específica
        $key = $_GET['key'];
        $value = $settings->get($key);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'key' => $key,
                'value' => $value
            ]
        ]);
    } elseif (isset($_GET['category'])) {
        // Obtener configuraciones por categoría
        $category = $_GET['category'];
        $data = $settings->getByCategory($category);
        
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    } else {
        // Obtener todas las configuraciones
        $data = $settings->getAll();
        
        echo json_encode([
            'success' => true,
            'data' => $data
        ]);
    }
}

/**
 * POST/PUT - Guardar configuraciones
 */
function handleSave($settings) {
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data) {
        $error = json_last_error_msg();
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Datos inválidos o JSON mal formado: ' . $error
        ]);
        return;
    }
    
    // Si es una sola configuración
    if (isset($data['key']) && isset($data['value'])) {
        $key = $data['key'];
        $value = $data['value'];
        $type = $data['type'] ?? 'string';
        $category = $data['category'] ?? 'general';
        $description = $data['description'] ?? null;
        
        $success = $settings->set($key, $value, $type, $category, $description);
        
        if ($success) {
            logActivity("Configuración '{$key}' actualizada", 'info');
            echo json_encode([
                'success' => true,
                'message' => 'Configuración guardada exitosamente'
            ]);
        } else {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Error al guardar la configuración'
            ]);
        }
    }
    // Si son múltiples configuraciones en formato { settings: {...} }
    elseif (isset($data['settings']) && is_array($data['settings'])) {
        $settingsData = $data['settings'];
        $success = true;
        $count = 0;
        $errors = [];
        
        foreach ($settingsData as $key => $config) {
            if (is_array($config) && isset($config['value'])) {
                $value = $config['value'];
                $type = $config['type'] ?? 'string';
                $category = $config['category'] ?? 'general';
                $description = $config['description'] ?? null;
                
                if ($settings->set($key, $value, $type, $category, $description)) {
                    $count++;
                } else {
                    $success = false;
                    $errors[] = $key;
                }
            } else {
                $errors[] = $key . " (formato inválido)";
            }
        }
        
        if ($success && $count > 0) {
            SystemSettings::clearCache();
            logActivity("Configuraciones del sistema actualizadas ({$count} configuraciones)", 'info');
            
            echo json_encode([
                'success' => true,
                'message' => "Configuraciones guardadas exitosamente ({$count} configuraciones)"
            ]);
        } else {
            http_response_code(500);
            $errorMsg = 'Error al guardar las configuraciones';
            if (!empty($errors)) {
                $errorMsg .= ': ' . implode(', ', $errors);
            }
            echo json_encode([
                'success' => false,
                'message' => $errorMsg
            ]);
        }
    }
    // Formato alternativo: objeto directo con configuraciones
    else {
        $settingsData = [];
        foreach ($data as $key => $value) {
            if ($key !== 'settings') {
                if (is_array($value) && isset($value['value'])) {
                    $settingsData[$key] = $value;
                } else {
                    $settingsData[$key] = ['value' => $value];
                }
            }
        }
        
        if (empty($settingsData)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'No se encontraron configuraciones para guardar'
            ]);
            return;
        }
        
        $success = true;
        $count = 0;
        $errors = [];
        
        foreach ($settingsData as $key => $config) {
            $value = $config['value'];
            $type = $config['type'] ?? 'string';
            $category = $config['category'] ?? 'general';
            $description = $config['description'] ?? null;
            
            if ($settings->set($key, $value, $type, $category, $description)) {
                $count++;
            } else {
                $success = false;
                $errors[] = $key;
            }
        }
        
        if ($success && $count > 0) {
            SystemSettings::clearCache();
            logActivity("Configuraciones del sistema actualizadas ({$count} configuraciones)", 'info');
            
            echo json_encode([
                'success' => true,
                'message' => "Configuraciones guardadas exitosamente ({$count} configuraciones)"
            ]);
        } else {
            http_response_code(500);
            $errorMsg = 'Error al guardar las configuraciones';
            if (!empty($errors)) {
                $errorMsg .= ': ' . implode(', ', $errors);
            }
            echo json_encode([
                'success' => false,
                'message' => $errorMsg
            ]);
        }
    }
}

/**
 * DELETE - Eliminar configuración
 */
function handleDelete($settings) {
    if (!isset($_GET['key'])) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Clave requerida'
        ]);
        return;
    }
    
    $key = $_GET['key'];
    $success = $settings->delete($key);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'Configuración eliminada exitosamente'
        ]);
    } else {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Error al eliminar la configuración'
        ]);
    }
}

// Made with Bob
