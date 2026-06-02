-- ============================================
-- Correcciones para el Sistema de Recepción de Emails
-- ============================================

USE ticket_system;

-- ============================================
-- 1. Crear tabla processed_emails
-- Descripción: Evita procesar emails duplicados
-- ============================================
CREATE TABLE IF NOT EXISTS processed_emails (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email_account_id INT NOT NULL,
    message_id VARCHAR(255) NOT NULL,
    ticket_id INT NULL,
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL,
    UNIQUE KEY unique_message (email_account_id, message_id),
    INDEX idx_message_id (message_id),
    INDEX idx_email_account (email_account_id),
    INDEX idx_processed (processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. Agregar campo default_priority a email_accounts
-- ============================================
ALTER TABLE email_accounts 
ADD COLUMN IF NOT EXISTS default_priority ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media' 
AFTER default_category_id;

-- ============================================
-- 3. Agregar campo created_by a email_accounts (si no existe)
-- ============================================
SET @col_exists = (SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'ticket_system'
    AND TABLE_NAME = 'email_accounts'
    AND COLUMN_NAME = 'created_by');

SET @query = IF(@col_exists = 0,
    'ALTER TABLE email_accounts ADD COLUMN created_by INT NULL AFTER active',
    'SELECT "Column created_by already exists" AS message');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Agregar foreign key solo si no existe
SET @fk_exists = (SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE TABLE_SCHEMA = 'ticket_system'
    AND TABLE_NAME = 'email_accounts'
    AND CONSTRAINT_NAME = 'fk_email_accounts_created_by');

SET @query = IF(@fk_exists = 0,
    'ALTER TABLE email_accounts ADD CONSTRAINT fk_email_accounts_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT "Foreign key fk_email_accounts_created_by already exists" AS message');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================
-- 4. Verificar y corregir tabla attachments
-- ============================================
-- Verificar si file_path existe, si no, agregarlo
SELECT COUNT(*) INTO @col_exists 
FROM information_schema.COLUMNS 
WHERE TABLE_SCHEMA = 'ticket_system' 
AND TABLE_NAME = 'attachments' 
AND COLUMN_NAME = 'file_path';

SET @query = IF(@col_exists = 0,
    'ALTER TABLE attachments ADD COLUMN file_path VARCHAR(500) NOT NULL AFTER original_filename',
    'SELECT "Column file_path already exists" AS message');
PREPARE stmt FROM @query;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================
-- 5. Agregar índices adicionales para optimización
-- ============================================
ALTER TABLE tickets 
ADD INDEX IF NOT EXISTS idx_email_references (email_message_id, email_in_reply_to);

ALTER TABLE comments 
ADD INDEX IF NOT EXISTS idx_email_from (email_from);

-- ============================================
-- 6. Actualizar configuraciones del sistema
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

-- ============================================
-- Verificación final
-- ============================================
SELECT 'Migración completada exitosamente' AS status;

-- Mostrar tablas creadas/modificadas
SHOW TABLES LIKE '%email%';
SHOW TABLES LIKE 'processed_emails';

-- Made with Bob
