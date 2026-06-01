<?php
/**
 * Clase Client
 * Gestiona los clientes del sistema
 */

class Client {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Crear nuevo cliente
     */
    public function create($data) {
        try {
            // Verificar si el email ya existe
            if ($this->getByEmail($data['email'])) {
                throw new Exception('El email ya está registrado');
            }
            
            $stmt = $this->db->prepare("
                INSERT INTO clients (
                    email, full_name, company, phone, address, notes, active, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $data['email'],
                $data['full_name'],
                $data['company'] ?? null,
                $data['phone'] ?? null,
                $data['address'] ?? null,
                $data['notes'] ?? null,
                $data['active'] ?? 1,
                getCurrentUserId()
            ]);
            
            return $result ? $this->db->lastInsertId() : false;
        } catch (PDOException $e) {
            error_log("Error creating client: " . $e->getMessage());
            throw new Exception("Error al crear el cliente");
        }
    }
    
    /**
     * Obtener cliente por ID
     */
    public function getById($id) {
        try {
            $stmt = $this->db->prepare("
                SELECT c.*, 
                       u.full_name as created_by_name,
                       COUNT(DISTINCT t.id) as total_tickets,
                       COUNT(DISTINCT CASE WHEN t.status = 'abierto' THEN t.id END) as open_tickets
                FROM clients c
                LEFT JOIN users u ON c.created_by = u.id
                LEFT JOIN tickets t ON c.id = t.client_id
                WHERE c.id = ?
                GROUP BY c.id
            ");
            
            $stmt->execute([$id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting client: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cliente por email
     */
    public function getByEmail($email) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM clients WHERE email = ?");
            $stmt->execute([$email]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting client by email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todos los clientes
     */
    public function getAll($filters = [], $page = 1, $perPage = 20) {
        try {
            $where = ['1=1'];
            $params = [];
            
            // Filtro por búsqueda
            if (!empty($filters['search'])) {
                $where[] = "(c.full_name LIKE ? OR c.email LIKE ? OR c.company LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            // Filtro por estado
            if (isset($filters['active'])) {
                $where[] = "c.active = ?";
                $params[] = $filters['active'];
            }
            
            $whereClause = implode(' AND ', $where);
            $offset = ($page - 1) * $perPage;
            
            $sql = "
                SELECT c.*, 
                       COUNT(DISTINCT t.id) as total_tickets,
                       COUNT(DISTINCT CASE WHEN t.status IN ('abierto', 'en_proceso') THEN t.id END) as open_tickets,
                       MAX(t.created_at) as last_ticket_date
                FROM clients c
                LEFT JOIN tickets t ON c.id = t.client_id
                WHERE $whereClause
                GROUP BY c.id
                ORDER BY c.created_at DESC
                LIMIT ? OFFSET ?
            ";
            
            $params[] = $perPage;
            $params[] = $offset;
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting clients: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Contar clientes
     */
    public function count($filters = []) {
        try {
            $where = ['1=1'];
            $params = [];
            
            if (!empty($filters['search'])) {
                $where[] = "(full_name LIKE ? OR email LIKE ? OR company LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }
            
            if (isset($filters['active'])) {
                $where[] = "active = ?";
                $params[] = $filters['active'];
            }
            
            $whereClause = implode(' AND ', $where);
            
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM clients WHERE $whereClause");
            $stmt->execute($params);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            return $result['total'];
        } catch (PDOException $e) {
            error_log("Error counting clients: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Actualizar cliente
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [];
            
            $allowedFields = ['full_name', 'company', 'phone', 'address', 'notes', 'active'];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            // No permitir cambiar email si ya existe otro cliente con ese email
            if (isset($data['email'])) {
                $existing = $this->getByEmail($data['email']);
                if ($existing && $existing['id'] != $id) {
                    throw new Exception('El email ya está registrado por otro cliente');
                }
                $fields[] = "email = ?";
                $params[] = $data['email'];
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $params[] = $id;
            
            $sql = "UPDATE clients SET " . implode(', ', $fields) . " WHERE id = ?";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error updating client: " . $e->getMessage());
            throw new Exception("Error al actualizar el cliente");
        }
    }
    
    /**
     * Eliminar cliente (soft delete)
     */
    public function delete($id) {
        try {
            // Verificar si tiene tickets
            $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM tickets WHERE client_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result['total'] > 0) {
                // Solo desactivar si tiene tickets
                return $this->update($id, ['active' => 0]);
            } else {
                // Eliminar completamente si no tiene tickets
                $stmt = $this->db->prepare("DELETE FROM clients WHERE id = ?");
                return $stmt->execute([$id]);
            }
        } catch (PDOException $e) {
            error_log("Error deleting client: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener o crear cliente por email
     */
    public function getOrCreate($email, $name = null) {
        $client = $this->getByEmail($email);
        
        if ($client) {
            return $client;
        }
        
        // Crear nuevo cliente
        $data = [
            'email' => $email,
            'full_name' => $name ?? $email,
            'active' => 1
        ];
        
        $id = $this->create($data);
        return $id ? $this->getById($id) : false;
    }
    
    /**
     * Obtener tickets del cliente
     */
    public function getTickets($clientId, $page = 1, $perPage = 10) {
        try {
            $offset = ($page - 1) * $perPage;
            
            $stmt = $this->db->prepare("
                SELECT t.*, 
                       c.name as category_name,
                       u.full_name as assigned_name
                FROM tickets t
                LEFT JOIN categories c ON t.category_id = c.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE t.client_id = ?
                ORDER BY t.created_at DESC
                LIMIT ? OFFSET ?
            ");
            
            $stmt->execute([$clientId, $perPage, $offset]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error getting client tickets: " . $e->getMessage());
            return [];
        }
    }
}

// Made with Bob
