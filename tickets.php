<?php
/**
 * Lista de Tickets
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';
require_once __DIR__ . '/classes/Database.php';

// Requerir autenticación
requireAuth();

$user = new User();
$ticket = new Ticket();
$db = Database::getInstance();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener filtros
$filters = [];
if (isset($_GET['status']) && !empty($_GET['status'])) {
    $filters['status'] = $_GET['status'];
}
if (isset($_GET['priority']) && !empty($_GET['priority'])) {
    $filters['priority'] = $_GET['priority'];
}
if (isset($_GET['category']) && !empty($_GET['category'])) {
    $filters['category_id'] = $_GET['category'];
}
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}

// Filtrar por rol
if ($role === ROLE_CLIENTE) {
    $filters['client_id'] = $userId;
} elseif ($role === ROLE_TECNICO) {
    $filters['assigned_to'] = $userId;
}

// Paginación
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 20;

// Obtener tickets
$tickets = $ticket->getAllTickets($filters, $page, $perPage);
$totalTickets = $ticket->countTickets($filters);
$totalPages = ceil($totalTickets / $perPage);

// Obtener categorías para el filtro
$categories = $db->select("SELECT id, name FROM categories WHERE active = 1 ORDER BY name");

// Estadísticas rápidas
$statsFilters = $role === ROLE_CLIENTE ? ['client_id' => $userId] : ($role === ROLE_TECNICO ? ['assigned_to' => $userId] : []);
$quickStats = [
    'abiertos' => $ticket->countTickets(array_merge($statsFilters, ['status' => 'abierto'])),
    'en_proceso' => $ticket->countTickets(array_merge($statsFilters, ['status' => 'en_proceso'])),
    'resueltos_hoy' => 0,
    'urgentes' => $ticket->countTickets(array_merge($statsFilters, ['priority' => 'urgente']))
];

// Calcular resueltos hoy
$query = "SELECT COUNT(*) as count FROM tickets WHERE DATE(resolved_at) = CURDATE()";
if ($role === ROLE_CLIENTE) {
    $query .= " AND client_id = ?";
    $result = $db->selectOne($query, [$userId]);
} elseif ($role === ROLE_TECNICO) {
    $query .= " AND assigned_to = ?";
    $result = $db->selectOne($query, [$userId]);
} else {
    $result = $db->selectOne($query);
}
$quickStats['resueltos_hoy'] = (int)$result['count'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Tickets - Sistema de Tickets</title>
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
                <li><a href="tickets.php" class="active">Tickets</a></li>
                <li><a href="new-ticket.php">Nuevo Ticket</a></li>
                <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                <li><a href="reports.php">Reportes</a></li>
                <li><a href="users.php">Usuarios</a></li>
                <?php endif; ?>
                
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
                    <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Tickets</h1>
                    <p style="color: #6c757d;">Gestión de todos los tickets del sistema</p>
                </div>
                <a href="new-ticket.php" class="btn btn-primary">
                    ➕ Nuevo Ticket
                </a>
            </div>

            <!-- Filtros y Búsqueda -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="tickets.php" class="row">
                        <div class="col-3">
                            <div class="form-group" style="margin-bottom: 0;">
                                <input 
                                    type="text" 
                                    class="form-control" 
                                    placeholder="🔍 Buscar tickets..."
                                    name="search"
                                    value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"
                                >
                            </div>
                        </div>
                        
                        <div class="col-2">
                            <select class="form-control" name="status">
                                <option value="">Todos los estados</option>
                                <option value="abierto" <?php echo (isset($_GET['status']) && $_GET['status'] === 'abierto') ? 'selected' : ''; ?>>Abierto</option>
                                <option value="en_proceso" <?php echo (isset($_GET['status']) && $_GET['status'] === 'en_proceso') ? 'selected' : ''; ?>>En Proceso</option>
                                <option value="pendiente_cliente" <?php echo (isset($_GET['status']) && $_GET['status'] === 'pendiente_cliente') ? 'selected' : ''; ?>>Pendiente Cliente</option>
                                <option value="resuelto" <?php echo (isset($_GET['status']) && $_GET['status'] === 'resuelto') ? 'selected' : ''; ?>>Resuelto</option>
                                <option value="cerrado" <?php echo (isset($_GET['status']) && $_GET['status'] === 'cerrado') ? 'selected' : ''; ?>>Cerrado</option>
                            </select>
                        </div>
                        
                        <div class="col-2">
                            <select class="form-control" name="priority">
                                <option value="">Todas las prioridades</option>
                                <option value="baja" <?php echo (isset($_GET['priority']) && $_GET['priority'] === 'baja') ? 'selected' : ''; ?>>Baja</option>
                                <option value="media" <?php echo (isset($_GET['priority']) && $_GET['priority'] === 'media') ? 'selected' : ''; ?>>Media</option>
                                <option value="alta" <?php echo (isset($_GET['priority']) && $_GET['priority'] === 'alta') ? 'selected' : ''; ?>>Alta</option>
                                <option value="urgente" <?php echo (isset($_GET['priority']) && $_GET['priority'] === 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                            </select>
                        </div>
                        
                        <div class="col-2">
                            <select class="form-control" name="category">
                                <option value="">Todas las categorías</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-3">
                            <div class="d-flex gap-1">
                                <button type="submit" class="btn btn-primary" style="flex: 1;">
                                    Filtrar
                                </button>
                                <a href="tickets.php" class="btn btn-secondary" style="flex: 1;">
                                    Limpiar
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Resumen Rápido -->
            <div class="row mb-4">
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #007bff;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Abiertos</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $quickStats['abiertos']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">📋</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #ffc107;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">En Proceso</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $quickStats['en_proceso']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">⏳</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #28a745;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Resueltos Hoy</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $quickStats['resueltos_hoy']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">✅</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-3">
                    <div class="card" style="border-left: 4px solid #dc3545;">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <p style="margin: 0; color: #6c757d; font-size: 0.875rem;">Urgentes</p>
                                    <h3 style="margin: 0; font-size: 1.75rem;"><?php echo $quickStats['urgentes']; ?></h3>
                                </div>
                                <span style="font-size: 2rem;">🔥</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla de Tickets -->
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Ticket</th>
                                    <th>Asunto</th>
                                    <th>Cliente</th>
                                    <th>Categoría</th>
                                    <th>Prioridad</th>
                                    <th>Estado</th>
                                    <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])): ?>
                                    <th>Asignado a</th>
                                    <?php endif; ?>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($tickets)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; padding: 2rem;">
                                        No se encontraron tickets
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($tickets as $t): ?>
                                    <tr>
                                        <td><strong><a href="ticket-detail.php?id=<?php echo $t['id']; ?>" style="color: #007bff; text-decoration: none;">#<?php echo htmlspecialchars($t['ticket_number']); ?></a></strong></td>
                                        <td><?php echo htmlspecialchars(substr($t['subject'], 0, 50)) . (strlen($t['subject']) > 50 ? '...' : ''); ?></td>
                                        <td><?php echo htmlspecialchars($t['client_name']); ?></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($t['category_name'] ?? 'Sin categoría'); ?></span></td>
                                        <td><span class="badge priority-<?php echo $t['priority']; ?>"><?php echo getPriorityLabel($t['priority']); ?></span></td>
                                        <td><span class="badge status-<?php echo $t['status']; ?>"><?php echo getStatusLabel($t['status']); ?></span></td>
                                        <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])): ?>
                                        <td><?php echo htmlspecialchars($t['assigned_name'] ?? 'Sin asignar'); ?></td>
                                        <?php endif; ?>
                                        <td><?php echo formatDate($t['created_at']); ?></td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="ticket-detail.php?id=<?php echo $t['id']; ?>" class="btn btn-sm btn-primary" title="Ver">👁️</a>
                                            </div>
                                        </td>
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
                            Mostrando <strong><?php echo (($page - 1) * $perPage) + 1; ?>-<?php echo min($page * $perPage, $totalTickets); ?></strong> de <strong><?php echo $totalTickets; ?></strong> tickets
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
