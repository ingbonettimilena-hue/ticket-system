<?php
/**
 * Clase Ticket
 * 
 * Maneja todas las operaciones relacionadas con tickets
 */

require_once __DIR__ . '/Database.php';

class Ticket {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Crear nuevo ticket
     * 
     * @param array $data Datos del ticket
     * @return int|false ID del ticket creado o false
     */
    public function createTicket($data) {
        try {
            // Validar datos requeridos
            if (empty($data['subject']) || empty($data['description'])) {
                throw new Exception("Faltan datos requeridos");
            }
            
            // Validar que tenga client_id o client_email
            if (empty($data['client_id']) && empty($data['client_email'])) {
                throw new Exception("Debe especificar un cliente");
            }
            
            // Generar número de ticket
            $ticketNumber = $this->generateTicketNumber();
            
            // Generar token de acceso público
            $accessToken = $this->generateAccessToken($data);
            
            $query = "INSERT INTO tickets (
                ticket_number, subject, description, priority, status,
                category_id, client_id, client_email, client_name, assigned_to, due_date,
                email_message_id, email_in_reply_to, email_references, access_token
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $priority = $data['priority'] ?? 'media';
            $status = $data['status'] ?? 'abierto';
            $categoryId = $data['category_id'] ?? null;
            $clientId = $data['client_id'] ?? null;
            $clientEmail = $data['client_email'] ?? null;
            $clientName = $data['client_name'] ?? null;
            $assignedTo = $data['assigned_to'] ?? null;
            $dueDate = $data['due_date'] ?? null;
            $emailMessageId = $data['email_message_id'] ?? null;
            $emailInReplyTo = $data['email_in_reply_to'] ?? null;
            $emailReferences = $data['email_references'] ?? null;
            
            $ticketId = $this->db->insert($query, [
                $ticketNumber,
                $data['subject'],
                $data['description'],
                $priority,
                $status,
                $categoryId,
                $clientId,
                $clientEmail,
                $clientName,
                $assignedTo,
                $dueDate,
                $emailMessageId,
                $emailInReplyTo,
                $emailReferences,
                $accessToken
            ]);
            
            // Registrar en historial
            if ($ticketId) {
                $userId = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
                $this->addHistory($ticketId, $userId, 'created', null, null, null);
                
                // Si se asignó a alguien, registrar
                if ($assignedTo) {
                    $this->addHistory($ticketId, $userId, 'assigned', 'assigned_to', null, $assignedTo);
                }
            }
            
            return $ticketId;
            
        } catch (Exception $e) {
            error_log("Error al crear ticket: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Alias para createTicket (compatibilidad)
     */
    public function create($data) {
        return $this->createTicket($data);
    }
    
    /**
     * Obtener ticket por ID
     * 
     * @param int $id ID del ticket
     * @return array|false Datos del ticket o false
     */
    public function getTicketById($id) {
        $query = "SELECT t.*,
                  c.name as category_name, c.color as category_color,
                  u.full_name as assigned_name, u.email as assigned_email
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  WHERE t.id = ?";
        
        return $this->db->selectOne($query, [$id]);
    }
    
    /**
     * Obtener ticket por número
     * 
     * @param string $ticketNumber Número del ticket
     * @return array|false Datos del ticket o false
     */
    public function getTicketByNumber($ticketNumber) {
        $query = "SELECT t.*,
                  c.name as category_name, c.color as category_color,
                  u.full_name as assigned_name, u.email as assigned_email
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  WHERE t.ticket_number = ?";
        
        return $this->db->selectOne($query, [$ticketNumber]);
    }
    
    /**
     * Obtener todos los tickets con filtros
     * 
     * @param array $filters Filtros opcionales
     * @param int $page Página actual
     * @param int $perPage Registros por página
     * @return array Lista de tickets
     */
    public function getAllTickets($filters = [], $page = 1, $perPage = 20) {
        $where = [];
        $params = [];
        
        if (isset($filters['status'])) {
            $where[] = "t.status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['priority'])) {
            $where[] = "t.priority = ?";
            $params[] = $filters['priority'];
        }
        
        if (isset($filters['category_id'])) {
            $where[] = "t.category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        if (isset($filters['client_email'])) {
            $where[] = "t.client_email = ?";
            $params[] = $filters['client_email'];
        }
        
        if (isset($filters['assigned_to'])) {
            $where[] = "t.assigned_to = ?";
            $params[] = $filters['assigned_to'];
        }
        
        if (isset($filters['search'])) {
            $where[] = "(t.ticket_number LIKE ? OR t.subject LIKE ? OR t.description LIKE ? OR t.client_email LIKE ? OR t.client_name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
        
        $offset = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;
        
        $query = "SELECT t.*,
                  c.name as category_name, c.color as category_color,
                  u.full_name as assigned_name
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  {$whereClause}
                  ORDER BY t.created_at DESC
                  LIMIT ? OFFSET ?";
        
        return $this->db->select($query, $params);
    }
    
    /**
     * Contar tickets con filtros
     * 
     * @param array $filters Filtros opcionales
     * @return int Número de tickets
     */
    public function countTickets($filters = []) {
        $where = [];
        $params = [];
        
        if (isset($filters['status'])) {
            $where[] = "status = ?";
            $params[] = $filters['status'];
        }
        
        if (isset($filters['priority'])) {
            $where[] = "priority = ?";
            $params[] = $filters['priority'];
        }
        
        if (isset($filters['category_id'])) {
            $where[] = "category_id = ?";
            $params[] = $filters['category_id'];
        }
        
        if (isset($filters['client_email'])) {
            $where[] = "client_email = ?";
            $params[] = $filters['client_email'];
        }
        
        if (isset($filters['assigned_to'])) {
            $where[] = "assigned_to = ?";
            $params[] = $filters['assigned_to'];
        }
        
        if (isset($filters['search'])) {
            $where[] = "(ticket_number LIKE ? OR subject LIKE ? OR description LIKE ? OR client_email LIKE ? OR client_name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = !empty($where) ? implode(" AND ", $where) : "";
        
        return $this->db->count("tickets", $whereClause, $params);
    }
    
    /**
     * Actualizar ticket
     * 
     * @param int $id ID del ticket
     * @param array $data Datos a actualizar
     * @param int $userId ID del usuario que realiza la actualización
     * @return bool True si se actualizó correctamente
     */
    public function updateTicket($id, $data, $userId) {
        try {
            // Obtener ticket actual para comparar cambios
            $currentTicket = $this->getTicketById($id);
            if (!$currentTicket) {
                throw new Exception("Ticket no encontrado");
            }
            
            $fields = [];
            $params = [];
            
            // Campos actualizables
            $updatableFields = [
                'subject', 'description', 'priority', 'status', 
                'category_id', 'assigned_to', 'due_date'
            ];
            
            foreach ($updatableFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "{$field} = ?";
                    $params[] = $data[$field];
                    
                    // Registrar cambio en historial
                    if ($currentTicket[$field] != $data[$field]) {
                        $this->addHistory($id, $userId, 'updated', $field, 
                                        $currentTicket[$field], $data[$field]);
                    }
                }
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $params[] = $id;
            $query = "UPDATE tickets SET " . implode(', ', $fields) . " WHERE id = ?";
            
            return $this->db->update($query, $params) > 0;
            
        } catch (Exception $e) {
            error_log("Error al actualizar ticket: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Eliminar ticket
     * 
     * @param int $id ID del ticket
     * @return bool True si se eliminó correctamente
     */
    public function deleteTicket($id) {
        $query = "DELETE FROM tickets WHERE id = ?";
        return $this->db->delete($query, [$id]) > 0;
    }
    
    /**
     * Asignar ticket a técnico
     * 
     * @param int $ticketId ID del ticket
     * @param int $technicianId ID del técnico
     * @param int $userId ID del usuario que realiza la asignación
     * @return bool True si se asignó correctamente
     */
    public function assignTicket($ticketId, $technicianId, $userId) {
        $query = "UPDATE tickets SET assigned_to = ?, status = 'en_proceso' WHERE id = ?";
        $result = $this->db->update($query, [$technicianId, $ticketId]) > 0;
        
        if ($result) {
            $this->addHistory($ticketId, $userId, 'assigned', 'assigned_to', null, $technicianId);
        }
        
        return $result;
    }
    
    /**
     * Cambiar estado del ticket
     * 
     * @param int $ticketId ID del ticket
     * @param string $status Nuevo estado
     * @param int $userId ID del usuario que realiza el cambio
     * @return bool True si se cambió correctamente
     */
    public function changeStatus($ticketId, $status, $userId) {
        $currentTicket = $this->getTicketById($ticketId);
        
        $query = "UPDATE tickets SET status = ? WHERE id = ?";
        $result = $this->db->update($query, [$status, $ticketId]) > 0;
        
        if ($result) {
            $this->addHistory($ticketId, $userId, 'status_changed', 'status', 
                            $currentTicket['status'], $status);
        }
        
        return $result;
    }
    
    /**
     * Agregar comentario al ticket
     *
     * @param int $ticketId ID del ticket
     * @param int|null $userId ID del usuario (null si es desde email)
     * @param string $comment Comentario
     * @param bool $isInternal Si es comentario interno
     * @param bool $isFromEmail Si el comentario viene de un email
     * @param string|null $emailFrom Email del remitente (si es desde email)
     * @param string|null $emailMessageId ID del mensaje de email
     * @return int|false ID del comentario o false
     */
    public function addComment($ticketId, $userId, $comment, $isInternal = false,
                              $isFromEmail = false, $emailFrom = null, $emailMessageId = null) {
        $query = "INSERT INTO comments (ticket_id, user_id, comment, is_internal,
                  is_from_email, email_from, email_message_id)
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $commentId = $this->db->insert($query, [
            $ticketId, $userId, $comment, $isInternal,
            $isFromEmail, $emailFrom, $emailMessageId
        ]);
        
        if ($commentId && $userId) {
            $this->addHistory($ticketId, $userId, 'comment_added', null, null, null);
        }
        
        return $commentId;
    }
    
    /**
     * Obtener comentarios del ticket
     *
     * @param int $ticketId ID del ticket
     * @param bool $includeInternal Incluir comentarios internos
     * @return array Lista de comentarios
     */
    public function getComments($ticketId, $includeInternal = true) {
        $where = "c.ticket_id = ?";
        $params = [$ticketId];
        
        if (!$includeInternal) {
            $where .= " AND c.is_internal = 0";
        }
        
        $query = "SELECT c.*,
                  u.full_name as user_name,
                  u.role as user_role,
                  CASE
                    WHEN c.is_from_email = 1 THEN c.email_from
                    ELSE u.email
                  END as commenter_email
                  FROM comments c
                  LEFT JOIN users u ON c.user_id = u.id
                  WHERE {$where}
                  ORDER BY c.created_at ASC";
        
        return $this->db->select($query, $params);
    }
    
    /**
     * Agregar archivo adjunto
     * 
     * @param array $data Datos del archivo
     * @return int|false ID del adjunto o false
     */
    public function addAttachment($data) {
        $query = "INSERT INTO attachments (
            ticket_id, comment_id, filename, original_filename, 
            file_path, file_size, mime_type, uploaded_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        return $this->db->insert($query, [
            $data['ticket_id'],
            $data['comment_id'] ?? null,
            $data['filename'],
            $data['original_filename'],
            $data['file_path'],
            $data['file_size'],
            $data['mime_type'],
            $data['uploaded_by']
        ]);
    }
    
    /**
     * Obtener archivos adjuntos del ticket
     * 
     * @param int $ticketId ID del ticket
     * @return array Lista de archivos
     */
    public function getAttachments($ticketId) {
        $query = "SELECT a.*, u.full_name as uploaded_by_name
                  FROM attachments a
                  LEFT JOIN users u ON a.uploaded_by = u.id
                  WHERE a.ticket_id = ?
                  ORDER BY a.uploaded_at DESC";
        
        return $this->db->select($query, [$ticketId]);
    }
    
    /**
     * Obtener historial del ticket
     * 
     * @param int $ticketId ID del ticket
     * @return array Lista de cambios
     */
    public function getHistory($ticketId) {
        $query = "SELECT h.*, u.full_name as user_name
                  FROM ticket_history h
                  LEFT JOIN users u ON h.user_id = u.id
                  WHERE h.ticket_id = ?
                  ORDER BY h.created_at DESC";
        
        return $this->db->select($query, [$ticketId]);
    }
    
    /**
     * Agregar entrada al historial
     * 
     * @param int $ticketId ID del ticket
     * @param int $userId ID del usuario
     * @param string $action Acción realizada
     * @param string $fieldName Nombre del campo modificado
     * @param string $oldValue Valor anterior
     * @param string $newValue Valor nuevo
     * @return int|false ID del historial o false
     */
    private function addHistory($ticketId, $userId, $action, $fieldName = null, 
                                $oldValue = null, $newValue = null) {
        $query = "INSERT INTO ticket_history (
            ticket_id, user_id, action, field_name, old_value, new_value
        ) VALUES (?, ?, ?, ?, ?, ?)";
        
        return $this->db->insert($query, [
            $ticketId, $userId, $action, $fieldName, $oldValue, $newValue
        ]);
    }
    
    /**
     * Generar número de ticket único
     * 
     * @return string Número de ticket
     */
    private function generateTicketNumber() {
        $prefix = $this->db->getSetting('ticket_prefix') ?? 'TKT';
        $datePart = date('Ymd');
        
        // Obtener último número del día
        $query = "SELECT ticket_number FROM tickets 
                  WHERE ticket_number LIKE ? 
                  ORDER BY id DESC LIMIT 1";
        
        $lastTicket = $this->db->selectOne($query, [$prefix . '-' . $datePart . '-%']);
        
        if ($lastTicket) {
            $lastNumber = (int) substr($lastTicket['ticket_number'], -4);
            $sequence = $lastNumber + 1;
        } else {
            $sequence = 1;
        }
        
        return sprintf("%s-%s-%04d", $prefix, $datePart, $sequence);
    }
    
    /**
     * Generar token de acceso público único
     *
     * @param array $data Datos del ticket
     * @return string Token único
     */
    private function generateAccessToken($data) {
        $uniqueString = implode('|', [
            $data['subject'] ?? '',
            $data['client_email'] ?? '',
            microtime(true),
            rand(1000, 9999)
        ]);
        
        return hash('sha256', $uniqueString);
    }
    
    /**
     * Obtener estadísticas de tickets
     * 
     * @return array Estadísticas
     */
    public function getStatistics() {
        $stats = [];
        
        // Total de tickets
        $stats['total'] = $this->db->count('tickets');
        
        // Por estado
        $query = "SELECT status, COUNT(*) as count FROM tickets GROUP BY status";
        $statusCounts = $this->db->select($query);
        foreach ($statusCounts as $row) {
            $stats['by_status'][$row['status']] = $row['count'];
        }
        
        // Por prioridad
        $query = "SELECT priority, COUNT(*) as count FROM tickets GROUP BY priority";
        $priorityCounts = $this->db->select($query);
        foreach ($priorityCounts as $row) {
            $stats['by_priority'][$row['priority']] = $row['count'];
        }
        
        // Por categoría
        $query = "SELECT c.name, COUNT(t.id) as count 
                  FROM categories c
                  LEFT JOIN tickets t ON c.id = t.category_id
                  GROUP BY c.id, c.name";
        $categoryCounts = $this->db->select($query);
        foreach ($categoryCounts as $row) {
            $stats['by_category'][$row['name']] = $row['count'];
        }
        
        // Tiempo promedio de resolución (en horas)
        $query = "SELECT AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours
                  FROM tickets WHERE resolved_at IS NOT NULL";
        $avgTime = $this->db->selectOne($query);
        $stats['avg_resolution_hours'] = round($avgTime['avg_hours'] ?? 0, 2);
        
        return $stats;
    }
    
    /**
     * Obtener tickets recientes
     * 
     * @param int $limit Límite de resultados
     * @return array Lista de tickets
     */
    public function getRecentTickets($limit = 10) {
        $query = "SELECT t.*,
                  c.name as category_name,
                  u.full_name as assigned_name
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  ORDER BY t.created_at DESC
                  LIMIT ?";
        
        return $this->db->select($query, [$limit]);
    }
    
    /**
     * Buscar ticket por email_message_id
     *
     * @param string $messageId ID del mensaje de email
     * @return array|false Datos del ticket o false
     */
    public function getTicketByEmailMessageId($messageId) {
        $query = "SELECT t.*,
                  c.name as category_name, c.color as category_color,
                  u.full_name as assigned_name, u.email as assigned_email
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  WHERE t.email_message_id = ?";
        
        return $this->db->selectOne($query, [$messageId]);
    }
    
    /**
     * Buscar ticket por referencias de email (para respuestas)
     *
     * @param string $inReplyTo In-Reply-To header
     * @param string $references References header
     * @return array|false Datos del ticket o false
     */
    public function getTicketByEmailReferences($inReplyTo, $references = null) {
        // Primero buscar por In-Reply-To
        if ($inReplyTo) {
            $ticket = $this->getTicketByEmailMessageId($inReplyTo);
            if ($ticket) {
                return $ticket;
            }
        }
        
        // Si no se encuentra, buscar en las referencias
        if ($references) {
            $query = "SELECT t.*,
                      c.name as category_name, c.color as category_color,
                      u.full_name as assigned_name, u.email as assigned_email
                      FROM tickets t
                      LEFT JOIN categories c ON t.category_id = c.id
                      LEFT JOIN users u ON t.assigned_to = u.id
                      WHERE t.email_message_id IN (?)
                      OR t.email_references LIKE ?
                      LIMIT 1";
            
            return $this->db->selectOne($query, [$references, '%' . $inReplyTo . '%']);
        }
        
        return false;
    }
    
    /**
     * Obtener tickets por email del cliente
     *
     * @param string $clientEmail Email del cliente
     * @param int $limit Límite de resultados
     * @return array Lista de tickets
     */
    public function getTicketsByClientEmail($clientEmail, $limit = 50) {
        $query = "SELECT t.*,
                  c.name as category_name, c.color as category_color,
                  u.full_name as assigned_name
                  FROM tickets t
                  LEFT JOIN categories c ON t.category_id = c.id
                  LEFT JOIN users u ON t.assigned_to = u.id
                  WHERE t.client_email = ?
                  ORDER BY t.created_at DESC
                  LIMIT ?";
        
        return $this->db->select($query, [$clientEmail, $limit]);
    }
    
    /**
     * Crear ticket desde email
     *
     * @param array $emailData Datos del email
     * @return int|false ID del ticket creado o false
     */
    public function createTicketFromEmail($emailData) {
        $ticketData = [
            'subject' => $emailData['subject'],
            'description' => $emailData['body'],
            'client_email' => $emailData['from_email'],
            'client_name' => $emailData['from_name'] ?? null,
            'priority' => $emailData['priority'] ?? 'media',
            'category_id' => $emailData['category_id'] ?? null,
            'assigned_to' => $emailData['assigned_to'] ?? null,
            'email_message_id' => $emailData['message_id'],
            'email_in_reply_to' => $emailData['in_reply_to'] ?? null,
            'email_references' => $emailData['references'] ?? null
        ];
        
        return $this->createTicket($ticketData);
    }
    
    /**
     * Agregar respuesta de email a ticket existente
     *
     * @param int $ticketId ID del ticket
     * @param array $emailData Datos del email
     * @return int|false ID del comentario o false
     */
    public function addEmailReplyToTicket($ticketId, $emailData) {
        return $this->addComment(
            $ticketId,
            null, // Sin user_id porque viene de email
            $emailData['body'],
            false, // No es interno
            true, // Es desde email
            $emailData['from_email'],
            $emailData['message_id']
        );
    }
}

// Made with Bob