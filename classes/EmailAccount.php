<?php
/**
 * Clase EmailAccount
 * Gestiona las cuentas de email para integración IMAP/SMTP
 */

class EmailAccount {
    private $db;
    private $encryptionKey;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        // Clave de encriptación para contraseñas (debería estar en .env)
        $this->encryptionKey = defined('EMAIL_ENCRYPTION_KEY') ? EMAIL_ENCRYPTION_KEY : 'default_key_change_this';
    }
    
    /**
     * Encriptar contraseña
     */
    private function encryptPassword($password) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($password, 'aes-256-cbc', $this->encryptionKey, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }
    
    /**
     * Desencriptar contraseña
     */
    private function decryptPassword($encryptedPassword) {
        list($encrypted, $iv) = explode('::', base64_decode($encryptedPassword), 2);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $this->encryptionKey, 0, $iv);
    }
    
    /**
     * Crear nueva cuenta de email
     */
    public function create($data) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO email_accounts (
                    name, email,
                    imap_host, imap_port, imap_encryption, imap_username, imap_password,
                    smtp_host, smtp_port, smtp_encryption, smtp_username, smtp_password,
                    default_category_id, auto_assign_to, active
                ) VALUES (
                    :name, :email,
                    :imap_host, :imap_port, :imap_encryption, :imap_username, :imap_password,
                    :smtp_host, :smtp_port, :smtp_encryption, :smtp_username, :smtp_password,
                    :default_category_id, :auto_assign_to, :active
                )
            ");
            
            $stmt->execute([
                ':name' => $data['name'],
                ':email' => $data['email'],
                ':imap_host' => $data['imap_host'],
                ':imap_port' => $data['imap_port'] ?? 993,
                ':imap_encryption' => $data['imap_encryption'] ?? 'ssl',
                ':imap_username' => $data['imap_username'],
                ':imap_password' => $this->encryptPassword($data['imap_password']),
                ':smtp_host' => $data['smtp_host'],
                ':smtp_port' => $data['smtp_port'] ?? 587,
                ':smtp_encryption' => $data['smtp_encryption'] ?? 'tls',
                ':smtp_username' => $data['smtp_username'],
                ':smtp_password' => $this->encryptPassword($data['smtp_password']),
                ':default_category_id' => $data['default_category_id'] ?? null,
                ':auto_assign_to' => $data['auto_assign_to'] ?? null,
                ':active' => isset($data['is_active']) ? ($data['is_active'] ? 1 : 0) : 1
            ]);
            
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error creating email account: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cuenta por ID
     */
    public function getById($id, $includePasswords = false) {
        try {
            $stmt = $this->db->prepare("
                SELECT ea.*, 
                       c.name as category_name,
                       u.full_name as assigned_to_name,
                       creator.full_name as created_by_name
                FROM email_accounts ea
                LEFT JOIN categories c ON ea.default_category_id = c.id
                LEFT JOIN users u ON ea.auto_assign_to = u.id
                LEFT JOIN users creator ON ea.created_by = creator.id
                WHERE ea.id = :id
            ");
            
            $stmt->execute([':id' => $id]);
            $account = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($account && $includePasswords) {
                $account['imap_password'] = $this->decryptPassword($account['imap_password']);
                $account['smtp_password'] = $this->decryptPassword($account['smtp_password']);
            } else if ($account) {
                unset($account['imap_password']);
                unset($account['smtp_password']);
            }
            
            return $account;
        } catch (PDOException $e) {
            error_log("Error getting email account: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener todas las cuentas
     */
    public function getAll($activeOnly = false) {
        try {
            $sql = "
                SELECT ea.*,
                       c.name as category_name,
                       u.full_name as assigned_to_name
                FROM email_accounts ea
                LEFT JOIN categories c ON ea.default_category_id = c.id
                LEFT JOIN users u ON ea.auto_assign_to = u.id
            ";
            
            if ($activeOnly) {
                $sql .= " WHERE ea.active = 1";
            }
            
            $sql .= " GROUP BY ea.id ORDER BY ea.created_at DESC";
            
            $stmt = $this->db->query($sql);
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Remover contraseñas de la respuesta
            foreach ($accounts as &$account) {
                unset($account['imap_password']);
                unset($account['smtp_password']);
            }
            
            return $accounts;
        } catch (PDOException $e) {
            error_log("Error getting email accounts: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Actualizar cuenta
     */
    public function update($id, $data) {
        try {
            $fields = [];
            $params = [':id' => $id];
            
            $allowedFields = [
                'name', 'email',
                'imap_host', 'imap_port', 'imap_encryption', 'imap_username',
                'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username',
                'default_category_id', 'auto_assign_to', 'active'
            ];
            
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = :$field";
                    $params[":$field"] = $data[$field];
                }
            }
            
            // Manejar contraseñas por separado (encriptadas)
            if (isset($data['imap_password']) && !empty($data['imap_password'])) {
                $fields[] = "imap_password = :imap_password";
                $params[':imap_password'] = $this->encryptPassword($data['imap_password']);
            }
            
            if (isset($data['smtp_password']) && !empty($data['smtp_password'])) {
                $fields[] = "smtp_password = :smtp_password";
                $params[':smtp_password'] = $this->encryptPassword($data['smtp_password']);
            }
            
            if (empty($fields)) {
                return false;
            }
            
            $sql = "UPDATE email_accounts SET " . implode(', ', $fields) . " WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            
            return $stmt->execute($params);
        } catch (PDOException $e) {
            error_log("Error updating email account: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Eliminar cuenta
     */
    public function delete($id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM email_accounts WHERE id = :id");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error deleting email account: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Probar conexión IMAP
     */
    public function testIMAPConnection($id) {
        $account = $this->getById($id, true);
        if (!$account) {
            return ['success' => false, 'message' => 'Cuenta no encontrada'];
        }
        
        try {
            $mailbox = "{" . $account['imap_host'] . ":" . $account['imap_port'] . "/imap/" . $account['imap_encryption'] . "}INBOX";
            $connection = @imap_open($mailbox, $account['imap_username'], $account['imap_password']);
            
            if ($connection) {
                $check = imap_check($connection);
                imap_close($connection);
                return [
                    'success' => true, 
                    'message' => 'Conexión exitosa',
                    'messages' => $check->Nmsgs
                ];
            } else {
                return [
                    'success' => false, 
                    'message' => 'Error de conexión: ' . imap_last_error()
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Probar conexión SMTP
     */
    public function testSMTPConnection($id) {
        $account = $this->getById($id, true);
        if (!$account) {
            return ['success' => false, 'message' => 'Cuenta no encontrada'];
        }
        
        try {
            $socket = @fsockopen(
                $account['smtp_host'], 
                $account['smtp_port'], 
                $errno, 
                $errstr, 
                10
            );
            
            if ($socket) {
                fclose($socket);
                return [
                    'success' => true, 
                    'message' => 'Conexión SMTP exitosa'
                ];
            } else {
                return [
                    'success' => false, 
                    'message' => "Error de conexión: $errstr ($errno)"
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Actualizar última verificación
     */
    public function updateLastCheck($id) {
        try {
            $stmt = $this->db->prepare("
                UPDATE email_accounts 
                SET last_check = NOW() 
                WHERE id = :id
            ");
            return $stmt->execute([':id' => $id]);
        } catch (PDOException $e) {
            error_log("Error updating last check: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cuentas que necesitan verificación
     */
    public function getAccountsToCheck() {
        try {
            $stmt = $this->db->query("
                SELECT * FROM email_accounts
                WHERE active = 1
                ORDER BY last_check ASC
            ");
            
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Desencriptar contraseñas para uso interno
            foreach ($accounts as &$account) {
                $account['imap_password'] = $this->decryptPassword($account['imap_password']);
                $account['smtp_password'] = $this->decryptPassword($account['smtp_password']);
            }
            
            return $accounts;
        } catch (PDOException $e) {
            error_log("Error getting accounts to check: " . $e->getMessage());
            return [];
        }
    }
}

// Made with Bob
