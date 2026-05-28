<?php
/**
 * Clase Notification
 * 
 * Maneja el sistema de notificaciones del sistema
 */

require_once __DIR__ . '/Database.php';

class Notification {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Crear notificación
     * 
     * @param int $userId ID del usuario destinatario
     * @param int $ticketId ID del ticket relacionado
     * @param string $type Tipo de notificación
     * @param string $message Mensaje de la notificación
     * @return int|false ID de la notificación o false
     */
    public function create($userId, $ticketId, $type, $message) {
        $query = "INSERT INTO notifications (user_id, ticket_id, type, message) 
                  VALUES (?, ?, ?, ?)";
        
        return $this->db->insert($query, [$userId, $ticketId, $type, $message]);
    }
    
    /**
     * Obtener notificaciones de un usuario
     * 
     * @param int $userId ID del usuario
     * @param bool $unreadOnly Solo no leídas
     * @param int $limit Límite de resultados
     * @return array Lista de notificaciones
     */
    public function getUserNotifications($userId, $unreadOnly = false, $limit = 50) {
        $where = "n.user_id = ?";
        $params = [$userId];
        
        if ($unreadOnly) {
            $where .= " AND n.is_read = 0";
        }
        
        $query = "SELECT n.*, t.ticket_number, t.subject as ticket_subject
                  FROM notifications n
                  LEFT JOIN tickets t ON n.ticket_id = t.id
                  WHERE {$where}
                  ORDER BY n.created_at DESC
                  LIMIT ?";
        
        $params[] = $limit;
        
        return $this->db->select($query, $params);
    }
    
    /**
     * Contar notificaciones no leídas
     * 
     * @param int $userId ID del usuario
     * @return int Número de notificaciones no leídas
     */
    public function countUnread($userId) {
        return $this->db->count('notifications', 'user_id = ? AND is_read = 0', [$userId]);
    }
    
    /**
     * Marcar notificación como leída
     * 
     * @param int $notificationId ID de la notificación
     * @return bool True si se marcó correctamente
     */
    public function markAsRead($notificationId) {
        $query = "UPDATE notifications SET is_read = 1 WHERE id = ?";
        return $this->db->update($query, [$notificationId]) > 0;
    }
    
    /**
     * Marcar todas las notificaciones de un usuario como leídas
     * 
     * @param int $userId ID del usuario
     * @return bool True si se marcaron correctamente
     */
    public function markAllAsRead($userId) {
        $query = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
        return $this->db->update($query, [$userId]) >= 0;
    }
    
    /**
     * Eliminar notificación
     * 
     * @param int $notificationId ID de la notificación
     * @return bool True si se eliminó correctamente
     */
    public function delete($notificationId) {
        $query = "DELETE FROM notifications WHERE id = ?";
        return $this->db->delete($query, [$notificationId]) > 0;
    }
    
    /**
     * Notificar nuevo ticket
     * 
     * @param int $ticketId ID del ticket
     * @param int $clientId ID del cliente
     * @param int $assignedTo ID del técnico asignado (opcional)
     */
    public function notifyNewTicket($ticketId, $clientId, $assignedTo = null) {
        // Obtener datos del ticket
        $ticket = $this->db->selectOne("SELECT ticket_number, subject FROM tickets WHERE id = ?", [$ticketId]);
        
        if (!$ticket) return;
        
        // Notificar al cliente
        $this->create(
            $clientId,
            $ticketId,
            'ticket_created',
            "Su ticket #{$ticket['ticket_number']} ha sido creado: {$ticket['subject']}"
        );
        
        // Notificar al técnico asignado
        if ($assignedTo) {
            $this->create(
                $assignedTo,
                $ticketId,
                'ticket_assigned',
                "Se le ha asignado el ticket #{$ticket['ticket_number']}: {$ticket['subject']}"
            );
        }
        
        // Notificar a supervisores y admins
        $supervisors = $this->db->select(
            "SELECT id FROM users WHERE role IN ('admin', 'supervisor') AND active = 1"
        );
        
        foreach ($supervisors as $supervisor) {
            if ($supervisor['id'] != $clientId && $supervisor['id'] != $assignedTo) {
                $this->create(
                    $supervisor['id'],
                    $ticketId,
                    'ticket_created',
                    "Nuevo ticket creado #{$ticket['ticket_number']}: {$ticket['subject']}"
                );
            }
        }
    }
    
    /**
     * Notificar cambio de estado
     * 
     * @param int $ticketId ID del ticket
     * @param string $oldStatus Estado anterior
     * @param string $newStatus Nuevo estado
     */
    public function notifyStatusChange($ticketId, $oldStatus, $newStatus) {
        // Obtener datos del ticket
        $ticket = $this->db->selectOne(
            "SELECT ticket_number, subject, client_id, assigned_to FROM tickets WHERE id = ?",
            [$ticketId]
        );
        
        if (!$ticket) return;
        
        $message = "El ticket #{$ticket['ticket_number']} cambió de estado: {$oldStatus} → {$newStatus}";
        
        // Notificar al cliente
        $this->create($ticket['client_id'], $ticketId, 'status_changed', $message);
        
        // Notificar al técnico asignado
        if ($ticket['assigned_to']) {
            $this->create($ticket['assigned_to'], $ticketId, 'status_changed', $message);
        }
    }
    
    /**
     * Notificar nuevo comentario
     * 
     * @param int $ticketId ID del ticket
     * @param int $commentAuthorId ID del autor del comentario
     * @param bool $isInternal Si es comentario interno
     */
    public function notifyNewComment($ticketId, $commentAuthorId, $isInternal = false) {
        // Obtener datos del ticket
        $ticket = $this->db->selectOne(
            "SELECT ticket_number, subject, client_id, assigned_to FROM tickets WHERE id = ?",
            [$ticketId]
        );
        
        if (!$ticket) return;
        
        $message = "Nuevo comentario en el ticket #{$ticket['ticket_number']}";
        
        // Notificar al cliente (solo si no es comentario interno)
        if (!$isInternal && $ticket['client_id'] != $commentAuthorId) {
            $this->create($ticket['client_id'], $ticketId, 'new_comment', $message);
        }
        
        // Notificar al técnico asignado
        if ($ticket['assigned_to'] && $ticket['assigned_to'] != $commentAuthorId) {
            $this->create($ticket['assigned_to'], $ticketId, 'new_comment', $message);
        }
    }
    
    /**
     * Notificar asignación de ticket
     * 
     * @param int $ticketId ID del ticket
     * @param int $technicianId ID del técnico
     */
    public function notifyAssignment($ticketId, $technicianId) {
        // Obtener datos del ticket
        $ticket = $this->db->selectOne(
            "SELECT ticket_number, subject, client_id FROM tickets WHERE id = ?",
            [$ticketId]
        );
        
        if (!$ticket) return;
        
        // Notificar al técnico
        $this->create(
            $technicianId,
            $ticketId,
            'ticket_assigned',
            "Se le ha asignado el ticket #{$ticket['ticket_number']}: {$ticket['subject']}"
        );
        
        // Notificar al cliente
        $this->create(
            $ticket['client_id'],
            $ticketId,
            'ticket_assigned',
            "Su ticket #{$ticket['ticket_number']} ha sido asignado a un técnico"
        );
    }
    
    /**
     * Limpiar notificaciones antiguas
     * 
     * @param int $days Días de antigüedad
     * @return int Número de notificaciones eliminadas
     */
    public function cleanOldNotifications($days = 30) {
        $query = "DELETE FROM notifications 
                  WHERE is_read = 1 
                  AND created_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        
        return $this->db->delete($query, [$days]);
    }
}

// Made with Bob