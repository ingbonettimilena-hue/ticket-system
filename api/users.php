<?php
/**
 * API de Usuarios
 * 
 * Endpoints para gestión de usuarios
 */

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../classes/User.php';

// Requerir autenticación
requireAuth();

// Configurar headers
header('Content-Type: application/json');

// Obtener método HTTP
$method = $_SERVER['REQUEST_METHOD'];

// Instanciar clase
$user = new User();

try {
    switch ($method) {
        case 'GET':
            handleGet($user);
            break;
            
        case 'POST':
            handlePost($user);
            break;
            
        case 'PUT':
            handlePut($user);
            break;
            
        case 'DELETE':
            handleDelete($user);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }
    
} catch (Exception $e) {
    logActivity("Error en API usuarios: " . $e->getMessage(), 'error');
    jsonResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}

/**
 * Manejar peticiones GET
 */
function handleGet($user) {
    $action = $_GET['action'] ?? 'list';
    
    switch ($action) {
        case 'list':
            // Listar usuarios (solo admin/supervisor)
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $filters = [
                'role' => $_GET['role'] ?? null,
                'active' => isset($_GET['active']) ? (int)$_GET['active'] : null,
                'search' => $_GET['search'] ?? null
            ];
            
            // Remover filtros vacíos
            $filters = array_filter($filters, function($value) {
                return $value !== null && $value !== '';
            });
            
            $page = (int)($_GET['page'] ?? 1);
            $perPage = (int)($_GET['per_page'] ?? 20);
            
            $users = $user->getAllUsers($filters, $page, $perPage);
            $total = $user->countUsers($filters);
            
            jsonResponse([
                'success' => true,
                'data' => $users,
                'pagination' => [
                    'page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'total_pages' => ceil($total / $perPage)
                ]
            ]);
            break;
            
        case 'get':
            // Obtener usuario específico
            $id = $_GET['id'] ?? null;
            
            if (!$id) {
                jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
            }
            
            // Verificar permisos
            $currentUserId = getCurrentUserId();
            $currentRole = getCurrentUserRole();
            
            if ($id != $currentUserId && !in_array($currentRole, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
                jsonResponse(['success' => false, 'message' => 'No tiene permisos'], 403);
            }
            
            $userData = $user->getUserById($id);
            
            if (!$userData) {
                jsonResponse(['success' => false, 'message' => 'Usuario no encontrado'], 404);
            }
            
            jsonResponse([
                'success' => true,
                'data' => $userData
            ]);
            break;
            
        case 'current':
            // Obtener usuario actual
            $userData = $user->getCurrentUser();
            
            if (!$userData) {
                jsonResponse(['success' => false, 'message' => 'Usuario no encontrado'], 404);
            }
            
            jsonResponse([
                'success' => true,
                'data' => $userData
            ]);
            break;
            
        case 'technicians':
            // Obtener técnicos activos
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $technicians = $user->getActiveTechnicians();
            
            jsonResponse([
                'success' => true,
                'data' => $technicians
            ]);
            break;
            
        case 'supervisors':
            // Obtener supervisores activos
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $supervisors = $user->getActiveSupervisors();
            
            jsonResponse([
                'success' => true,
                'data' => $supervisors
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones POST
 */
function handlePost($user) {
    $action = $_POST['action'] ?? 'create';
    
    switch ($action) {
        case 'create':
            // Crear nuevo usuario (solo admin)
            requireRole(ROLE_ADMIN);
            
            $data = [
                'username' => sanitizeInput($_POST['username'] ?? ''),
                'email' => sanitizeInput($_POST['email'] ?? ''),
                'password' => $_POST['password'] ?? '',
                'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
                'role' => $_POST['role'] ?? 'cliente',
                'active' => isset($_POST['active']) ? (bool)$_POST['active'] : true
            ];
            
            // Validar datos
            if (empty($data['username']) || empty($data['email']) || 
                empty($data['password']) || empty($data['full_name'])) {
                jsonResponse(['success' => false, 'message' => 'Datos incompletos'], 400);
            }
            
            // Validar email
            if (!isValidEmail($data['email'])) {
                jsonResponse(['success' => false, 'message' => 'Email no válido'], 400);
            }
            
            // Validar longitud de contraseña
            if (strlen($data['password']) < 6) {
                jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'], 400);
            }
            
            try {
                $userId = $user->createUser($data);
                
                if ($userId) {
                    logActivity("Usuario #{$userId} ({$data['username']}) creado", 'info');
                    
                    jsonResponse([
                        'success' => true,
                        'message' => 'Usuario creado exitosamente',
                        'user_id' => $userId
                    ], 201);
                } else {
                    jsonResponse(['success' => false, 'message' => 'Error al crear usuario'], 500);
                }
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
            }
            break;
            
        case 'change_password':
            // Cambiar contraseña
            $userId = $_POST['user_id'] ?? getCurrentUserId();
            $oldPassword = $_POST['old_password'] ?? '';
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            
            // Verificar permisos
            $currentUserId = getCurrentUserId();
            $currentRole = getCurrentUserRole();
            
            if ($userId != $currentUserId && $currentRole !== ROLE_ADMIN) {
                jsonResponse(['success' => false, 'message' => 'No tiene permisos'], 403);
            }
            
            // Validar datos
            if (empty($oldPassword) || empty($newPassword) || empty($confirmPassword)) {
                jsonResponse(['success' => false, 'message' => 'Complete todos los campos'], 400);
            }
            
            if ($newPassword !== $confirmPassword) {
                jsonResponse(['success' => false, 'message' => 'Las contraseñas no coinciden'], 400);
            }
            
            if (strlen($newPassword) < 6) {
                jsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres'], 400);
            }
            
            try {
                if ($user->changePassword($userId, $oldPassword, $newPassword)) {
                    logActivity("Contraseña cambiada para usuario #{$userId}", 'info');
                    
                    jsonResponse([
                        'success' => true,
                        'message' => 'Contraseña cambiada exitosamente'
                    ]);
                } else {
                    jsonResponse(['success' => false, 'message' => 'Error al cambiar contraseña'], 500);
                }
            } catch (Exception $e) {
                jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
            }
            break;
            
        case 'reset_password':
            // Resetear contraseña (solo admin)
            requireRole(ROLE_ADMIN);
            
            $userId = $_POST['user_id'] ?? null;
            $newPassword = $_POST['new_password'] ?? generateRandomPassword();
            
            if (!$userId) {
                jsonResponse(['success' => false, 'message' => 'ID de usuario requerido'], 400);
            }
            
            if ($user->resetPassword($userId, $newPassword)) {
                logActivity("Contraseña reseteada para usuario #{$userId}", 'info');
                
                jsonResponse([
                    'success' => true,
                    'message' => 'Contraseña reseteada exitosamente',
                    'new_password' => $newPassword
                ]);
            } else {
                jsonResponse(['success' => false, 'message' => 'Error al resetear contraseña'], 500);
            }
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
}

/**
 * Manejar peticiones PUT
 */
function handlePut($user) {
    // Obtener datos del body como JSON
    $input = file_get_contents("php://input");
    $_PUT = json_decode($input, true);
    
    if (!$_PUT) {
        // Intentar con parse_str como fallback
        parse_str($input, $_PUT);
    }
    
    $userId = $_PUT['id'] ?? null;
    
    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    // Verificar permisos
    $currentUserId = getCurrentUserId();
    $currentRole = getCurrentUserRole();
    
    if ($userId != $currentUserId && !in_array($currentRole, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
        jsonResponse(['success' => false, 'message' => 'No tiene permisos'], 403);
    }
    
    // Preparar datos para actualizar
    $data = [];
    
    $allowedFields = ['username', 'email', 'full_name', 'role', 'active'];
    
    foreach ($allowedFields as $field) {
        if (isset($_PUT[$field])) {
            // Solo admin puede cambiar rol y estado
            if (in_array($field, ['role', 'active']) && $currentRole !== ROLE_ADMIN) {
                continue;
            }
            
            $data[$field] = in_array($field, ['username', 'email', 'full_name']) 
                ? sanitizeInput($_PUT[$field]) 
                : $_PUT[$field];
        }
    }
    
    if (empty($data)) {
        jsonResponse(['success' => false, 'message' => 'No hay datos para actualizar'], 400);
    }
    
    // Validar email si se está actualizando
    if (isset($data['email']) && !isValidEmail($data['email'])) {
        jsonResponse(['success' => false, 'message' => 'Email no válido'], 400);
    }
    
    try {
        if ($user->updateUser($userId, $data)) {
            logActivity("Usuario #{$userId} actualizado", 'info');
            
            // Si el usuario actualizó su propio perfil, actualizar sesión
            if ($userId == $currentUserId) {
                if (isset($data['username'])) $_SESSION['username'] = $data['username'];
                if (isset($data['email'])) $_SESSION['user_email'] = $data['email'];
                if (isset($data['full_name'])) $_SESSION['user_name'] = $data['full_name'];
            }
            
            jsonResponse([
                'success' => true,
                'message' => 'Usuario actualizado exitosamente'
            ]);
        } else {
            jsonResponse(['success' => false, 'message' => 'Error al actualizar usuario'], 500);
        }
    } catch (Exception $e) {
        jsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
    }
}

/**
 * Manejar peticiones DELETE
 */
function handleDelete($user) {
    // Solo admin puede eliminar
    requireRole(ROLE_ADMIN);
    
    parse_str(file_get_contents("php://input"), $_DELETE);
    
    $userId = $_DELETE['id'] ?? null;
    
    if (!$userId) {
        jsonResponse(['success' => false, 'message' => 'ID requerido'], 400);
    }
    
    // No permitir eliminar el propio usuario
    if ($userId == getCurrentUserId()) {
        jsonResponse(['success' => false, 'message' => 'No puede eliminar su propio usuario'], 400);
    }
    
    if ($user->deleteUser($userId)) {
        logActivity("Usuario #{$userId} desactivado", 'info');
        
        jsonResponse([
            'success' => true,
            'message' => 'Usuario desactivado exitosamente'
        ]);
    } else {
        jsonResponse(['success' => false, 'message' => 'Error al desactivar usuario'], 500);
    }
}

// Made with Bob