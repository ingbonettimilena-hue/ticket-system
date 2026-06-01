<?php
/**
 * Clase SystemSettings
 * Gestiona las configuraciones del sistema
 */

class SystemSettings {
    private $db;
    private static $cache = [];
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Obtener una configuración por clave
     */
    public function get($key, $default = null) {
        // Verificar caché
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        
        try {
            $stmt = $this->db->prepare("
                SELECT setting_value, setting_type 
                FROM system_settings 
                WHERE setting_key = ?
            ");
            $stmt->execute([$key]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                $value = $this->castValue($result['setting_value'], $result['setting_type']);
                self::$cache[$key] = $value;
                return $value;
            }
            
            return $default;
        } catch (PDOException $e) {
            error_log("Error getting setting: " . $e->getMessage());
            return $default;
        }
    }
    
    /**
     * Establecer una configuración
     */
    public function set($key, $value, $type = 'string', $category = 'general', $description = null) {
        try {
            // Convertir valor según tipo
            $storedValue = $this->prepareValue($value, $type);
            
            $stmt = $this->db->prepare("
                INSERT INTO system_settings 
                (setting_key, setting_value, setting_type, category, description, updated_by) 
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE 
                setting_value = VALUES(setting_value),
                setting_type = VALUES(setting_type),
                category = VALUES(category),
                description = VALUES(description),
                updated_by = VALUES(updated_by),
                updated_at = CURRENT_TIMESTAMP
            ");
            
            $result = $stmt->execute([
                $key,
                $storedValue,
                $type,
                $category,
                $description,
                getCurrentUserId()
            ]);
            
            // Actualizar caché
            if ($result) {
                self::$cache[$key] = $value;
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Error setting configuration: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todas las configuraciones de una categoría
     */
    public function getByCategory($category) {
        try {
            $stmt = $this->db->prepare("
                SELECT setting_key, setting_value, setting_type, description
                FROM system_settings 
                WHERE category = ?
                ORDER BY setting_key
            ");
            $stmt->execute([$category]);
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $settings = [];
            foreach ($results as $row) {
                $settings[$row['setting_key']] = [
                    'value' => $this->castValue($row['setting_value'], $row['setting_type']),
                    'type' => $row['setting_type'],
                    'description' => $row['description']
                ];
            }
            
            return $settings;
        } catch (PDOException $e) {
            error_log("Error getting settings by category: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener todas las configuraciones
     */
    public function getAll() {
        try {
            $stmt = $this->db->query("
                SELECT setting_key, setting_value, setting_type, category, description
                FROM system_settings 
                ORDER BY category, setting_key
            ");
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            $settings = [];
            foreach ($results as $row) {
                if (!isset($settings[$row['category']])) {
                    $settings[$row['category']] = [];
                }
                
                $settings[$row['category']][$row['setting_key']] = [
                    'value' => $this->castValue($row['setting_value'], $row['setting_type']),
                    'type' => $row['setting_type'],
                    'description' => $row['description']
                ];
            }
            
            return $settings;
        } catch (PDOException $e) {
            error_log("Error getting all settings: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualizar múltiples configuraciones
     */
    public function updateMultiple($settings) {
        $success = true;
        
        foreach ($settings as $key => $data) {
            $value = $data['value'] ?? $data;
            $type = $data['type'] ?? 'string';
            $category = $data['category'] ?? 'general';
            $description = $data['description'] ?? null;
            
            if (!$this->set($key, $value, $type, $category, $description)) {
                $success = false;
            }
        }
        
        return $success;
    }
    
    /**
     * Eliminar una configuración
     */
    public function delete($key) {
        try {
            $stmt = $this->db->prepare("DELETE FROM system_settings WHERE setting_key = ?");
            $result = $stmt->execute([$key]);
            
            // Limpiar caché
            if ($result && isset(self::$cache[$key])) {
                unset(self::$cache[$key]);
            }
            
            return $result;
        } catch (PDOException $e) {
            error_log("Error deleting setting: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Limpiar caché
     */
    public static function clearCache() {
        self::$cache = [];
    }
    
    /**
     * Convertir valor según tipo
     */
    private function castValue($value, $type) {
        switch ($type) {
            case 'number':
                return is_numeric($value) ? (float)$value : 0;
            case 'boolean':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'json':
                return json_decode($value, true);
            case 'string':
            default:
                return (string)$value;
        }
    }
    
    /**
     * Preparar valor para almacenamiento
     */
    private function prepareValue($value, $type) {
        switch ($type) {
            case 'boolean':
                return $value ? 'true' : 'false';
            case 'json':
                return json_encode($value);
            case 'number':
            case 'string':
            default:
                return (string)$value;
        }
    }
}

// Made with Bob
