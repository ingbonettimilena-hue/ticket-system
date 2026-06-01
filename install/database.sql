-- ============================================
-- Sistema de Gestión de Tickets
-- Script de Instalación de Base de Datos
-- Versión: 2.0 - Sistema basado en Email
-- ============================================

-- Crear base de datos si no existe
CREATE DATABASE IF NOT EXISTS ticket_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_system;

-- Eliminar vistas y procedimientos si existen
DROP VIEW IF EXISTS ticket_stats;
DROP VIEW IF EXISTS technician_performance;
DROP PROCEDURE IF EXISTS generate_ticket_number;

-- Eliminar triggers si existen
DROP TRIGGER IF EXISTS before_ticket_update;

-- ============================================
-- Tabla: users (Solo usuarios internos del sistema)
-- Descripción: Administradores, Técnicos y Supervisores
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'supervisor', 'tecnico') NOT NULL DEFAULT 'tecnico',
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    reset_token VARCHAR(100) NULL,
    reset_token_expires TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: categories
-- Descripción: Categorías para clasificar tickets
-- ============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#007bff',
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: tickets
-- Descripción: Tickets generados desde correos electrónicos
-- ============================================
CREATE TABLE IF NOT EXISTS tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_number VARCHAR(20) UNIQUE NOT NULL,
    subject VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media',
    status ENUM('abierto', 'en_proceso', 'pendiente_cliente', 'resuelto', 'cerrado') DEFAULT 'abierto',
    category_id INT,
    -- Información del cliente (desde email)
    client_email VARCHAR(100) NOT NULL,
    client_name VARCHAR(100),
    -- Asignación interna
    assigned_to INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    due_date DATETIME NULL,
    resolved_at TIMESTAMP NULL,
    closed_at TIMESTAMP NULL,
    -- Información del email original
    email_message_id VARCHAR(255) NULL,
    email_in_reply_to VARCHAR(255) NULL,
    email_references TEXT NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_ticket_number (ticket_number),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_client_email (client_email),
    INDEX idx_assigned (assigned_to),
    INDEX idx_created (created_at),
    INDEX idx_category (category_id),
    INDEX idx_email_message_id (email_message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: comments
-- Descripción: Comentarios y respuestas (internos y emails)
-- ============================================
CREATE TABLE IF NOT EXISTS comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    user_id INT NULL,
    comment TEXT NOT NULL,
    is_internal BOOLEAN DEFAULT FALSE,
    is_from_email BOOLEAN DEFAULT FALSE,
    email_from VARCHAR(100) NULL,
    email_message_id VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ticket (ticket_id),
    INDEX idx_created (created_at),
    INDEX idx_internal (is_internal),
    INDEX idx_email_message_id (email_message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: attachments
-- Descripción: Archivos adjuntos de tickets y comentarios
-- ============================================
CREATE TABLE IF NOT EXISTS attachments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    comment_id INT NULL,
    filename VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT NOT NULL,
    mime_type VARCHAR(100),
    uploaded_by INT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ticket (ticket_id),
    INDEX idx_comment (comment_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: ticket_history
-- Descripción: Historial de cambios en tickets
-- ============================================
CREATE TABLE IF NOT EXISTS ticket_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    user_id INT NULL,
    action VARCHAR(50) NOT NULL,
    field_name VARCHAR(50),
    old_value VARCHAR(255),
    new_value VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_ticket (ticket_id),
    INDEX idx_created (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: notifications
-- Descripción: Notificaciones para usuarios internos
-- ============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    ticket_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: email_accounts
-- Descripción: Cuentas de correo configuradas para recibir tickets
-- ============================================
CREATE TABLE IF NOT EXISTS email_accounts (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    -- Configuración IMAP (recepción)
    imap_host VARCHAR(255) NOT NULL,
    imap_port INT DEFAULT 993,
    imap_username VARCHAR(255) NOT NULL,
    imap_password VARCHAR(255) NOT NULL,
    imap_encryption ENUM('ssl', 'tls', 'none') DEFAULT 'ssl',
    imap_folder VARCHAR(100) DEFAULT 'INBOX',
    -- Configuración SMTP (envío)
    smtp_host VARCHAR(255) NOT NULL,
    smtp_port INT DEFAULT 587,
    smtp_username VARCHAR(255) NOT NULL,
    smtp_password VARCHAR(255) NOT NULL,
    smtp_encryption ENUM('ssl', 'tls', 'none') DEFAULT 'tls',
    smtp_from_name VARCHAR(100),
    -- Configuración de tickets
    default_category_id INT NULL,
    auto_assign_to INT NULL,
    -- Estado
    active BOOLEAN DEFAULT TRUE,
    last_check TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (default_category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (auto_assign_to) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_active (active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: email_log
-- Descripción: Log de emails procesados
-- ============================================
CREATE TABLE IF NOT EXISTS email_log (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email_account_id INT NOT NULL,
    message_id VARCHAR(255) NOT NULL,
    subject VARCHAR(255),
    from_email VARCHAR(100),
    ticket_id INT NULL,
    status ENUM('processed', 'error', 'ignored') DEFAULT 'processed',
    error_message TEXT NULL,
    processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL,
    INDEX idx_message_id (message_id),
    INDEX idx_email_account (email_account_id),
    INDEX idx_processed (processed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: system_settings
-- Descripción: Configuración general del sistema
-- ============================================
CREATE TABLE IF NOT EXISTS system_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type VARCHAR(50) DEFAULT 'string',
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Insertar categorías por defecto
-- ============================================
INSERT INTO categories (id, name, description, color) VALUES
(1, 'Soporte Técnico', 'Problemas técnicos y errores del sistema', '#dc3545'),
(2, 'Consulta General', 'Consultas generales sobre el servicio', '#007bff'),
(3, 'Solicitud de Cambio', 'Solicitudes de cambios o mejoras', '#ffc107'),
(4, 'Facturación', 'Consultas sobre facturación y pagos', '#28a745'),
(5, 'Otro', 'Otras categorías no especificadas', '#6c757d')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name),
    description = VALUES(description),
    color = VALUES(color);

-- ============================================
-- Insertar configuración del sistema por defecto
-- ============================================
INSERT INTO system_settings (setting_key, setting_value, setting_type, description) VALUES
('system_name', 'Sistema de Tickets', 'string', 'Nombre del sistema'),
('timezone', 'America/Buenos_Aires', 'string', 'Zona horaria'),
('date_format', 'd/m/Y', 'string', 'Formato de fecha'),
('time_format', 'H:i', 'string', 'Formato de hora'),
('tickets_per_page', '20', 'integer', 'Tickets por página'),
('session_timeout', '3600', 'integer', 'Tiempo de sesión en segundos'),
('max_file_size', '5242880', 'integer', 'Tamaño máximo de archivo en bytes (5MB)'),
('allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,zip,rar', 'string', 'Extensiones de archivo permitidas'),
('auto_assign_tickets', '0', 'boolean', 'Asignar tickets automáticamente'),
('email_notifications', '1', 'boolean', 'Enviar notificaciones por email'),
('ticket_prefix', 'TKT', 'string', 'Prefijo para números de ticket'),
('email_check_interval', '300', 'integer', 'Intervalo de verificación de emails en segundos (5 min)'),
('auto_close_resolved_days', '7', 'integer', 'Días para cerrar automáticamente tickets resueltos'),
('reply_separator', '--- Responder arriba de esta línea ---', 'string', 'Separador en respuestas de email')
ON DUPLICATE KEY UPDATE 
    setting_value = VALUES(setting_value),
    setting_type = VALUES(setting_type),
    description = VALUES(description);

-- ============================================
-- Crear usuario administrador por defecto
-- Usuario: admin
-- Contraseña: admin123 (debe cambiarse después de la instalación)
-- ============================================
INSERT INTO users (id, username, email, password, full_name, role, active) VALUES
(1, 'admin', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador del Sistema', 'admin', TRUE)
ON DUPLICATE KEY UPDATE 
    email = VALUES(email),
    full_name = VALUES(full_name),
    role = VALUES(role),
    active = VALUES(active);

-- ============================================
-- Crear vista para estadísticas de tickets
-- ============================================
CREATE VIEW ticket_stats AS
SELECT 
    DATE(created_at) as date,
    COUNT(*) as total_tickets,
    SUM(CASE WHEN status = 'abierto' THEN 1 ELSE 0 END) as abiertos,
    SUM(CASE WHEN status = 'en_proceso' THEN 1 ELSE 0 END) as en_proceso,
    SUM(CASE WHEN status = 'pendiente_cliente' THEN 1 ELSE 0 END) as pendiente_cliente,
    SUM(CASE WHEN status = 'resuelto' THEN 1 ELSE 0 END) as resueltos,
    SUM(CASE WHEN status = 'cerrado' THEN 1 ELSE 0 END) as cerrados,
    SUM(CASE WHEN priority = 'urgente' THEN 1 ELSE 0 END) as urgentes,
    SUM(CASE WHEN priority = 'alta' THEN 1 ELSE 0 END) as alta_prioridad
FROM tickets
GROUP BY DATE(created_at);

-- ============================================
-- Crear vista para rendimiento de técnicos
-- ============================================
CREATE VIEW technician_performance AS
SELECT 
    u.id,
    u.full_name,
    COUNT(t.id) as total_assigned,
    SUM(CASE WHEN t.status = 'resuelto' OR t.status = 'cerrado' THEN 1 ELSE 0 END) as resolved,
    SUM(CASE WHEN t.status = 'en_proceso' THEN 1 ELSE 0 END) as in_progress,
    AVG(CASE 
        WHEN t.resolved_at IS NOT NULL 
        THEN TIMESTAMPDIFF(HOUR, t.created_at, t.resolved_at) 
        ELSE NULL 
    END) as avg_resolution_hours
FROM users u
LEFT JOIN tickets t ON u.id = t.assigned_to
WHERE u.role = 'tecnico' AND u.active = TRUE
GROUP BY u.id, u.full_name;

-- ============================================
-- Procedimiento almacenado: Generar número de ticket
-- ============================================
DELIMITER $$

CREATE PROCEDURE generate_ticket_number(OUT ticket_num VARCHAR(20))
BEGIN
    DECLARE prefix VARCHAR(10);
    DECLARE date_part VARCHAR(8);
    DECLARE sequence INT;
    
    -- Obtener prefijo de configuración
    SELECT setting_value INTO prefix FROM system_settings WHERE setting_key = 'ticket_prefix' LIMIT 1;
    
    -- Si no hay prefijo, usar valor por defecto
    IF prefix IS NULL OR prefix = '' THEN
        SET prefix = 'TKT';
    END IF;
    
    -- Generar parte de fecha (YYYYMMDD)
    SET date_part = DATE_FORMAT(NOW(), '%Y%m%d');
    
    -- Obtener siguiente número de secuencia para hoy
    SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_number, -4) AS UNSIGNED)), 0) + 1 INTO sequence
    FROM tickets
    WHERE ticket_number LIKE CONCAT(prefix, '-', date_part, '-%');
    
    -- Generar número de ticket completo
    SET ticket_num = CONCAT(prefix, '-', date_part, '-', LPAD(sequence, 4, '0'));
END$$

DELIMITER ;

-- ============================================
-- Trigger: Actualizar updated_at en tickets
-- ============================================
DELIMITER $$

CREATE TRIGGER before_ticket_update
BEFORE UPDATE ON tickets
FOR EACH ROW
BEGIN
    SET NEW.updated_at = CURRENT_TIMESTAMP;
    
    -- Si el estado cambia a resuelto, registrar fecha
    IF NEW.status = 'resuelto' AND OLD.status != 'resuelto' THEN
        SET NEW.resolved_at = CURRENT_TIMESTAMP;
    END IF;
    
    -- Si el estado cambia a cerrado, registrar fecha
    IF NEW.status = 'cerrado' AND OLD.status != 'cerrado' THEN
        SET NEW.closed_at = CURRENT_TIMESTAMP;
    END IF;
END$$

DELIMITER ;

-- ============================================
-- Índices adicionales para optimización
-- ============================================
ALTER TABLE tickets ADD FULLTEXT INDEX idx_fulltext_search (subject, description);

-- ============================================
-- Mensaje de finalización
-- ============================================
SELECT '========================================' AS '';
SELECT 'Base de datos instalada correctamente' AS mensaje;
SELECT '========================================' AS '';
SELECT '' AS '';
SELECT 'CREDENCIALES POR DEFECTO:' AS '';
SELECT '  Usuario: admin' AS '';
SELECT '  Contraseña: admin123' AS '';
SELECT '' AS '';
SELECT 'PRÓXIMOS PASOS:' AS '';
SELECT '  1. Cambiar la contraseña del administrador' AS '';
SELECT '  2. Configurar cuenta de correo en el panel de administración' AS '';
SELECT '  3. Los tickets se crearán automáticamente desde emails' AS '';
SELECT '  4. Los clientes NO necesitan registrarse' AS '';
SELECT '========================================' AS '';


