-- ============================================
-- Correcciones para el Sistema de Recepción de Emails
-- Versión Simplificada (sin prepared statements)
-- ============================================

USE ticket_system;

-- ============================================
-- 1. Crear tabla processed_emails
-- ============================================
CREATE TABLE IF NOT EXISTS processed_emails (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email_account_id INT NOT NULL,
    message_id VARCHAR(255) NOT NULL,
    ticket_id INT NULL,
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_message (email_account_id, message_id),
    INDEX idx_message_id (message_id),
    INDEX idx_email_account (email_account_id),
    INDEX idx_processed (processed_at),
    FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. Agregar campo default_priority a email_accounts
-- ============================================
ALTER TABLE email_accounts 
ADD COLUMN default_priority ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media' 
AFTER default_category_id;

-- ============================================
-- 3. Agregar índices adicionales
-- ============================================
ALTER TABLE tickets 
ADD INDEX idx_email_references (email_message_id, email_in_reply_to);

ALTER TABLE comments 
ADD INDEX idx_email_from (email_from);

-- ============================================
-- 4. Insertar configuraciones del sistema
-- ============================================
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('email_max_attachments', '10', 'integer', 'Número máximo de adjuntos por email'),
('email_process_batch_size', '50', 'integer', 'Cantidad de emails a procesar por lote'),
('email_retry_failed', '1', 'boolean', 'Reintentar emails fallidos'),
('email_delete_after_process', '0', 'boolean', 'Eliminar emails después de procesarlos')
ON DUPLICATE KEY UPDATE 
    setting_value = VALUES(setting_value),
    setting_type = VALUES(setting_type),
    description = VALUES(description);

-- Made with Bob
