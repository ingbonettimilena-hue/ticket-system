<?php
/**
 * API de Dashboard
 * 
 * Endpoints para obtener estadísticas y datos del dashboard
 */

require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../classes/Ticket.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Database.php';

// Requerir autenticación
requireAuth();

// Configurar headers
header('Content-Type: application/json');

// Instanciar clases
$ticket = new Ticket();
$user = new User();
$db = Database::getInstance();

try {
    $action = $_GET['action'] ?? 'stats';
    
    switch ($action) {
        case 'stats':
            // Obtener estadísticas generales
            $stats = getDashboardStats($ticket, $db);
            jsonResponse([
                'success' => true,
                'data' => $stats
            ]);
            break;
            
        case 'recent_tickets':
            // Obtener tickets recientes
            $limit = (int)($_GET['limit'] ?? 5);
            $role = getCurrentUserRole();
            $userId = getCurrentUserId();
            
            $filters = [];
            if ($role === ROLE_CLIENTE) {
                $filters['client_id'] = $userId;
            } elseif ($role === ROLE_TECNICO) {
                $filters['assigned_to'] = $userId;
            }
            
            $tickets = $ticket->getAllTickets($filters, 1, $limit);
            
            jsonResponse([
                'success' => true,
                'data' => $tickets
            ]);
            break;
            
        case 'activity':
            // Obtener actividad reciente
            $activity = getRecentActivity($db);
            jsonResponse([
                'success' => true,
                'data' => $activity
            ]);
            break;
            
        case 'technician_performance':
            // Obtener rendimiento de técnicos
            requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
            
            $performance = getTechnicianPerformance($db);
            jsonResponse([
                'success' => true,
                'data' => $performance
            ]);
            break;
            
        case 'charts':
            // Obtener datos para gráficos
            $charts = getChartData($db);
            jsonResponse([
                'success' => true,
                'data' => $charts
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
    
} catch (Exception $e) {
    logActivity("Error en API dashboard: " . $e->getMessage(), 'error');
    jsonResponse([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ], 500);
}

/**
 * Obtener estadísticas del dashboard
 */
function getDashboardStats($ticket, $db) {
    $role = getCurrentUserRole();
    $userId = getCurrentUserId();
    
    $stats = [];
    
    // Filtros según rol
    $filters = [];
    if ($role === ROLE_CLIENTE) {
        $filters['client_id'] = $userId;
    } elseif ($role === ROLE_TECNICO) {
        $filters['assigned_to'] = $userId;
    }
    
    // Total de tickets
    $stats['total_tickets'] = $ticket->countTickets($filters);
    
    // Tickets por estado
    $statusFilters = $filters;
    $stats['abiertos'] = $ticket->countTickets(array_merge($statusFilters, ['status' => 'abierto']));
    $stats['en_proceso'] = $ticket->countTickets(array_merge($statusFilters, ['status' => 'en_proceso']));
    $stats['pendiente_cliente'] = $ticket->countTickets(array_merge($statusFilters, ['status' => 'pendiente_cliente']));
    $stats['resueltos'] = $ticket->countTickets(array_merge($statusFilters, ['status' => 'resuelto']));
    $stats['cerrados'] = $ticket->countTickets(array_merge($statusFilters, ['status' => 'cerrado']));
    
    // Tickets por prioridad
    $stats['urgentes'] = $ticket->countTickets(array_merge($filters, ['priority' => 'urgente']));
    $stats['alta_prioridad'] = $ticket->countTickets(array_merge($filters, ['priority' => 'alta']));
    
    // Tickets resueltos hoy
    $query = "SELECT COUNT(*) as count FROM tickets 
              WHERE DATE(resolved_at) = CURDATE()";
    
    if ($role === ROLE_CLIENTE) {
        $query .= " AND client_id = ?";
        $result = $db->selectOne($query, [$userId]);
    } elseif ($role === ROLE_TECNICO) {
        $query .= " AND assigned_to = ?";
        $result = $db->selectOne($query, [$userId]);
    } else {
        $result = $db->selectOne($query);
    }
    
    $stats['resueltos_hoy'] = (int)$result['count'];
    
    // Tiempo promedio de resolución (solo para admin/supervisor)
    if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
        $query = "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
                  FROM tickets WHERE resolved_at IS NOT NULL";
        $result = $db->selectOne($query);
        $stats['avg_resolution_hours'] = round($result['avg_hours'] ?? 0, 2);
    }
    
    // Usuarios activos (solo para admin/supervisor)
    if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
        $stats['active_users'] = $db->count('users', 'active = 1');
    }
    
    return $stats;
}

/**
 * Obtener actividad reciente
 */
function getRecentActivity($db) {
    $role = getCurrentUserRole();
    $userId = getCurrentUserId();
    
    $limit = 10;
    
    // Construir query según rol
    $query = "SELECT 
                h.id,
                h.action,
                h.field_name,
                h.old_value,
                h.new_value,
                h.created_at,
                t.ticket_number,
                t.subject as ticket_subject,
                u.full_name as user_name
              FROM ticket_history h
              LEFT JOIN tickets t ON h.ticket_id = t.id
              LEFT JOIN users u ON h.user_id = u.id";
    
    $where = [];
    $params = [];
    
    if ($role === ROLE_CLIENTE) {
        $where[] = "t.client_id = ?";
        $params[] = $userId;
    } elseif ($role === ROLE_TECNICO) {
        $where[] = "t.assigned_to = ?";
        $params[] = $userId;
    }
    
    if (!empty($where)) {
        $query .= " WHERE " . implode(" AND ", $where);
    }
    
    $query .= " ORDER BY h.created_at DESC LIMIT ?";
    $params[] = $limit;
    
    return $db->select($query, $params);
}

/**
 * Obtener rendimiento de técnicos
 */
function getTechnicianPerformance($db) {
    $query = "SELECT 
                u.id,
                u.full_name,
                COUNT(t.id) as total_assigned,
                SUM(CASE WHEN t.status IN ('resuelto', 'cerrado') THEN 1 ELSE 0 END) as resolved,
                SUM(CASE WHEN t.status = 'en_proceso' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN t.status = 'abierto' THEN 1 ELSE 0 END) as pending,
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
    
    $results = $db->select($query);
    
    // Calcular porcentaje de rendimiento
    foreach ($results as &$tech) {
        $tech['avg_resolution_hours'] = round($tech['avg_resolution_hours'] ?? 0, 2);
        
        if ($tech['total_assigned'] > 0) {
            $tech['resolution_rate'] = round(($tech['resolved'] / $tech['total_assigned']) * 100, 2);
        } else {
            $tech['resolution_rate'] = 0;
        }
    }
    
    return $results;
}

/**
 * Obtener datos para gráficos
 */
function getChartData($db) {
    $charts = [];
    
    // Tickets por día (últimos 7 días)
    $query = "SELECT 
                DATE(created_at) as date,
                COUNT(*) as total,
                SUM(CASE WHEN status = 'resuelto' THEN 1 ELSE 0 END) as resolved
              FROM tickets
              WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
              GROUP BY DATE(created_at)
              ORDER BY date ASC";
    
    $charts['tickets_by_day'] = $db->select($query);
    
    // Tickets por categoría
    $query = "SELECT 
                c.name as category,
                c.color,
                COUNT(t.id) as count
              FROM categories c
              LEFT JOIN tickets t ON c.id = t.category_id
              WHERE c.active = 1
              GROUP BY c.id, c.name, c.color
              ORDER BY count DESC";
    
    $charts['tickets_by_category'] = $db->select($query);
    
    // Tickets por prioridad
    $query = "SELECT 
                priority,
                COUNT(*) as count
              FROM tickets
              GROUP BY priority
              ORDER BY FIELD(priority, 'urgente', 'alta', 'media', 'baja')";
    
    $charts['tickets_by_priority'] = $db->select($query);
    
    // Tickets por estado
    $query = "SELECT 
                status,
                COUNT(*) as count
              FROM tickets
              GROUP BY status
              ORDER BY FIELD(status, 'abierto', 'en_proceso', 'pendiente_cliente', 'resuelto', 'cerrado')";
    
    $charts['tickets_by_status'] = $db->select($query);
    
    return $charts;
}

// Made with Bob