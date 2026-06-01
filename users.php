<?php
/**
 * Gestión de Usuarios
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Database.php';

// Requerir autenticación y rol admin/supervisor
requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);

$user = new User();
$db = Database::getInstance();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener filtros
$filters = [];
if (isset($_GET['role']) && !empty($_GET['role'])) {
    $filters['role'] = $_GET['role'];
}
if (isset($_GET['active'])) {
    $filters['active'] = (int)$_GET['active'];
}
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}

// Paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;

// Obtener usuarios
$users = $user->getAllUsers($filters, $page, $perPage);
$totalUsers = $user->countUsers($filters);
$totalPages = ceil($totalUsers / $perPage);

// Estadísticas
$stats = [
    'total' => $db->count('users'),
    'activos' => $db->count('users', 'active = 1'),
    'admin' => $db->count('users', 'role = ?', ['admin']),
    'tecnicos' => $db->count('users', 'role = ?', ['tecnico']),
    'clientes' => $db->count('users', 'role = ?', ['cliente'])
];

// Procesar acciones
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === ROLE_ADMIN) {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'create':
                $data = [
                    'username' => sanitizeInput($_POST['username'] ?? ''),
                    'email' => sanitizeInput($_POST['email'] ?? ''),
                    'password' => $_POST['password'] ?? '',
                    'full_name' => sanitizeInput($_POST['full_name'] ?? ''),
                    'role' => $_POST['role'] ?? 'cliente',
                    'active' => isset($_POST['active'])
                ];
                
                if (empty($data['username']) || empty($data['email']) || empty($data['password']) || empty($data['full_name'])) {
                    $errors[] = 'Todos los campos son requeridos';
                } elseif (!isValidEmail($data['email'])) {
                    $errors[] = 'Email no válido';
                } elseif (strlen($data['password']) < 6) {
                    $errors[] = 'La contraseña debe tener al menos 6 caracteres';
                } else {
                    $newUserId = $user->createUser($data);
                    if ($newUserId) {
                        $success = 'Usuario creado exitosamente';
                        logActivity("Usuario #{$newUserId} ({$data['username']}) creado", 'info');
                    } else {
                        $errors[] = 'Error al crear usuario';
                    }
                }
                break;
                
            case 'toggle_active':
                $targetUserId = $_POST['user_id'] ?? null;
                $currentStatus = $_POST['current_status'] ?? 0;
                
                if ($targetUserId == $userId) {
                    $errors[] = 'No puede desactivar su propio usuario';
                } elseif ($targetUserId) {
                    $newStatus = $currentStatus ? 0 : 1;
                    if ($user->updateUser($targetUserId, ['active' => $newStatus])) {
                        $success = $newStatus ? 'Usuario activado' : 'Usuario desactivado';
                        logActivity("Usuario #{$targetUserId} " . ($newStatus ? 'activado' : 'desactivado'), 'info');
                    } else {
                        $errors[] = 'Error al cambiar estado';
                    }
                }
                break;
                
            case 'reset_password':
                $targetUserId = $_POST['user_id'] ?? null;
                $newPassword = generateRandomPassword();
                
                if ($targetUserId && $user->resetPassword($targetUserId, $newPassword)) {
                    $success = "Contraseña reseteada. Nueva contraseña: <strong>{$newPassword}</strong>";
                    logActivity("Contraseña reseteada para usuario #{$targetUserId}", 'info');
                } else {
                    $errors[] = 'Error al resetear contraseña';
                }
                break;
        }
        
        // Recargar usuarios después de la acción
        $users = $user->getAllUsers($filters, $page, $perPage);
        $totalUsers = $user->countUsers($filters);
        
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header y Navegación -->
    <header class="header">
        <nav class="navbar">
            <a href="dashboard.php" class="navbar-brand">
                🎫 Sistema de Tickets
            </a>
            
            <ul class="navbar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="tickets.php">Tickets</a></li>
                <li><a href="new-ticket.php">Nuevo Ticket</a></li>
                <li><a href="reports.php">Reportes</a></li>
                <li><a href="users.php" class="active">Usuarios</a></li>
                
                <li class="user-menu">
                    <a href="#" style="display: flex; align-items: center; gap: 0.5rem;">
                        👤 <?php echo htmlspecialchars($currentUser['full_name']); ?>
                        <span style="font-size: 0.7rem;">▼</span>
                    </a>
                    <div class="user-dropdown">
                        <a href="profile.php">Mi Perfil</a>
                        <?php if ($role === ROLE_ADMIN): ?>
                        <a href="settings.html">Configuración</a>
                        <?php endif; ?>
                        <hr style="margin: 0.5rem 0; border: none; border-top: 1px solid #dee2e6;">
                        <a href="auth/logout.php">Cerrar Sesión</a>
                    </div>
                </li>
            </ul>
        </nav>
    </header>

    <!-- Contenido Principal -->
    <main style="padding: 2rem 0;">
        <div class="container">
            <!-- Título y Acciones -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Usuarios</h1>
                    <p style="color: #6c757d;">Gestión de usuarios del sistema</p>
                </div>
                <?php if ($role === ROLE_ADMIN): ?>
                <button class="btn btn-primary" onclick="document.getElementById('createUserModal').style.display='block'">
                    ➕ Nuevo Usuario
                </button>
                <?php endif; ?>
            </div>

            <!-- Mensajes -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Errores:</strong>
                <ul style="margin: 0.5rem 0 0 0; padding-left: 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="row mb-4">
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #007bff;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Total Usuarios</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $stats['total']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">👥</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #28a745;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Activos</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $stats['activos']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">✅</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #ffc107;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Técnicos</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $stats['tecnicos']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">🔧</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #6c757d;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Clientes</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $stats['clientes']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">👤</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="users.php" class="row">
                        <div class="col-4">
                            <div class="form-group" style="margin-bottom: 0;">
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    placeholder="🔍 Buscar usuarios..."
                                    name="search"
                                    value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                                >
                            </div>
                        </div>
                        
                        <div class="col-3">
                            <select class="form-control" name="role">
                                <option value="">Todos los roles</option>
                                <option value="admin" <?php echo (isset($_GET['role']) && $_GET['role'] === 'admin') ? 'selected' : ''; ?>>Administrador</option>
                                <option value="supervisor" <?php echo (isset($_GET['role']) && $_GET['role'] === 'supervisor') ? 'selected' : ''; ?>>Supervisor</option>
                                <option value="tecnico" <?php echo (isset($_GET['role']) && $_GET['role'] === 'tecnico') ? 'selected' : ''; ?>>Técnico</option>
                                <option value="cliente" <?php echo (isset($_GET['role']) && $_GET['role'] === 'cliente') ? 'selected' : ''; ?>>Cliente</option>
                            </select>
                        </div>
                        
                        <div class="col-2">
                            <select class="form-control" name="active">
                                <option value="">Todos</option>
                                <option value="1" <?php echo (isset($_GET['active']) && $_GET['active'] === '1') ? 'selected' : ''; ?>>Activos</option>
                                <option value="0" <?php echo (isset($_GET['active']) && $_GET['active'] === '0') ? 'selected' : ''; ?>>Inactivos</option>
                            </select>
                        </div>
                        
                        <div class="col-3">
                            <div class="d-flex gap-1">
                                <button type="submit" class="btn btn-primary" style="flex: 1;">
                                    Filtrar
                                </button>
                                <a href="users.php" class="btn btn-secondary" style="flex: 1;">
                                    Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabla de Usuarios -->
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Nombre Completo</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Último Login</th>
                                    <th>Registrado</th>
                                    <?php if ($role === ROLE_ADMIN): ?>
                                    <th>Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="8" style="text-align: center; padding: 2rem;">
                                        No se encontraron usuarios
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($users as $u): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                                        <td><span class="badge badge-info"><?php echo getRoleLabel($u['role']); ?></span></td>
                                        <td>
                                            <?php if ($u['active']): ?>
                                            <span class="badge badge-success">Activo</span>
                                            <?php else: ?>
                                            <span class="badge badge-secondary">Inactivo</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $u['last_login'] ? formatDate($u['last_login']) : 'Nunca'; ?></td>
                                        <td><?php echo formatDate($u['created_at']); ?></td>
                                        <?php if ($role === ROLE_ADMIN): ?>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <!-- Toggle Active -->
                                                <?php if ($u['id'] != $userId): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="current_status" value="<?php echo $u['active']; ?>">
                                                    <button type="submit" class="btn btn-sm <?php echo $u['active'] ? 'btn-warning' : 'btn-success'; ?>" title="<?php echo $u['active'] ? 'Desactivar' : 'Activar'; ?>">
                                                        <?php echo $u['active'] ? '🔒' : '🔓'; ?>
                                                    </button>
                                                </form>
                                                
                                                <!-- Reset Password -->
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('¿Está seguro de resetear la contraseña?');">
                                                    <input type="hidden" name="action" value="reset_password">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-info" title="Resetear Contraseña">
                                                        🔑
                                                    </button>
                                                </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                
                <!-- Paginación -->
                <?php if ($totalPages > 1): ?>
                <div class="card-footer">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            Mostrando <strong><?php echo (($page - 1) * $perPage) + 1; ?>-<?php echo min($page * $perPage, $totalUsers); ?></strong> de <strong><?php echo $totalUsers; ?></strong> usuarios
                        </div>
                        <ul class="pagination" style="margin: 0;">
                            <?php if ($page > 1): ?>
                            <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">‹ Anterior</a></li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                            <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="<?php echo $i === $page ? 'active' : ''; ?>"><?php echo $i; ?></a></li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                            <li><a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">Siguiente ›</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Modal Crear Usuario -->
    <?php if ($role === ROLE_ADMIN): ?>
    <div id="createUserModal" style="display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5);">
        <div style="background-color: white; margin: 5% auto; padding: 0; width: 90%; max-width: 600px; border-radius: 8px;">
            <div style="padding: 1.5rem; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0;">Crear Nuevo Usuario</h3>
                <button onclick="document.getElementById('createUserModal').style.display='none'" style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">×</button>
            </div>
            <form method="POST" style="padding: 1.5rem;">
                <input type="hidden" name="action" value="create">
                
                <div class="form-group">
                    <label class="form-label">Usuario *</label>
                    <input type="text" class="form-control" name="username" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nombre Completo *</label>
                    <input type="text" class="form-control" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" class="form-control" name="email" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Contraseña * (mínimo 6 caracteres)</label>
                    <input type="password" class="form-control" name="password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Rol *</label>
                    <select class="form-control" name="role" required>
                        <option value="cliente">Cliente</option>
                        <option value="tecnico">Técnico</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="checkbox-wrapper">
                        <input type="checkbox" name="active" checked>
                        <span>Usuario activo</span>
                    </label>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('createUserModal').style.display='none'">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Crear Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <!-- Footer -->
    <footer style="background-color: white; padding: 2rem 0; margin-top: 3rem; border-top: 1px solid #dee2e6;">
        <div class="container text-center">
            <p style="color: #6c757d; margin: 0;">© 2026 Sistema de Gestión de Tickets. Todos los derechos reservados.</p>
        </div>
    </footer>
</body>
</html>
<!-- Made with Bob -->

// Made with Bob
