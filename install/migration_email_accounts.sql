-- Migración: Agregar tabla de cuentas de email
-- Fecha: 2026-05-30

-- Tabla para almacenar configuraciones de cuentas de email
CREATE TABLE IF NOT EXISTS email_accounts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL COMMENT 'Nombre descriptivo de la cuenta',
    email VARCHAR(255) NOT NULL UNIQUE COMMENT 'Dirección de email',
    
    -- Configuración IMAP (recepción)
    imap_host VARCHAR(255) NOT NULL COMMENT 'Servidor IMAP',
    imap_port INT NOT NULL DEFAULT 993 COMMENT 'Puerto IMAP',
    imap_encryption VARCHAR(10) NOT NULL DEFAULT 'ssl' COMMENT 'Tipo de encriptación (ssl/tls)',
    imap_username VARCHAR(255) NOT NULL COMMENT 'Usuario IMAP',
    imap_password VARCHAR(255) NOT NULL COMMENT 'Contraseña IMAP (encriptada)',
    
    -- Configuración SMTP (envío)
    smtp_host VARCHAR(255) NOT NULL COMMENT 'Servidor SMTP',
    smtp_port INT NOT NULL DEFAULT 587 COMMENT 'Puerto SMTP',
    smtp_encryption VARCHAR(10) NOT NULL DEFAULT 'tls' COMMENT 'Tipo de encriptación (ssl/tls)',
    smtp_username VARCHAR(255) NOT NULL COMMENT 'Usuario SMTP',
    smtp_password VARCHAR(255) NOT NULL COMMENT 'Contraseña SMTP (encriptada)',
    
    -- Configuración de tickets
    default_category_id INT NULL COMMENT 'Categoría por defecto para tickets creados desde email',
    default_priority VARCHAR(20) NOT NULL DEFAULT 'media' COMMENT 'Prioridad por defecto',
    auto_assign_to INT NULL COMMENT 'Usuario al que se asignan automáticamente los tickets',
    
    -- Estado y configuración
    is_active BOOLEAN NOT NULL DEFAULT TRUE COMMENT 'Cuenta activa',
    check_interval INT NOT NULL DEFAULT 300 COMMENT 'Intervalo de verificación en segundos',
    last_check DATETIME NULL COMMENT 'Última vez que se verificó la cuenta',
    
    -- Auditoría
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_by INT NULL,
    
    -- Índices
    INDEX idx_email (email),
    INDEX idx_active (is_active),
    INDEX idx_last_check (last_check),
    
    -- Claves foráneas
    FOREIGN KEY (default_category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (auto_assign_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cuentas de email para integración IMAP/SMTP';

-- Tabla para rastrear emails procesados (evitar duplicados)
CREATE TABLE IF NOT EXISTS processed_emails (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email_account_id INT NOT NULL,
    message_id VARCHAR(255) NOT NULL COMMENT 'ID único del mensaje de email',
    ticket_id INT NULL COMMENT 'Ticket creado desde este email',
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Índices
    UNIQUE KEY unique_message (email_account_id, message_id),
    INDEX idx_ticket (ticket_id),
    
    -- Claves foráneas
    FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de emails procesados';

-- Agregar campos para rastrear si un ticket fue creado desde email
-- Verificar si las columnas ya existen antes de agregarlas
SET @dbname = DATABASE();
SET @tablename = 'tickets';
SET @columnname1 = 'created_from_email';
SET @columnname2 = 'email_message_id';

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname
   AND TABLE_NAME = @tablename
   AND COLUMN_NAME = @columnname1) > 0,
  'SELECT 1',
  'ALTER TABLE tickets ADD COLUMN created_from_email BOOLEAN DEFAULT FALSE COMMENT "Indica si el ticket fue creado desde un email"'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
   WHERE TABLE_SCHEMA = @dbname
   AND TABLE_NAME = @tablename
   AND COLUMN_NAME = @columnname2) > 0,
  'SELECT 1',
  'ALTER TABLE tickets ADD COLUMN email_message_id VARCHAR(255) NULL COMMENT "ID del mensaje de email original"'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Agregar índice si no existe
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
   WHERE TABLE_SCHEMA = @dbname
   AND TABLE_NAME = @tablename
   AND INDEX_NAME = 'idx_created_from_email') > 0,
  'SELECT 1',
  'ALTER TABLE tickets ADD INDEX idx_created_from_email (created_from_email)'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Insertar categorías por defecto si no existen
INSERT IGNORE INTO categories (id, name, description, color) VALUES
(1, 'Soporte Técnico', 'Problemas técnicos y errores del sistema', '#dc3545'),
(2, 'Consulta General', 'Consultas generales y preguntas', '#17a2b8'),
(3, 'Solicitud de Cambio', 'Solicitudes de cambios o mejoras', '#ffc107'),
(4, 'Facturación', 'Consultas sobre facturación y pagos', '#28a745'),
(5, 'Otro', 'Otros tipos de solicitudes', '#6c757d');


