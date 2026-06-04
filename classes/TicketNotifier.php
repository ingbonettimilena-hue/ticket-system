<?php
/**
 * Clase TicketNotifier
 * Envía notificaciones por email a clientes cuando hay actualizaciones en sus tickets
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/SMTPSender.php';
require_once __DIR__ . '/SystemSettings.php';

class TicketNotifier {
    private $db;
    private $smtpSender;
    private $settings;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->smtpSender = new SMTPSender();
        $this->settings = new SystemSettings();
    }
    
    /**
     * Notificar al cliente sobre un nuevo comentario
     */
    public function notifyNewComment($ticketId, $commentId) {
        try {
            // Verificar si las notificaciones están habilitadas
            if (!$this->areNotificationsEnabled()) {
                return ['success' => false, 'message' => 'Notificaciones deshabilitadas'];
            }
            
            // Obtener información del ticket
            $ticket = $this->getTicketInfo($ticketId);
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            // Obtener información del comentario
            $comment = $this->getCommentInfo($commentId);
            if (!$comment) {
                return ['success' => false, 'message' => 'Comentario no encontrado'];
            }
            
            // No enviar si el comentario es interno
            if ($comment['is_internal']) {
                return ['success' => false, 'message' => 'Comentario interno, no se notifica'];
            }
            
            // Preparar email
            $to = $ticket['client_email'];
            $subject = "Nuevo comentario en ticket #{$ticket['ticket_number']}: {$ticket['subject']}";
            $body = $this->buildCommentEmailBody($ticket, $comment);
            
            // Obtener cuenta de email para enviar
            $accountId = $this->getDefaultEmailAccount();
            if (!$accountId) {
                return ['success' => false, 'message' => 'No hay cuenta de email configurada'];
            }
            
            // Enviar email
            $result = $this->smtpSender->sendEmail($accountId, $to, $subject, $body, true);
            
            // Registrar envío
            if ($result['success']) {
                $this->logNotification($ticketId, $to, 'comment', $commentId);
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Error en notifyNewComment: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Notificar al cliente sobre cambio de estado
     */
    public function notifyStatusChange($ticketId, $oldStatus, $newStatus, $userId = null) {
        try {
            if (!$this->areNotificationsEnabled()) {
                return ['success' => false, 'message' => 'Notificaciones deshabilitadas'];
            }
            
            $ticket = $this->getTicketInfo($ticketId);
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            $to = $ticket['client_email'];
            $subject = "Actualización de ticket #{$ticket['ticket_number']}: {$ticket['subject']}";
            $body = $this->buildStatusChangeEmailBody($ticket, $oldStatus, $newStatus);
            
            $accountId = $this->getDefaultEmailAccount();
            if (!$accountId) {
                return ['success' => false, 'message' => 'No hay cuenta de email configurada'];
            }
            
            $result = $this->smtpSender->sendEmail($accountId, $to, $subject, $body, true);
            
            if ($result['success']) {
                $this->logNotification($ticketId, $to, 'status_change', null, "De '$oldStatus' a '$newStatus'");
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Error en notifyStatusChange: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Notificar al cliente sobre asignación de técnico
     */
    public function notifyAssignment($ticketId, $technicianId) {
        try {
            if (!$this->areNotificationsEnabled()) {
                return ['success' => false, 'message' => 'Notificaciones deshabilitadas'];
            }
            
            $ticket = $this->getTicketInfo($ticketId);
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            $technician = $this->getTechnicianInfo($technicianId);
            
            $to = $ticket['client_email'];
            $subject = "Ticket #{$ticket['ticket_number']} asignado - {$ticket['subject']}";
            $body = $this->buildAssignmentEmailBody($ticket, $technician);
            
            $accountId = $this->getDefaultEmailAccount();
            if (!$accountId) {
                return ['success' => false, 'message' => 'No hay cuenta de email configurada'];
            }
            
            $result = $this->smtpSender->sendEmail($accountId, $to, $subject, $body, true);
            
            if ($result['success']) {
                $this->logNotification($ticketId, $to, 'assignment', null, "Asignado a {$technician['full_name']}");
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Error en notifyAssignment: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Notificar al cliente sobre ticket resuelto
     */
    public function notifyResolution($ticketId, $resolutionNote = null) {
        try {
            if (!$this->areNotificationsEnabled()) {
                return ['success' => false, 'message' => 'Notificaciones deshabilitadas'];
            }
            
            $ticket = $this->getTicketInfo($ticketId);
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            $to = $ticket['client_email'];
            $subject = "Ticket #{$ticket['ticket_number']} resuelto - {$ticket['subject']}";
            $body = $this->buildResolutionEmailBody($ticket, $resolutionNote);
            
            $accountId = $this->getDefaultEmailAccount();
            if (!$accountId) {
                return ['success' => false, 'message' => 'No hay cuenta de email configurada'];
            }
            
            $result = $this->smtpSender->sendEmail($accountId, $to, $subject, $body, true);
            
            if ($result['success']) {
                $this->logNotification($ticketId, $to, 'resolution');
            }
            
            return $result;
            
        } catch (Exception $e) {
            error_log("Error en notifyResolution: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Obtener URL base del sistema
     */
    private function getBaseUrl() {
        // Intentar obtener de configuración
        $baseUrl = $this->settings->get('base_url', null);
        
        if ($baseUrl) {
            return rtrim($baseUrl, '/');
        }
        
        // Si no está configurado, construir desde $_SERVER
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $baseUrl = $protocol . '://' . $host;
        
        // Intentar detectar el directorio base
        if (isset($_SERVER['SCRIPT_NAME'])) {
            $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
            if ($scriptDir !== '/' && $scriptDir !== '\\') {
                $baseUrl .= $scriptDir;
            }
        }
        
        return rtrim($baseUrl, '/');
    }
    
    /**
     * Obtener URL pública del ticket (con token de acceso)
     */
    private function getPublicTicketUrl($ticket) {
        $baseUrl = $this->getBaseUrl();
        
        // Si el ticket tiene access_token, usar URL pública
        if (!empty($ticket['access_token'])) {
            return $baseUrl . '/view-ticket.php?token=' . $ticket['access_token'];
        }
        
        // Fallback a URL interna (requiere login)
        return $baseUrl . '/ticket-detail.php?id=' . $ticket['id'];
    }
    
    /**
     * Construir cuerpo del email para nuevo comentario
     */
    private function buildCommentEmailBody($ticket, $comment) {
        $systemName = $this->settings->get('system_name', 'Sistema de Tickets');
        $authorName = $comment['author_name'] ?? 'Sistema';
        $ticketUrl = $this->getPublicTicketUrl($ticket);
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
        .comment { background: white; padding: 15px; border-left: 4px solid #007bff; margin: 15px 0; }
        .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
        .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .ticket-info { background: white; padding: 15px; margin: 15px 0; }
        .label { font-weight: bold; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>$systemName</h2>
            <p>Nuevo comentario en su ticket</p>
        </div>
        
        <div class="content">
            <div class="ticket-info">
                <p><span class="label">Ticket:</span> #{$ticket['ticket_number']}</p>
                <p><span class="label">Asunto:</span> {$ticket['subject']}</p>
                <p><span class="label">Estado:</span> {$ticket['status']}</p>
            </div>
            
            <div class="comment">
                <p><strong>$authorName</strong> comentó:</p>
                <p>{$comment['comment']}</p>
                <p style="color: #666; font-size: 12px; margin-top: 10px;">
                    {$comment['created_at']}
                </p>
            </div>
            
            <p style="text-align: center; margin-top: 20px;">
                <a href="$ticketUrl" class="button">Ver Ticket Completo</a>
            </p>
            
            <p style="color: #666; font-size: 14px; margin-top: 20px;">
                Puede responder a este email directamente y su respuesta se agregará al ticket.
            </p>
        </div>
        
        <div class="footer">
            <p>Este es un mensaje automático, por favor no responda a este email.</p>
            <p>&copy; 2026 $systemName. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Construir cuerpo del email para cambio de estado
     */
    private function buildStatusChangeEmailBody($ticket, $oldStatus, $newStatus) {
        $systemName = $this->settings->get('system_name', 'Sistema de Tickets');
        $ticketUrl = $this->getPublicTicketUrl($ticket);
        
        $statusColors = [
            'abierto' => '#28a745',
            'en_progreso' => '#ffc107',
            'resuelto' => '#17a2b8',
            'cerrado' => '#6c757d',
            'pendiente' => '#fd7e14'
        ];
        
        $newStatusColor = $statusColors[$newStatus] ?? '#007bff';
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
        .status-change { background: white; padding: 20px; text-align: center; margin: 15px 0; }
        .status-badge { display: inline-block; padding: 8px 15px; border-radius: 20px; color: white; font-weight: bold; }
        .arrow { font-size: 24px; color: #666; margin: 0 10px; }
        .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
        .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .ticket-info { background: white; padding: 15px; margin: 15px 0; }
        .label { font-weight: bold; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>$systemName</h2>
            <p>Actualización de Estado</p>
        </div>
        
        <div class="content">
            <div class="ticket-info">
                <p><span class="label">Ticket:</span> #{$ticket['ticket_number']}</p>
                <p><span class="label">Asunto:</span> {$ticket['subject']}</p>
            </div>
            
            <div class="status-change">
                <p style="margin-bottom: 20px;">El estado de su ticket ha cambiado:</p>
                <div>
                    <span class="status-badge" style="background: #6c757d;">$oldStatus</span>
                    <span class="arrow">→</span>
                    <span class="status-badge" style="background: $newStatusColor;">$newStatus</span>
                </div>
            </div>
            
            <p style="text-align: center; margin-top: 20px;">
                <a href="$ticketUrl" class="button">Ver Ticket Completo</a>
            </p>
            
            <p style="color: #666; font-size: 14px; margin-top: 20px;">
                Si tiene alguna pregunta, puede responder a este email.
            </p>
        </div>
        
        <div class="footer">
            <p>Este es un mensaje automático del $systemName.</p>
            <p>&copy; 2026 $systemName. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Construir cuerpo del email para asignación
     */
    private function buildAssignmentEmailBody($ticket, $technician) {
        $systemName = $this->settings->get('system_name', 'Sistema de Tickets');
        $ticketUrl = $this->getPublicTicketUrl($ticket);
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #007bff; color: white; padding: 20px; text-align: center; }
        .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
        .technician-info { background: white; padding: 20px; margin: 15px 0; text-align: center; }
        .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
        .button { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        .ticket-info { background: white; padding: 15px; margin: 15px 0; }
        .label { font-weight: bold; color: #666; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>$systemName</h2>
            <p>Ticket Asignado</p>
        </div>
        
        <div class="content">
            <div class="ticket-info">
                <p><span class="label">Ticket:</span> #{$ticket['ticket_number']}</p>
                <p><span class="label">Asunto:</span> {$ticket['subject']}</p>
            </div>
            
            <div class="technician-info">
                <p style="margin-bottom: 10px;">Su ticket ha sido asignado a:</p>
                <h3 style="color: #007bff; margin: 10px 0;">{$technician['full_name']}</h3>
                <p style="color: #666;">{$technician['email']}</p>
            </div>
            
            <p style="text-align: center; margin-top: 20px;">
                <a href="$ticketUrl" class="button">Ver Ticket Completo</a>
            </p>
            
            <p style="color: #666; font-size: 14px; margin-top: 20px;">
                Nuestro equipo está trabajando en su solicitud y le mantendremos informado.
            </p>
        </div>
        
        <div class="footer">
            <p>Este es un mensaje automático del $systemName.</p>
            <p>&copy; 2026 $systemName. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Construir cuerpo del email para resolución
     */
    private function buildResolutionEmailBody($ticket, $resolutionNote) {
        $systemName = $this->settings->get('system_name', 'Sistema de Tickets');
        $ticketUrl = $this->getPublicTicketUrl($ticket);
        
        $resolutionSection = '';
        if ($resolutionNote) {
            $resolutionSection = <<<HTML
            <div style="background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #28a745;">
                <p><strong>Nota de resolución:</strong></p>
                <p>$resolutionNote</p>
            </div>
HTML;
        }
        
        $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #28a745; color: white; padding: 20px; text-align: center; }
        .content { background: #f8f9fa; padding: 20px; margin: 20px 0; }
        .footer { text-align: center; color: #666; font-size: 12px; margin-top: 20px; }
        .button { display: inline-block; padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; }
        .ticket-info { background: white; padding: 15px; margin: 15px 0; }
        .label { font-weight: bold; color: #666; }
        .success-icon { font-size: 48px; color: #28a745; text-align: center; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>$systemName</h2>
            <p>Ticket Resuelto</p>
        </div>
        
        <div class="content">
            <div class="success-icon">✓</div>
            
            <div class="ticket-info">
                <p><span class="label">Ticket:</span> #{$ticket['ticket_number']}</p>
                <p><span class="label">Asunto:</span> {$ticket['subject']}</p>
            </div>
            
            <p style="text-align: center; font-size: 18px; color: #28a745; margin: 20px 0;">
                <strong>Su ticket ha sido resuelto</strong>
            </p>
            
            $resolutionSection
            
            <p style="text-align: center; margin-top: 20px;">
                <a href="$ticketUrl" class="button">Ver Ticket Completo</a>
            </p>
            
            <p style="color: #666; font-size: 14px; margin-top: 20px;">
                Si el problema persiste o tiene alguna pregunta adicional,
                puede responder a este email o crear un nuevo ticket.
            </p>
        </div>
        
        <div class="footer">
            <p>Gracias por usar $systemName.</p>
            <p>&copy; 2026 $systemName. Todos los derechos reservados.</p>
        </div>
    </div>
</body>
</html>
HTML;
        
        return $html;
    }
    
    /**
     * Obtener información del ticket
     */
    private function getTicketInfo($ticketId) {
        try {
            $stmt = $this->db->prepare("
                SELECT t.*, c.name as category_name
                FROM tickets t
                LEFT JOIN categories c ON t.category_id = c.id
                WHERE t.id = :id
            ");
            $stmt->execute([':id' => $ticketId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting ticket info: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener información del comentario
     */
    private function getCommentInfo($commentId) {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, u.full_name as author_name
                FROM comments c
                LEFT JOIN users u ON c.user_id = u.id
                WHERE c.id = :id
            ");
            $stmt->execute([':id' => $commentId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting comment info: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener información del técnico
     */
    private function getTechnicianInfo($technicianId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id, full_name, email
                FROM users
                WHERE id = :id
            ");
            $stmt->execute([':id' => $technicianId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting technician info: " . $e->getMessage());
            return ['full_name' => 'Técnico', 'email' => ''];
        }
    }
    
    /**
     * Verificar si las notificaciones están habilitadas
     */
    private function areNotificationsEnabled() {
        try {
            $setting = $this->settings->get('email_notifications', true);
            // El método get() retorna el valor directamente, no un array
            return $setting === true || $setting === '1' || $setting === 1;
        } catch (Exception $e) {
            error_log("Error checking notifications enabled: " . $e->getMessage());
            return true; // Por defecto habilitadas
        }
    }
    
    /**
     * Obtener cuenta de email por defecto para enviar
     */
    private function getDefaultEmailAccount() {
        try {
            $stmt = $this->db->query("
                SELECT id FROM email_accounts 
                WHERE active = 1 
                ORDER BY id ASC 
                LIMIT 1
            ");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? $result['id'] : null;
        } catch (PDOException $e) {
            error_log("Error getting default email account: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Registrar notificación enviada
     */
    private function logNotification($ticketId, $recipient, $type, $relatedId = null, $details = null) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO email_notifications_log 
                (ticket_id, recipient, notification_type, related_id, details, sent_at)
                VALUES (:ticket_id, :recipient, :type, :related_id, :details, NOW())
            ");
            return $stmt->execute([
                ':ticket_id' => $ticketId,
                ':recipient' => $recipient,
                ':type' => $type,
                ':related_id' => $relatedId,
                ':details' => $details
            ]);
        } catch (PDOException $e) {
            // Si la tabla no existe, solo log el error
            error_log("Error logging notification: " . $e->getMessage());
            return false;
        }
    }
}

// Made with Bob