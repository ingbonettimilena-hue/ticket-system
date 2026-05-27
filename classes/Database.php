<?php
/**
 * Clase Database
 * 
 * Maneja la conexión y operaciones con la base de datos
 */

class Database {
    private $pdo;
    private static $instance = null;
    
    /**
     * Constructor privado para patrón Singleton
     */
    private function __construct() {
        require_once __DIR__ . '/../config/database.php';
        $this->pdo = getDBConnection();
    }
    
    /**
     * Obtener instancia única de Database
     * 
     * @return Database Instancia de Database
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtener conexión PDO
     * 
     * @return PDO Conexión PDO
     */
    public function getConnection() {
        return $this->pdo;
    }
    
    /**
     * Ejecutar consulta SELECT
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return array Resultados de la consulta
     */
    public function select($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en SELECT: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ejecutar consulta SELECT y obtener un solo registro
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return array|false Registro encontrado o false
     */
    public function selectOne($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error en SELECT ONE: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ejecutar consulta INSERT
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return int ID del registro insertado
     */
    public function insert($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error en INSERT: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ejecutar consulta UPDATE
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return int Número de filas afectadas
     */
    public function update($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Error en UPDATE: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ejecutar consulta DELETE
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return int Número de filas afectadas
     */
    public function delete($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (PDOException $e) {
            error_log("Error en DELETE: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Ejecutar consulta genérica
     * 
     * @param string $query Consulta SQL
     * @param array $params Parámetros de la consulta
     * @return bool True si se ejecutó correctamente
     */
    public function execute($query, $params = []) {
        try {
            $stmt = $this->pdo->prepare($query);
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error en EXECUTE: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Iniciar transacción
     * 
     * @return bool True si se inició correctamente
     */
    public function beginTransaction() {
        return $this->pdo->beginTransaction();
    }
    
    /**
     * Confirmar transacción
     * 
     * @return bool True si se confirmó correctamente
     */
    public function commit() {
        return $this->pdo->commit();
    }
    
    /**
     * Revertir transacción
     * 
     * @return bool True si se revirtió correctamente
     */
    public function rollback() {
        return $this->pdo->rollback();
    }
    
    /**
     * Contar registros
     * 
     * @param string $table Nombre de la tabla
     * @param string $where Condición WHERE (opcional)
     * @param array $params Parámetros de la consulta
     * @return int Número de registros
     */
    public function count($table, $where = '', $params = []) {
        $query = "SELECT COUNT(*) as total FROM {$table}";
        if (!empty($where)) {
            $query .= " WHERE {$where}";
        }
        
        $result = $this->selectOne($query, $params);
        return (int) $result['total'];
    }
    
    /**
     * Verificar si existe un registro
     * 
     * @param string $table Nombre de la tabla
     * @param string $where Condición WHERE
     * @param array $params Parámetros de la consulta
     * @return bool True si existe, false en caso contrario
     */
    public function exists($table, $where, $params = []) {
        return $this->count($table, $where, $params) > 0;
    }
    
    /**
     * Obtener configuración del sistema
     * 
     * @param string $key Clave de configuración
     * @return string|null Valor de configuración
     */
    public function getSetting($key) {
        $query = "SELECT setting_value FROM system_settings WHERE setting_key = ?";
        $result = $this->selectOne($query, [$key]);
        return $result ? $result['setting_value'] : null;
    }
    
    /**
     * Actualizar configuración del sistema
     * 
     * @param string $key Clave de configuración
     * @param string $value Valor de configuración
     * @return bool True si se actualizó correctamente
     */
    public function updateSetting($key, $value) {
        $query = "UPDATE system_settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?";
        return $this->update($query, [$value, $key]) > 0;
    }
    
    /**
     * Obtener configuración de email
     * 
     * @param string $key Clave de configuración
     * @return string|null Valor de configuración
     */
    public function getEmailConfig($key) {
        $query = "SELECT config_value FROM email_config WHERE config_key = ?";
        $result = $this->selectOne($query, [$key]);
        return $result ? $result['config_value'] : null;
    }
    
    /**
     * Actualizar configuración de email
     * 
     * @param string $key Clave de configuración
     * @param string $value Valor de configuración
     * @return bool True si se actualizó correctamente
     */
    public function updateEmailConfig($key, $value) {
        $query = "UPDATE email_config SET config_value = ?, updated_at = NOW() WHERE config_key = ?";
        return $this->update($query, [$value, $key]) > 0;
    }
    
    /**
     * Prevenir clonación del objeto
     */
    private function __clone() {}
    
    /**
     * Prevenir deserialización del objeto
     */
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Made with Bob
