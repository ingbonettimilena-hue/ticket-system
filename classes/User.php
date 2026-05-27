<?php
/**
 * Clase User
 * 
 * Maneja la autenticación y gestión de usuarios
 */

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/../config/settings.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Autenticar usuario
     * 
     * @param string $username Usuario o email
     * @param string $password Contraseña
     * @return array|false Datos del usuario o false si falla
     */
    public function authenticate($username, $password) {
        $query = "SELECT * FROM users WHERE (username = ? OR email = ?) AND active = 1";
        $user = $this->db->selectOne($query, [$username, $username]);
        
        if ($user && password_verify($password, $user['password'])) {
            // Actualizar último login
            $this->updateLastLogin($user['id']);
            
            // Iniciar sesión
            $this->startSession($user);
            
            return $user;
        }
        
        return false;
    }
    
    /**
     * Iniciar sesión de usuario
     * 
     * @param array $user Datos del usuario
     */
    private function startSession($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['last_activity'] = time();
        
        // Generar token CSRF
        generateCSRFToken();
    }
    
    /**
     * Cerrar sesión
     */
    public function logout() {
        session_unset();
        session_destroy();
    }
    
    /**
     * Verificar si el usuario está autenticado
     * 
     * @return bool True si está autenticado
     */
    public function isAuthenticated() {
        return isAuthenticated();
    }
    
    /**
     * Obtener usuario actual
     * 
     * @return array|null Datos del usuario o null
     */
    public function getCurrentUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        return $this->getUserById($_SESSION['user_id']);
    }
    
    /**
     * Obtener usuario por ID
     * 
     * @param int $id ID del usuario
     * @return array|false Datos del usuario o false
     */
    public function getUserById($id) {
        $query = "SELECT id, username, email, full_name, role, active, created_at, last_login 
                  FROM users WHERE id = ?";
        return $this->db->selectOne($query, [$id]);
    }
    
    /**
     * Obtener usuario por email
     * 
     * @param string $email Email del usuario
     * @return array|false Datos del usuario o false
     */
    public function getUserByEmail($email) {
        $query = "SELECT * FROM users WHERE email = ?";
        return $this->db->selectOne($query, [$email]);
    }
    
    /**
     * Obtener usuario por username
     * 
     * @param string $username Username del usuario
     * @return array|false Datos del usuario o false
     */
    public function getUserByUsername($username) {
        $query = "SELECT * FROM users WHERE username = ?";
        return $this->db->selectOne($query, [$username]);
    }
    
    /**
     * Crear nuevo usuario
     * 
     * @param array $data Datos del usuario
     * @return int|false ID del usuario creado o false
     */
    public function createUser($data) {
        // Validar datos requeridos
        if (empty($data['username']) || empty($data['email']) || 
            empty($data['password']) || empty($data['full_name'])) {
            return false;
        }
        
        // Verificar si el username ya existe
        if ($this->getUserByUsername($data['username'])) {
            throw new Exception("El nombre de usuario ya existe");
        }
        
        // Verificar si el email ya existe
        if ($this->getUserByEmail($data['email'])) {
            throw new Exception("El email ya está registrado");
        }
        
        // Hash de la contraseña
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, email, password, full_name, role, active) 
                  VALUES (?, ?, ?, ?, ?, ?)";
        
        $role = $data['role'] ?? 'cliente';
        $active = $data['active'] ?? true;
        
        return $this->db->insert($query, [
            $data['username'],
            $data['email'],
            $hashedPassword,
            $data['full_name'],
            $role,
            $active
        ]);
    }
    
    /**
     * Actualizar usuario
     * 
     * @param int $id ID del usuario
     * @param array $data Datos a actualizar
     * @return bool True si se actualizó correctamente
     */
    public function updateUser($id, $data) {
        $fields = [];
        $params = [];
        
        if (isset($data['username'])) {
            // Verificar que el username no esté en uso por otro usuario
            $existing = $this->getUserByUsername($data['username']);
            if ($existing && $existing['id'] != $id) {
                throw new Exception("El nombre de usuario ya existe");
            }
            $fields[] = "username = ?";
            $params[] = $data['username'];
        }
        
        if (isset($data['email'])) {
            // Verificar que el email no esté en uso por otro usuario
            $existing = $this->getUserByEmail($data['email']);
            if ($existing && $existing['id'] != $id) {
                throw new Exception("El email ya está registrado");
            }
            $fields[] = "email = ?";
            $params[] = $data['email'];
        }
        
        if (isset($data['full_name'])) {
            $fields[] = "full_name = ?";
            $params[] = $data['full_name'];
        }
        
        if (isset($data['role'])) {
            $fields[] = "role = ?";
            $params[] = $data['role'];
        }
        
        if (isset($data['active'])) {
            $fields[] = "active = ?";
            $params[] = $data['active'];
        }
        
        if (isset($data['password'])) {
            $fields[] = "password = ?";
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        if (empty($fields)) {
            return false;
        }
        
        $params[] = $id;
        $query = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = ?";
        
        return $this->db->update($query, $params) > 0;
    }
    
    /**
     * Eliminar usuario (desactivar)
     * 
     * @param int $id ID del usuario
     * @return bool True si se eliminó correctamente
     */
    public function deleteUser($id) {
        $query = "UPDATE users SET active = 0 WHERE id = ?";
        return $this->db->update($query, [$id]) > 0;
    }
    
    /**
     * Activar usuario
     * 
     * @param int $id ID del usuario
     * @return bool True si se activó correctamente
     */
    public function activateUser($id) {
        $query = "UPDATE users SET active = 1 WHERE id = ?";
        return $this->db->update($query, [$id]) > 0;
    }
    
    /**
     * Cambiar contraseña
     * 
     * @param int $id ID del usuario
     * @param string $oldPassword Contraseña actual
     * @param string $newPassword Nueva contraseña
     * @return bool True si se cambió correctamente
     */
    public function changePassword($id, $oldPassword, $newPassword) {
        $user = $this->db->selectOne("SELECT password FROM users WHERE id = ?", [$id]);
        
        if (!$user || !password_verify($oldPassword, $user['password'])) {
            throw new Exception("La contraseña actual es incorrecta");
        }
        
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ? WHERE id = ?";
        
        return $this->db->update($query, [$hashedPassword, $id]) > 0;
    }
    
    /**
     * Resetear contraseña
     * 
     * @param int $id ID del usuario
     * @param string $newPassword Nueva contraseña
     * @return bool True si se reseteó correctamente
     */
    public function resetPassword($id, $newPassword) {
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        $query = "UPDATE users SET password = ?, reset_token = NULL, reset_token_expires = NULL WHERE id = ?";
        
        return $this->db->update($query, [$hashedPassword, $id]) > 0;
    }
    
    /**
     * Generar token de reseteo de contraseña
     * 
     * @param string $email Email del usuario
     * @return string|false Token generado o false
     */
    public function generateResetToken($email) {
        $user = $this->getUserByEmail($email);
        
        if (!$user) {
            return false;
        }
        
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $query = "UPDATE users SET reset_token = ?, reset_token_expires = ? WHERE id = ?";
        $this->db->update($query, [$token, $expires, $user['id']]);
        
        return $token;
    }
    
    /**
     * Verificar token de reseteo
     * 
     * @param string $token Token a verificar
     * @return array|false Datos del usuario o false
     */
    public function verifyResetToken($token) {
        $query = "SELECT * FROM users WHERE reset_token = ? AND reset_token_expires > NOW()";
        return $this->db->selectOne($query, [$token]);
    }
    
    /**
     * Actualizar último login
     * 
     * @param int $id ID del usuario
     */
    private function updateLastLogin($id) {
        $query = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $this->db->update($query, [$id]);
    }
    
    /**
     * Obtener todos los usuarios
     * 
     * @param array $filters Filtros opcionales
     * @param int $page Página actual
     * @param int $perPage Registros por página
     * @return array Lista de usuarios
     */
    public function getAllUsers($filters = [], $page = 1, $perPage = 20) {
        $where = [];
        $params = [];
        
        if (isset($filters['role'])) {
            $where[] = "role = ?";
            $params[] = $filters['role'];
        }
        
        if (isset($filters['active'])) {
            $where[] = "active = ?";
            $params[] = $filters['active'];
        }
        
        if (isset($filters['search'])) {
            $where[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
        
        $offset = ($page - 1) * $perPage;
        $params[] = $perPage;
        $params[] = $offset;
        
        $query = "SELECT id, username, email, full_name, role, active, created_at, last_login 
                  FROM users {$whereClause} 
                  ORDER BY created_at DESC 
                  LIMIT ? OFFSET ?";
        
        return $this->db->select($query, $params);
    }
    
    /**
     * Contar usuarios
     * 
     * @param array $filters Filtros opcionales
     * @return int Número de usuarios
     */
    public function countUsers($filters = []) {
        $where = [];
        $params = [];
        
        if (isset($filters['role'])) {
            $where[] = "role = ?";
            $params[] = $filters['role'];
        }
        
        if (isset($filters['active'])) {
            $where[] = "active = ?";
            $params[] = $filters['active'];
        }
        
        if (isset($filters['search'])) {
            $where[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
            $search = '%' . $filters['search'] . '%';
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }
        
        $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";
        
        return $this->db->count("users", $whereClause, $params);
    }
    
    /**
     * Obtener técnicos activos
     * 
     * @return array Lista de técnicos
     */
    public function getActiveTechnicians() {
        $query = "SELECT id, username, full_name FROM users 
                  WHERE role = 'tecnico' AND active = 1 
                  ORDER BY full_name";
        return $this->db->select($query);
    }
    
    /**
     * Obtener supervisores activos
     * 
     * @return array Lista de supervisores
     */
    public function getActiveSupervisors() {
        $query = "SELECT id, username, full_name, email FROM users 
                  WHERE role IN ('admin', 'supervisor') AND active = 1 
                  ORDER BY full_name";
        return $this->db->select($query);
    }
}

// Made with Bob
