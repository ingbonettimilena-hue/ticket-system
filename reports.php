<?php
/**
 * Reportes y Estadísticas
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';
require_once __DIR__ . '/classes/Database.php';

// Requerir autenticación y rol admin/supervisor
requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);

$user = new User();
$ticket = new Ticket();
$db = Database::getInstance();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();

// Obtener estadísticas generales
$stats = $ticket->getStatistics();

// Obtener rendimiento de técnicos
$query = "SELECT 
            u.id,
            u.full_name,
            COUNT(t.id) as total_assigned,
            SUM(CASE WHEN t.status IN ('resuelto', 'cerrado') THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN t.status = 'en_proceso' THEN 1 ELSE 0 END) as in_progress,
            AVG(CASE 
                WHEN t.resolved_at IS NOT NULL 
                THEN TIMESTAMPDIFF(HOUR, t.created_at, t.resolved_at) 
                ELSE NULL 
            END) as avg_resolution_hours
          FROM users u
          LEFT JOIN tickets t ON u.id = t.assigned_to
          WHERE u.role = 'tecnico' AND u.active = 1
          GROUP BY u.id, u.full_name
          ORDER BY resolved DESC";

$technicianPerformance = $db->select($query);

// Calcular porcentaje de rendimiento
foreach ($technicianPerformance as &$tech) {
    $tech['avg_resolution_hours'] = round($tech['avg_resolution_hours'] ?? 0, 2);
    if ($tech['total_assigned'] > 0) {
        $tech['resolution_rate'] = round(($tech['resolved'] / $tech['total_assigned']) * 100, 2);
    } else {
        $tech['resolution_rate'] = 0;
    }
}

// Tickets por día (últimos 30 días)
$query = "SELECT 
            DATE(created_at) as date,
            COUNT(*) as total,
            SUM(CASE WHEN status = 'resuelto' THEN 1 ELSE 0 END) as resolved,
            SUM(CASE WHEN status = 'cerrado' THEN 1 ELSE 0 END) as closed
          FROM tickets
          WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
          GROUP BY DATE(created_at)
          ORDER BY date ASC";

$ticketsByDay = $db->select($query);

// Tickets por categoría
$query = "SELECT 
            c.name as category,
            c.color,
            COUNT(t.id) as count,
            SUM(CASE WHEN t.status IN ('resuelto', 'cerrado') THEN 1 ELSE 0 END) as resolved
          FROM categories c
          LEFT JOIN tickets t ON c.id = t.category_id
          WHERE c.active = 1
          GROUP BY c.id, c.name, c.color
          ORDER BY count DESC";

$ticketsByCategory = $db->select($query);

// Tickets por prioridad
$query = "SELECT 
            priority,
            COUNT(*) as count,
            AVG(CASE 
                WHEN resolved_at IS NOT NULL 
                THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) 
                ELSE NULL 
            END) as avg_resolution_hours
          FROM tickets
          GROUP BY priority
          ORDER BY FIELD(priority, 'urgente', 'alta', 'media', 'baja')";

$ticketsByPriority = $db->select($query);

// Tiempo promedio de resolución por mes (últimos 6 meses)
$query = "SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as total,
            AVG(CASE 
                WHEN resolved_at IS NOT NULL 
                THEN TIMESTAMPDIFF(HOUR, created_at, resolved_at) 
                ELSE NULL 
            END) as avg_hours
          FROM tickets
          WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
          GROUP BY DATE_FORMAT(created_at, '%Y-%m')
          ORDER BY month ASC";

$resolutionByMonth = $db->select($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes y Estadísticas - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 300px;
            margin-bottom: 2rem;
        }
        .metric-card {
            text-align: center;
            padding: 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 8px;
        }
        .metric-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        .metric-label {
            font-size: 0.875rem;
            opacity: 0.9;
        }
    </style>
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
                <li><a href="reports.php" class="active">Reportes</a></li>
                <li><a href="users.php">Usuarios</a></li>
                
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
            <!-- Título -->
            <div class="mb-4">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">📊 Reportes y Estadísticas</h1>
                <p style="color: #6c757d;">Análisis detallado del sistema de tickets</p>
            </div>

            <!-- Métricas Principales -->
            <div class="row mb-4">
                <div class="col-3">
                    <div class="metric-card">
                        <div class="metric-label">Total de Tickets</div>
                        <div class="metric-value"><?php echo $stats['total']; ?></div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="metric-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <div class="metric-label">Tiempo Promedio</div>
                        <div class="metric-value"><?php echo $stats['avg_resolution_hours']; ?>h</div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="metric-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <div class="metric-label">Tasa de Resolución</div>
                        <div class="metric-value">
                            <?php 
                            $resolved = ($stats['by_status']['resuelto'] ?? 0) + ($stats['by_status']['cerrado'] ?? 0);
                            $rate = $stats['total'] > 0 ? round(($resolved / $stats['total']) * 100, 1) : 0;
                            echo $rate;
                            ?>%
                        </div>
                    </div>
                </div>
                <div class="col-3">
                    <div class="metric-card" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                        <div class="metric-label">Tickets Urgentes</div>
                        <div class="metric-value"><?php echo $stats['by_priority']['urgente'] ?? 0; ?></div>
                    </div>
                </div>
            </div>

            <!-- Gráficos -->
            <div class="row mb-4">
                <!-- Tickets por Estado -->
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">Tickets por Estado</div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="statusChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tickets por Prioridad -->
                <div class="col-6">
                    <div class="card">
                        <div class="card-header">Tickets por Prioridad</div>
                        <div class="card-body">
                            <div class="chart-container">
                                <canvas id="priorityChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tickets por Día -->
            <div class="card mb-4">
                <div class="card-header">Tickets Creados (Últimos 30 Días)</div>
                <div class="card-body">
                    <div class="chart-container" style="height: 250px;">
                        <canvas id="dailyChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Tickets por Categoría -->
            <div class="card mb-4">
                <div class="card-header">Tickets por Categoría</div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Categoría</th>
                                    <th>Total</th>
                                    <th>Resueltos</th>
                                    <th>Tasa de Resolución</th>
                                    <th>Distribución</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ticketsByCategory as $cat): ?>
                                <tr>
                                    <td>
                                        <span style="display: inline-block; width: 12px; height: 12px; background-color: <?php echo $cat['color']; ?>; border-radius: 50%; margin-right: 0.5rem;"></span>
                                        <strong><?php echo htmlspecialchars($cat['category']); ?></strong>
                                    </td>
                                    <td><?php echo $cat['count']; ?></td>
                                    <td><?php echo $cat['resolved']; ?></td>
                                    <td>
                                        <?php 
                                        $catRate = $cat['count'] > 0 ? round(($cat['resolved'] / $cat['count']) * 100, 1) : 0;
                                        echo $catRate;
                                        ?>%
                                    </td>
                                    <td>
                                        <div style="background-color: #e9ecef; height: 8px; border-radius: 4px; overflow: hidden; width: 200px;">
                                            <div style="background-color: <?php echo $cat['color']; ?>; height: 100%; width: <?php echo $stats['total'] > 0 ? ($cat['count'] / $stats['total'] * 100) : 0; ?>%;"></div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Rendimiento de Técnicos -->
            <div class="card">
                <div class="card-header">Rendimiento de Técnicos</div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Técnico</th>
                                    <th>Asignados</th>
                                    <th>En Proceso</th>
                                    <th>Resueltos</th>
                                    <th>Tiempo Promedio</th>
                                    <th>Tasa de Resolución</th>
                                    <th>Rendimiento</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($technicianPerformance)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem;">
                                        No hay datos de técnicos
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($technicianPerformance as $tech): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($tech['full_name']); ?></strong></td>
                                        <td><?php echo $tech['total_assigned']; ?></td>
                                        <td><?php echo $tech['in_progress']; ?></td>
                                        <td><?php echo $tech['resolved']; ?></td>
                                        <td><?php echo $tech['avg_resolution_hours']; ?> horas</td>
                                        <td><?php echo $tech['resolution_rate']; ?>%</td>
                                        <td>
                                            <div style="background-color: #e9ecef; height: 8px; border-radius: 4px; overflow: hidden; width: 150px;">
                                                <div style="background-color: <?php echo $tech['resolution_rate'] >= 80 ? '#28a745' : ($tech['resolution_rate'] >= 60 ? '#ffc107' : '#dc3545'); ?>; height: 100%; width: <?php echo $tech['resolution_rate']; ?>%;"></div>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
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
        // Gráfico de Estados
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Abierto', 'En Proceso', 'Pendiente Cliente', 'Resuelto', 'Cerrado'],
                datasets: [{
                    data: [
                        <?php echo $stats['by_status']['abierto'] ?? 0; ?>,
                        <?php echo $stats['by_status']['en_proceso'] ?? 0; ?>,
                        <?php echo $stats['by_status']['pendiente_cliente'] ?? 0; ?>,
                        <?php echo $stats['by_status']['resuelto'] ?? 0; ?>,
                        <?php echo $stats['by_status']['cerrado'] ?? 0; ?>
                    ],
                    backgroundColor: ['#007bff', '#ffc107', '#17a2b8', '#28a745', '#6c757d']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Gráfico de Prioridades
        const priorityCtx = document.getElementById('priorityChart').getContext('2d');
        new Chart(priorityCtx, {
            type: 'pie',
            data: {
                labels: ['Urgente', 'Alta', 'Media', 'Baja'],
                datasets: [{
                    data: [
                        <?php echo $stats['by_priority']['urgente'] ?? 0; ?>,
                        <?php echo $stats['by_priority']['alta'] ?? 0; ?>,
                        <?php echo $stats['by_priority']['media'] ?? 0; ?>,
                        <?php echo $stats['by_priority']['baja'] ?? 0; ?>
                    ],
                    backgroundColor: ['#dc3545', '#ffc107', '#007bff', '#28a745']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Gráfico de Tickets por Día
        const dailyCtx = document.getElementById('dailyChart').getContext('2d');
        new Chart(dailyCtx, {
            type: 'line',
            data: {
                labels: [
                    <?php foreach ($ticketsByDay as $day): ?>
                    '<?php echo date('d/m', strtotime($day['date'])); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: 'Creados',
                    data: [
                        <?php foreach ($ticketsByDay as $day): ?>
                        <?php echo $day['total']; ?>,
                        <?php endforeach; ?>
                    ],
                    borderColor: '#007bff',
                    backgroundColor: 'rgba(0, 123, 255, 0.1)',
                    tension: 0.4
                }, {
                    label: 'Resueltos',
                    data: [
                        <?php foreach ($ticketsByDay as $day): ?>
                        <?php echo $day['resolved']; ?>,
                        <?php endforeach; ?>
                    ],
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    </script>
</body>
</html>
<!-- Made with Bob -->

// Made with Bob
