<?php
/**
 * Clase EmailFilter
 * Maneja el filtrado de emails para evitar crear tickets desde spam, promociones, etc.
 */

require_once __DIR__ . '/Database.php';

class EmailFilter {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Verificar si un email debe ser filtrado
     * 
     * @param array $emailData Datos del email (from_email, subject, body)
     * @param int $accountId ID de la cuenta de email
     * @return array ['should_filter' => bool, 'reason' => string, 'filter_id' => int|null, 'action' => string]
     */
    public function shouldFilterEmail($emailData, $accountId) {
        $fromEmail = strtolower($emailData['from_email'] ?? '');
        $subject = $emailData['subject'] ?? '';
        $body = $emailData['body'] ?? '';
        
        // Obtener todos los filtros activos ordenados por prioridad
        $filters = $this->getActiveFilters();
        
        foreach ($filters as $filter) {
            $result = $this->evaluateFilter($filter, $fromEmail, $subject, $body);
            
            if ($result['matches']) {
                // Si es whitelist (allow), permitir inmediatamente
                if ($filter['action'] === 'allow') {
                    return [
                        'should_filter' => false,
                        'reason' => 'Permitido por whitelist: ' . $filter['name'],
                        'filter_id' => $filter['id'],
                        'action' => 'allow'
                    ];
                }
                
                // Si es block o mark_spam, filtrar
                return [
                    'should_filter' => true,
                    'reason' => $filter['name'] . ': ' . $filter['filter_value'],
                    'filter_id' => $filter['id'],
                    'action' => $filter['action']
                ];
            }
        }
        
        // No coincide con ningún filtro, permitir
        return [
            'should_filter' => false,
            'reason' => 'No coincide con ningún filtro',
            'filter_id' => null,
            'action' => 'allow'
        ];
    }
    
    /**
     * Evaluar un filtro específico contra los datos del email
     */
    private function evaluateFilter($filter, $fromEmail, $subject, $body) {
        $filterValue = $filter['case_sensitive'] ? $filter['filter_value'] : strtolower($filter['filter_value']);
        
        switch ($filter['filter_type']) {
            case 'sender_email':
                // Verificar si el email del remitente contiene el valor del filtro
                $emailToCheck = $filter['case_sensitive'] ? $fromEmail : strtolower($fromEmail);
                return ['matches' => strpos($emailToCheck, $filterValue) !== false];
                
            case 'sender_domain':
                // Extraer dominio del email
                $domain = substr(strrchr($fromEmail, "@"), 1);
                $domainToCheck = $filter['case_sensitive'] ? $domain : strtolower($domain);
                return ['matches' => $domainToCheck === $filterValue || strpos($domainToCheck, $filterValue) !== false];
                
            case 'subject_keyword':
                // Buscar palabra clave en el asunto
                $subjectToCheck = $filter['case_sensitive'] ? $subject : strtolower($subject);
                return ['matches' => strpos($subjectToCheck, $filterValue) !== false];
                
            case 'body_keyword':
                // Buscar palabra clave en el cuerpo
                $bodyToCheck = $filter['case_sensitive'] ? $body : strtolower($body);
                return ['matches' => strpos($bodyToCheck, $filterValue) !== false];
                
            case 'sender_blacklist':
                // Lista negra exacta
                return ['matches' => $fromEmail === strtolower($filterValue)];
                
            case 'sender_whitelist':
                // Lista blanca exacta
                return ['matches' => $fromEmail === strtolower($filterValue)];
                
            default:
                return ['matches' => false];
        }
    }
    
