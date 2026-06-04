<?php
/**
 * Vista Pública de Ticket
 * Permite a los clientes ver sus tickets mediante un token de acceso
 */

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Ticket.php';

$error = '';
$ticket = null;
$comments = [];

// Obtener token de la URL
$token = $_GET['token'] ?? '';

if (empty($token)) {
    $error = 'Token de acceso no válido';
} else {
    try {
        $db = Database::getInstance()->getConnection();
        
        // Buscar ticket por token
        $stmt = $db->prepare("
            SELECT t.*, c.name as category_name
            FROM tickets t
            LEFT JOIN categories c ON t.category_id = c.id
            WHERE t.access_token = :token
        ");
        $stmt->execute([':token' => $token]);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$ticket) {
            $error = 'Ticket no encontrado o token inválido';
        } else {
            // Obtener comentarios públicos
            $ticketObj = new Ticket();
            $comments = $ticketObj->getComments($ticket['id'], false); // Solo públicos
        }
    } catch (Exception $e) {
        error_log("Error en view-ticket.php: " . $e->getMessage());
        $error = 'Error al cargar el ticket';
    }
}

// Función auxiliar para formatear fechas
function formatDate($date) {
    if (!$date) return '-';
    $timestamp = strtotime($date);
    return date('d/m/Y H:i', $timestamp);
}

// Función para obtener etiqueta de estado
function getStatusLabel($status) {
    $labels = [
        'abierto' => 'Abierto',
        'en_proceso' => 'En Proceso',
        'pendiente_cliente' => 'Pendiente Cliente',
        'resuelto' => 'Resuelto',
        'cerrado' => 'Cerrado'
    ];
    return $labels[$status] ?? $status;
}

// Función para obtener etiqueta de prioridad
function getPriorityLabel($priority) {
    $labels = [
        'baja' => 'Baja',
        'media' => 'Media',
        'alta' => 'Alta',
        'urgente' => 'Urgente'
    ];
    return $labels[$priority] ?? $priority;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $ticket ? 'Ticket #' . htmlspecialchars($ticket['ticket_number']) : 'Ver Ticket'; ?> - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 2rem 0;
        }
        .public-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        .public-header {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
            text-align: center;
        }
        .public-header h1 {
            color: #667eea;
            margin: 0 0 0.5rem 0;
        }
        .public-header p {
            color: #6c757d;
            margin: 0;
        }
        .ticket-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .ticket-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
        }
        .ticket-body {
            padding: 2rem;
        }
        .comment-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        .error-box {
            background: white;
            border-radius: 12px;
            padding: 3rem;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        }
        .error-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .info-item {
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .info-label {
            font-size: 0.875rem;
            color: #6c757d;
            margin-bottom: 0.25rem;
        }
        .info-value {
            font-weight: 600;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="public-container">
        <div class="public-header">
            <h1>🎫 Sistema de Tickets</h1>
            <p>Vista de Ticket para Cliente</p>
        </div>

        <?php if ($error): ?>
            <div class="error-box">
                <div class="error-icon">⚠️</div>
                <h2>Error</h2>
                <p><?php echo htmlspecialchars($error); ?></p>
                <p style="margin-top: 1rem; color: #6c757d;">
                    Si cree que esto es un error, por favor contacte con soporte.
                </p>
            </div>
        <?php else: ?>
            <!-- Información del Ticket -->
            <div class="ticket-card">
                <div class="ticket-header">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                        <div>
                            <h2 style="margin: 0 0 0.5rem 0; font-size: 1.75rem;">
                                #<?php echo htmlspecialchars($ticket['ticket_number']); ?>
                            </h2>
                            <p style="margin: 0; opacity: 0.9;">
                                <?php echo htmlspecialchars($ticket['subject']); ?>
                            </p>
                        </div>
                        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                            <span class="badge priority-<?php echo $ticket['priority']; ?>">
                                <?php echo getPriorityLabel($ticket['priority']); ?>
                            </span>
                            <span class="badge status-<?php echo $ticket['status']; ?>">
                                <?php echo getStatusLabel($ticket['status']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="ticket-body">
                    <h3 style="margin-top: 0;">Descripción</h3>
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem;">
                        <?php echo nl2br(htmlspecialchars($ticket['description'])); ?>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Cliente</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['client_name']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Categoría</div>
                            <div class="info-value"><?php echo htmlspecialchars($ticket['category_name'] ?? 'Sin categoría'); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Fecha de Creación</div>
                            <div class="info-value"><?php echo formatDate($ticket['created_at']); ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Última Actualización</div>
                            <div class="info-value"><?php echo formatDate($ticket['updated_at']); ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comentarios -->
            <?php if (!empty($comments)): ?>
            <div class="ticket-card">
                <div class="ticket-body">
                    <h3 style="margin-top: 0;">💬 Comentarios (<?php echo count($comments); ?>)</h3>
                    
                    <?php foreach ($comments as $comment): ?>
                    <div class="comment-box">
                        <div class="comment-header">
                            <div>
                                <strong><?php echo htmlspecialchars($comment['user_name'] ?? 'Sistema'); ?></strong>
                            </div>
                            <span style="color: #6c757d;"><?php echo formatDate($comment['created_at']); ?></span>
                        </div>
                        <div><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Información Adicional -->
            <div class="ticket-card">
                <div class="ticket-body" style="text-align: center; color: #6c757d;">
                    <p style="margin: 0;">
                        📧 Para agregar comentarios o consultas, responda directamente al email de notificación.
                    </p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 0.875rem;">
                        Su respuesta se agregará automáticamente a este ticket.
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
<!-- Made with Bob -->

// Made with Bob
