<?php
/**
 * Detalle de Ticket
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/TicketNotifier.php';

// Requerir autenticación
requireAuth();

$user = new User();
$ticket = new Ticket();
$db = Database::getInstance();
$notifier = new TicketNotifier();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener ID del ticket
$ticketId = $_GET['id'] ?? null;

if (!$ticketId) {
    header('Location: tickets.php?error=' . urlencode('Ticket no encontrado'));
    exit;
}

// Obtener datos del ticket
$ticketData = $ticket->getTicketById($ticketId);

if (!$ticketData) {
    header('Location: tickets.php?error=' . urlencode('Ticket no encontrado'));
    exit;
}

// Verificar permisos
if ($role === ROLE_CLIENTE && $ticketData['client_id'] != $userId) {
    header('Location: tickets.php?error=' . urlencode('No tiene permisos para ver este ticket'));
    exit;
}

// Obtener comentarios
$includeInternal = in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO]);
$comments = $ticket->getComments($ticketId, $includeInternal);

// Obtener adjuntos
$attachments = $ticket->getAttachments($ticketId);

// Obtener historial
$history = $ticket->getHistory($ticketId);

// Obtener técnicos para asignación
$technicians = [];
if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
    $technicians = $user->getActiveTechnicians();
}

// Procesar acciones
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'add_comment':
                $comment = sanitizeInput($_POST['comment'] ?? '');
                // Convertir is_internal a booleano (0 o 1)
                $isInternal = (isset($_POST['is_internal']) && $_POST['is_internal'] === '1' && in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])) ? 1 : 0;
                
                if (empty($comment)) {
                    $errors[] = 'El comentario no puede estar vacío';
                } else {
                    // Pasar todos los parámetros explícitamente, incluyendo is_from_email como 0
                    $commentId = $ticket->addComment($ticketId, $userId, $comment, $isInternal, 0, null, null);
                    if ($commentId) {
                        $success = 'Comentario agregado exitosamente';
                        
                        // Enviar notificación al cliente (solo si no es comentario interno)
                        if (!$isInternal) {
                            $notificationResult = $notifier->notifyNewComment($ticketId, $commentId);
                            if ($notificationResult['success']) {
                                $success .= ' - Notificación enviada al cliente';
                            } else {
                                error_log("Error al enviar notificación: " . $notificationResult['message']);
                            }
                        }
                        
                        // Recargar comentarios
                        $comments = $ticket->getComments($ticketId, $includeInternal);
                    } else {
                        $errors[] = 'Error al agregar comentario';
                    }
                }
                break;
                
            case 'change_status':
                if (!in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])) {
                    $errors[] = 'No tiene permisos para cambiar el estado';
                } else {
                    $newStatus = $_POST['status'] ?? '';
                    $oldStatus = $ticketData['status'];
                    
                    if ($ticket->changeStatus($ticketId, $newStatus, $userId)) {
                        $success = 'Estado actualizado exitosamente';
                        
                        // Enviar notificación al cliente sobre el cambio de estado
                        $notificationResult = $notifier->notifyStatusChange($ticketId, $oldStatus, $newStatus, $userId);
                        if ($notificationResult['success']) {
                            $success .= ' - Notificación enviada al cliente';
                        } else {
                            error_log("Error al enviar notificación: " . $notificationResult['message']);
                        }
                        
                        $ticketData = $ticket->getTicketById($ticketId);
                        $history = $ticket->getHistory($ticketId);
                    } else {
                        $errors[] = 'Error al cambiar estado';
                    }
                }
                break;
                
            case 'assign':
                requireRole([ROLE_ADMIN, ROLE_SUPERVISOR]);
                $technicianId = $_POST['technician_id'] ?? null;
                
                if (empty($technicianId)) {
                    $errors[] = 'Debe seleccionar un técnico';
                } else {
                    if ($ticket->assignTicket($ticketId, $technicianId, $userId)) {
                        $success = 'Ticket asignado exitosamente';
                        
                        // Enviar notificación al cliente sobre la asignación
                        $notificationResult = $notifier->notifyAssignment($ticketId, $technicianId);
                        if ($notificationResult['success']) {
                            $success .= ' - Notificación enviada al cliente';
                        } else {
                            error_log("Error al enviar notificación: " . $notificationResult['message']);
                        }
                        
                        $ticketData = $ticket->getTicketById($ticketId);
                        $history = $ticket->getHistory($ticketId);
                    } else {
                        $errors[] = 'Error al asignar ticket';
                    }
                }
                break;
                
            case 'update_priority':
                if (!in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
                    $errors[] = 'No tiene permisos para cambiar la prioridad';
                } else {
                    $newPriority = $_POST['priority'] ?? '';
                    if ($ticket->updateTicket($ticketId, ['priority' => $newPriority], $userId)) {
                        $success = 'Prioridad actualizada exitosamente';
                        $ticketData = $ticket->getTicketById($ticketId);
                        $history = $ticket->getHistory($ticketId);
                    } else {
                        $errors[] = 'Error al actualizar prioridad';
                    }
                }
                break;
        }
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
    }
}

// Mensaje de éxito de la URL
if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ticket #<?php echo htmlspecialchars($ticketData['ticket_number']); ?> - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .comment-box {
            background: #f8f9fa;
            border-left: 3px solid #007bff;
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }
        .comment-internal {
            border-left-color: #ffc107;
            background: #fff3cd;
        }
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
        }
        .history-item {
            padding: 0.75rem;
            border-left: 2px solid #dee2e6;
            margin-bottom: 0.5rem;
        }
        .attachment-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 4px;
            margin-bottom: 0.5rem;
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
            <!-- Breadcrumb -->
            <div style="margin-bottom: 1rem;">
                <a href="tickets.php" style="color: #007bff; text-decoration: none;">← Volver a Tickets</a>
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
                <?php echo htmlspecialchars($success); ?>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- Columna Principal -->
                <div class="col-8">
                    <!-- Información del Ticket -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h2 style="margin: 0; font-size: 1.5rem;">
                                        #<?php echo htmlspecialchars($ticketData['ticket_number']); ?>
                                    </h2>
                                </div>
                                <div>
                                    <span class="badge priority-<?php echo $ticketData['priority']; ?>">
                                        <?php echo getPriorityLabel($ticketData['priority']); ?>
                                    </span>
                                    <span class="badge status-<?php echo $ticketData['status']; ?>">
                                        <?php echo getStatusLabel($ticketData['status']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <h3 style="margin-bottom: 1rem;"><?php echo htmlspecialchars($ticketData['subject']); ?></h3>
                            
                            <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin-bottom: 1rem;">
                                <?php echo nl2br(htmlspecialchars($ticketData['description'])); ?>
                            </div>

                            <div class="row" style="font-size: 0.875rem; color: #6c757d;">
                                <div class="col-6">
                                    <p><strong>Cliente:</strong> <?php echo htmlspecialchars($ticketData['client_name']); ?></p>
                                    <p><strong>Categoría:</strong> <?php echo htmlspecialchars($ticketData['category_name'] ?? 'Sin categoría'); ?></p>
                                </div>
                                <div class="col-6">
                                    <p><strong>Creado:</strong> <?php echo formatDate($ticketData['created_at']); ?></p>
                                    <p><strong>Actualizado:</strong> <?php echo formatDate($ticketData['updated_at']); ?></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Archivos Adjuntos -->
                    <?php if (!empty($attachments)): ?>
                    <div class="card mb-4">
                        <div class="card-header">📎 Archivos Adjuntos (<?php echo count($attachments); ?>)</div>
                        <div class="card-body">
                            <?php foreach ($attachments as $att): ?>
                            <div class="attachment-item">
                                <span style="font-size: 1.5rem;">📄</span>
                                <div style="flex: 1;">
                                    <strong><?php echo htmlspecialchars($att['original_filename']); ?></strong>
                                    <br>
                                    <small style="color: #6c757d;">
                                        <?php echo formatFileSize($att['file_size']); ?> - 
                                        Subido por <?php echo htmlspecialchars($att['uploaded_by_name']); ?> - 
                                        <?php echo formatDate($att['uploaded_at']); ?>
                                    </small>
                                </div>
                                <a href="<?php echo htmlspecialchars($att['file_path']); ?>" class="btn btn-sm btn-primary" download>
                                    Descargar
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Comentarios -->
                    <div class="card mb-4">
                        <div class="card-header">💬 Comentarios (<?php echo count($comments); ?>)</div>
                        <div class="card-body">
                            <?php if (empty($comments)): ?>
                            <p style="color: #6c757d; text-align: center;">No hay comentarios aún</p>
                            <?php else: ?>
                                <?php foreach ($comments as $comment): ?>
                                <div class="comment-box <?php echo $comment['is_internal'] ? 'comment-internal' : ''; ?>">
                                    <div class="comment-header">
                                        <div>
                                            <strong><?php echo htmlspecialchars($comment['user_name']); ?></strong>
                                            <span style="color: #6c757d;">(<?php echo getRoleLabel($comment['user_role']); ?>)</span>
                                            <?php if ($comment['is_internal']): ?>
                                            <span class="badge badge-warning">Interno</span>
                                            <?php endif; ?>
                                        </div>
                                        <span style="color: #6c757d;"><?php echo formatDate($comment['created_at']); ?></span>
                                    </div>
                                    <div><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Formulario para agregar comentario -->
                            <form method="POST" style="margin-top: 1.5rem;">
                                <input type="hidden" name="action" value="add_comment">
                                <div class="form-group">
                                    <label class="form-label">Agregar Comentario</label>
                                    <textarea 
                                        class="form-control" 
                                        name="comment" 
                                        rows="4" 
                                        placeholder="Escriba su comentario..."
                                        required
                                    ></textarea>
                                </div>
                                <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])): ?>
                                <div class="form-group">
                                    <label class="checkbox-wrapper">
                                        <input type="checkbox" name="is_internal" value="1">
                                        <span>Comentario interno (no visible para el cliente)</span>
                                    </label>
                                </div>
                                <?php endif; ?>
                                <button type="submit" class="btn btn-primary">Enviar Comentario</button>
                            </form>
                        </div>
                    </div>

                    <!-- Historial -->
                    <div class="card">
                        <div class="card-header">📋 Historial de Cambios</div>
                        <div class="card-body">
                            <?php if (empty($history)): ?>
                            <p style="color: #6c757d; text-align: center;">No hay historial</p>
                            <?php else: ?>
                                <?php foreach ($history as $h): ?>
                                <div class="history-item">
                                    <div style="font-size: 0.875rem;">
                                        <strong><?php echo htmlspecialchars($h['user_name']); ?></strong>
                                        <?php
                                        $actionText = '';
                                        switch ($h['action']) {
                                            case 'created': $actionText = 'creó el ticket'; break;
                                            case 'updated': $actionText = 'actualizó ' . $h['field_name']; break;
                                            case 'assigned': $actionText = 'asignó el ticket'; break;
                                            case 'status_changed': $actionText = 'cambió el estado'; break;
                                            case 'comment_added': $actionText = 'agregó un comentario'; break;
                                            default: $actionText = $h['action'];
                                        }
                                        echo $actionText;
                                        ?>
                                        <?php if ($h['old_value'] && $h['new_value']): ?>
                                        <br>
                                        <small style="color: #6c757d;">
                                            De: <code><?php echo htmlspecialchars($h['old_value']); ?></code> 
                                            a: <code><?php echo htmlspecialchars($h['new_value']); ?></code>
                                        </small>
                                        <?php endif; ?>
                                        <br>
                                        <small style="color: #6c757d;"><?php echo formatDate($h['created_at']); ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Columna Lateral -->
                <div class="col-4">
                    <!-- Acciones -->
                    <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR, ROLE_TECNICO])): ?>
                    <div class="card mb-3">
                        <div class="card-header">⚡ Acciones Rápidas</div>
                        <div class="card-body">
                            <!-- Cambiar Estado -->
                            <form method="POST" style="margin-bottom: 1rem;">
                                <input type="hidden" name="action" value="change_status">
                                <label class="form-label">Cambiar Estado</label>
                                <select class="form-control" name="status" onchange="this.form.submit()">
                                    <option value="">Seleccionar...</option>
                                    <option value="abierto" <?php echo $ticketData['status'] === 'abierto' ? 'disabled' : ''; ?>>Abierto</option>
                                    <option value="en_proceso" <?php echo $ticketData['status'] === 'en_proceso' ? 'disabled' : ''; ?>>En Proceso</option>
                                    <option value="pendiente_cliente" <?php echo $ticketData['status'] === 'pendiente_cliente' ? 'disabled' : ''; ?>>Pendiente Cliente</option>
                                    <option value="resuelto" <?php echo $ticketData['status'] === 'resuelto' ? 'disabled' : ''; ?>>Resuelto</option>
                                    <option value="cerrado" <?php echo $ticketData['status'] === 'cerrado' ? 'disabled' : ''; ?>>Cerrado</option>
                                </select>
                            </form>

                            <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                            <!-- Cambiar Prioridad -->
                            <form method="POST" style="margin-bottom: 1rem;">
                                <input type="hidden" name="action" value="update_priority">
                                <label class="form-label">Cambiar Prioridad</label>
                                <select class="form-control" name="priority" onchange="this.form.submit()">
                                    <option value="">Seleccionar...</option>
                                    <option value="baja" <?php echo $ticketData['priority'] === 'baja' ? 'disabled' : ''; ?>>Baja</option>
                                    <option value="media" <?php echo $ticketData['priority'] === 'media' ? 'disabled' : ''; ?>>Media</option>
                                    <option value="alta" <?php echo $ticketData['priority'] === 'alta' ? 'disabled' : ''; ?>>Alta</option>
                                    <option value="urgente" <?php echo $ticketData['priority'] === 'urgente' ? 'disabled' : ''; ?>>Urgente</option>
                                </select>
                            </form>

                            <!-- Asignar Técnico -->
                            <form method="POST">
                                <input type="hidden" name="action" value="assign">
                                <label class="form-label">Asignar a</label>
                                <div class="d-flex gap-1">
                                    <select class="form-control" name="technician_id" style="flex: 1;">
                                        <option value="">Seleccionar...</option>
                                        <?php foreach ($technicians as $tech): ?>
                                        <option value="<?php echo $tech['id']; ?>" <?php echo $ticketData['assigned_to'] == $tech['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($tech['full_name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Asignar</button>
                                </div>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Información -->
                    <div class="card">
                        <div class="card-header">ℹ️ Información</div>
                        <div class="card-body">
                            <p style="margin-bottom: 0.5rem;">
                                <strong>Asignado a:</strong><br>
                                <?php echo htmlspecialchars($ticketData['assigned_name'] ?? 'Sin asignar'); ?>
                            </p>
                            <?php if ($ticketData['due_date']): ?>
                            <p style="margin-bottom: 0.5rem;">
                                <strong>Vencimiento:</strong><br>
                                <?php echo formatDate($ticketData['due_date']); ?>
                            </p>
                            <?php endif; ?>
                            <?php if ($ticketData['resolved_at']): ?>
                            <p style="margin-bottom: 0.5rem;">
                                <strong>Resuelto:</strong><br>
                                <?php echo formatDate($ticketData['resolved_at']); ?>
                            </p>
                            <?php endif; ?>
                            <?php if ($ticketData['closed_at']): ?>
                            <p style="margin-bottom: 0;">
                                <strong>Cerrado:</strong><br>
                                <?php echo formatDate($ticketData['closed_at']); ?>
                            </p>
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
</body>
</html>
<!-- Made with Bob -->

// Made with Bob