    /**
     * Obtener todos los filtros activos ordenados por prioridad
     */
    private function getActiveFilters() {
        try {
            $stmt = $this->db->prepare("
                SELECT * FROM email_filters 
                WHERE active = 1 
                ORDER BY priority DESC, id ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting email filters: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Registrar un email filtrado
     */
    public function logFilteredEmail($accountId, $messageId, $fromEmail, $subject, $filterId, $reason, $action) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO filtered_emails 
                (email_account_id, message_id, from_email, subject, filter_id, filter_reason, action_taken)
                VALUES (:account_id, :message_id, :from_email, :subject, :filter_id, :reason, :action)
            ");
            
            return $stmt->execute([
                ':account_id' => $accountId,
                ':message_id' => $messageId,
                ':from_email' => $fromEmail,
                ':subject' => $subject,
                ':filter_id' => $filterId,
                ':reason' => $reason,
                ':action' => $action
            ]);
        } catch (PDOException $e) {
            error_log("Error logging filtered email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todos los filtros
     */
    public function getAllFilters() {
        try {
            $stmt = $this->db->query("
                SELECT * FROM email_filters 
                ORDER BY priority DESC, name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting all filters: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Crear un nuevo filtro
     */
    public function createFilter($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO email_filters 
                (name, filter_type, filter_value, action, priority, active, case_sensitive, notes)
                VALUES (:name, :filter_type, :filter_value, :action, :priority, :active, :case_sensitive, :notes)
            ");
            
            return $stmt->execute([
                ':name' => $data['name'],
                ':filter_type' => $data['filter_type'],
                ':filter_value' => $data['filter_value'],
                ':action' => $data['action'] ?? 'block',
                ':priority' => $data['priority'] ?? 0,
                ':active' => $data['active'] ?? 1,
                ':case_sensitive' => $data['case_sensitive'] ?? 0,
                ':notes' => $data['notes'] ?? null
            ]);
        } catch (PDOException $e) {
            error_log("Error creating filter: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar un filtro
     */
    public function updateFilter($id, $data) {
        try {
            $stmt = $this->db->prepare("
                UPDATE email_filters 
                SET name = :name,
                    filter_type = :filter_type,
                    filter_value = :filter_value,
                    action = :action,
                    priority = :priority,
                    active = :active,
                    case_sensitive = :case_sensitive,
                    notes = :notes
                WHERE id = :id
            ");
            
            return $stmt->execute([
                ':id' => $id,
                ':name' => $data['name'],
                ':filter_type' => $data['filter_type'],
                ':filter_value' => $data['filter_value'],
                ':action' => $data['action'],
                ':priority' => $data['priority'],
                ':active' => $data['active'],
                ':case_sensitive' => $data['case_sensitive'],
                ':notes' => $data['notes'] ?? null
            ]);
        } catch (PDOException $e) {
            error_log("Error updating filter: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Eliminar un filtro
     */
    public function deleteFilter($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM email_filters WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error deleting filter: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener estadísticas de filtrado
     */
    public function getFilterStats($days = 30) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    ef.id,
                    ef.name,
                    ef.filter_type,
                    ef.action,
                    COUNT(fe.id) as emails_filtered,
                    MAX(fe.filtered_at) as last_filtered
                FROM email_filters ef
                LEFT JOIN filtered_emails fe ON ef.id = fe.filter_id 
                    AND fe.filtered_at >= DATE_SUB(NOW(), INTERVAL :days DAY)
                WHERE ef.active = 1
                GROUP BY ef.id, ef.name, ef.filter_type, ef.action
                ORDER BY emails_filtered DESC
            ");
            $stmt->execute([':days' => $days]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting filter stats: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener emails filtrados recientes
     */
    public function getRecentFilteredEmails($limit = 50) {
        try {
            $stmt = $this->db->prepare("
                SELECT 
                    fe.*,
                    ef.name as filter_name,
                    ea.name as account_name
                FROM filtered_emails fe
                LEFT JOIN email_filters ef ON fe.filter_id = ef.id
                LEFT JOIN email_accounts ea ON fe.email_account_id = ea.id
                ORDER BY fe.filtered_at DESC
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting filtered emails: " . $e->getMessage());
            return [];
        }
    }
}

// Made with Bob