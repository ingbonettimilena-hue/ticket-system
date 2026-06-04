<?php
/**
 * Dashboard Principal
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';

// Requerir autenticación
requireAuth();

$user = new User();
$ticket = new Ticket();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener estadísticas según rol
$filters = [];
if ($role === ROLE_CLIENTE) {
    $filters['client_id'] = $userId;
} elseif ($role === ROLE_TECNICO) {
    $filters['assigned_to'] = $userId;
}

$totalTickets = $ticket->countTickets($filters);
$ticketsAbiertos = $ticket->countTickets(array_merge($filters, ['status' => 'abierto']));
$ticketsEnProceso = $ticket->countTickets(array_merge($filters, ['status' => 'en_proceso']));
$ticketsResueltos = $ticket->countTickets(array_merge($filters, ['status' => 'resuelto']));
$ticketsUrgentes = $ticket->countTickets(array_merge($filters, ['priority' => 'urgente']));

// Obtener tickets recientes
$recentTickets = $ticket->getAllTickets($filters, 1, 5);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema de Tickets</title>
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
                <li><a href="dashboard.php" class="active">Dashboard</a></li>
                <li><a href="tickets.php">Tickets</a></li>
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
            <!-- Título de la página -->
            <div style="margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">Dashboard</h1>
                <p style="color: #6c757d;">Bienvenido, <?php echo htmlspecialchars($currentUser['full_name']); ?> (<?php echo getRoleLabel($role); ?>)</p>
            </div>

            <!-- Estadísticas Principales -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #e3f2fd;">
                        <span style="color: #007bff; font-size: 2rem;">📋</span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $totalTickets; ?></h3>
                        <p>Total Tickets</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #fff3cd;">
                        <span style="color: #ffc107; font-size: 2rem;">⏳</span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $ticketsAbiertos; ?></h3>
                        <p>Tickets Abiertos</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #d4edda;">
                        <span style="color: #28a745; font-size: 2rem;">✅</span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $ticketsResueltos; ?></h3>
                        <p>Tickets Resueltos</p>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-icon" style="background-color: #f8d7da;">
                        <span style="color: #dc3545; font-size: 2rem;">🔥</span>
                    </div>
                    <div class="stat-content">
                        <h3><?php echo $ticketsUrgentes; ?></h3>
                        <p>Urgentes</p>
                    </div>
                </div>
            </div>

            <!-- Gráficos y Tablas -->
            <div class="row">
                <!-- Tickets Recientes -->
                <div class="col-8">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <span>Tickets Recientes</span>
                                <a href="tickets.php" class="btn btn-sm btn-primary">Ver Todos</a>
                            </div>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="table-responsive">
                                <table class="table">
                                    <thead>
                                        <tr>
                                            <th>Ticket</th>
                                            <th>Asunto</th>
                                            <th>Cliente</th>
                                            <th>Prioridad</th>
                                            <th>Estado</th>
                                            <th>Fecha</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($recentTickets)): ?>
                                        <tr>
                                            <td colspan="6" style="text-align: center; padding: 2rem;">
                                                No hay tickets para mostrar
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($recentTickets as $t): ?>
                                            <tr>
                                                <td><strong><a href="ticket-detail.php?id=<?php echo $t['id']; ?>" style="color: #007bff; text-decoration: none;">#<?php echo htmlspecialchars($t['ticket_number']); ?></a></strong></td>
                                                <td><?php echo htmlspecialchars($t['subject']); ?></td>
                                                <td><?php echo htmlspecialchars($t['client_name']); ?></td>
                                                <td><span class="badge priority-<?php echo $t['priority']; ?>"><?php echo getPriorityLabel($t['priority']); ?></span></td>
                                                <td><span class="badge status-<?php echo $t['status']; ?>"><?php echo getStatusLabel($t['status']); ?></span></td>
                                                <td><?php echo formatDate($t['created_at']); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Panel Lateral -->
                <div class="col-4">
                    <!-- Tickets por Estado -->
                    <div class="card mb-3">
                        <div class="card-header">Tickets por Estado</div>
                        <div class="card-body">
                            <div style="margin-bottom: 1rem;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Abiertos</span>
                                    <strong><?php echo $ticketsAbiertos; ?></strong>
                                </div>
                                <div style="background-color: #e9ecef; height: 8px; border-radius: 4px; overflow: hidden;">
                                    <div style="background-color: #007bff; height: 100%; width: <?php echo $totalTickets > 0 ? ($ticketsAbiertos / $totalTickets * 100) : 0; ?>%;"></div>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>En Proceso</span>
                                    <strong><?php echo $ticketsEnProceso; ?></strong>
                                </div>
                                <div style="background-color: #e9ecef; height: 8px; border-radius: 4px; overflow: hidden;">
                                    <div style="background-color: #ffc107; height: 100%; width: <?php echo $totalTickets > 0 ? ($ticketsEnProceso / $totalTickets * 100) : 0; ?>%;"></div>
                                </div>
                            </div>

                            <div style="margin-bottom: 1rem;">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Resueltos</span>
                                    <strong><?php echo $ticketsResueltos; ?></strong>
                                </div>
                                <div style="background-color: #e9ecef; height: 8px; border-radius: 4px; overflow: hidden;">
                                    <div style="background-color: #28a745; height: 100%; width: <?php echo $totalTickets > 0 ? ($ticketsResueltos / $totalTickets * 100) : 0; ?>%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Acciones Rápidas -->
                    <div class="card">
                        <div class="card-header">Acciones Rápidas</div>
                        <div class="card-body">
                            <a href="new-ticket.php" class="btn btn-primary" style="width: 100%; margin-bottom: 0.5rem;">
                                ➕ Crear Nuevo Ticket
                            </a>
                            <a href="tickets.php?status=abierto" class="btn btn-secondary" style="width: 100%; margin-bottom: 0.5rem;">
                                📋 Ver Tickets Abiertos
                            </a>
                            <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                            <a href="reports.php" class="btn btn-secondary" style="width: 100%;">
                                📊 Ver Reportes
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer style="background-color: white; padding: 2rem 0; margin-top: 3rem; border-top: 1px solid #dee2e6;">
        <div class="container text-center">
            <p style="color: #6c757d; margin: 0;">© 2026 Sistema de Gestión de Tickets. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script>
        // Auto-refresh cada 5 minutos
        setTimeout(function() {
            location.reload();
        }, 300000);
    </script>
    <script src="assets/js/auto-email-checker.js"></script>
</body>
</html>


