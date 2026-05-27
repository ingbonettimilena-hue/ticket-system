-- ============================================
-- Sistema de Gestión de Tickets
-- Script de Instalación de Base de Datos
-- Versión: 1.0
-- ============================================

-- Crear base de datos si no existe
CREATE DATABASE IF NOT EXISTS ticket_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ticket_system;

-- ============================================
-- Tabla: users
-- Descripción: Almacena información de usuarios del sistema
-- ============================================
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'supervisor', 'tecnico', 'cliente') NOT NULL DEFAULT 'cliente',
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
-- Descripción: Almacena los tickets de soporte
-- ============================================
CREATE TABLE IF NOT EXISTS tickets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_number VARCHAR(20) UNIQUE NOT NULL,
    subject VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    priority ENUM('baja', 'media', 'alta', 'urgente') DEFAULT 'media',
    status ENUM('abierto', 'en_proceso', 'pendiente_cliente', 'resuelto', 'cerrado') DEFAULT 'abierto',
    category_id INT,
    client_id INT NOT NULL,
    assigned_to INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    due_date DATETIME NULL,
    resolved_at TIMESTAMP NULL,
    closed_at TIMESTAMP NULL,
    email_message_id VARCHAR(255) NULL,
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    INDEX idx_ticket_number (ticket_number),
    INDEX idx_status (status),
    INDEX idx_priority (priority),
    INDEX idx_client (client_id),
    INDEX idx_assigned (assigned_to),
    INDEX idx_created (created_at),
    INDEX idx_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: comments
-- Descripción: Comentarios y respuestas en tickets
-- ============================================
CREATE TABLE IF NOT EXISTS comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    ticket_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    is_internal BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_ticket (ticket_id),
    INDEX idx_created (created_at),
    INDEX idx_internal (is_internal)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: attachments
-- Descripción: Archivos adjuntos a tickets y comentarios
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
    uploaded_by INT NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (comment_id) REFERENCES comments(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT,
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
    user_id INT NOT NULL,
    action VARCHAR(50) NOT NULL,
    field_name VARCHAR(50),
    old_value VARCHAR(255),
    new_value VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    INDEX idx_ticket (ticket_id),
    INDEX idx_created (created_at),
    INDEX idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- Tabla: notifications
-- Descripción: Notificaciones para usuarios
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
-- Tabla: email_config
-- Descripción: Configuración de correo electrónico
-- ============================================
CREATE TABLE IF NOT EXISTS email_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value TEXT,
    description VARCHAR(255),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (config_key)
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
INSERT INTO categories (name, description, color) VALUES
('Soporte Técnico', 'Problemas técnicos y errores del sistema', '#dc3545'),
('Consulta General', 'Consultas generales sobre el servicio', '#007bff'),
('Solicitud de Cambio', 'Solicitudes de cambios o mejoras', '#ffc107'),
('Facturación', 'Consultas sobre facturación y pagos', '#28a745'),
('Otro', 'Otras categorías no especificadas', '#6c757d');

-- ============================================
-- Insertar configuración de email por defecto
-- ============================================
INSERT INTO email_config (config_key, config_value, description) VALUES
('smtp_host', '', 'Servidor SMTP'),
('smtp_port', '587', 'Puerto SMTP'),
('smtp_username', '', 'Usuario SMTP'),
('smtp_password', '', 'Contraseña SMTP'),
('smtp_encryption', 'tls', 'Tipo de encriptación (tls/ssl)'),
('smtp_from_email', '', 'Email remitente'),
('smtp_from_name', 'Sistema de Tickets', 'Nombre del remitente'),
('imap_host', '', 'Servidor IMAP'),
('imap_port', '993', 'Puerto IMAP'),
('imap_username', '', 'Usuario IMAP'),
('imap_password', '', 'Contraseña IMAP'),
('imap_encryption', 'ssl', 'Tipo de encriptación IMAP'),
('imap_folder', 'INBOX', 'Carpeta a monitorear');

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
('ticket_prefix', 'TKT', 'string', 'Prefijo para números de ticket');

-- ============================================
-- Crear usuario administrador por defecto
-- Usuario: admin
-- Contraseña: admin123 (debe cambiarse después de la instalación)
-- ============================================
INSERT INTO users (username, email, password, full_name, role, active) VALUES
('admin', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador del Sistema', 'admin', TRUE);

-- ============================================
-- Crear vista para estadísticas de tickets
-- ============================================
CREATE OR REPLACE VIEW ticket_stats AS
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
CREATE OR REPLACE VIEW technician_performance AS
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
DELIMITER //

CREATE PROCEDURE generate_ticket_number(OUT ticket_num VARCHAR(20))
BEGIN
    DECLARE prefix VARCHAR(10);
    DECLARE date_part VARCHAR(8);
    DECLARE sequence INT;
    
    -- Obtener prefijo de configuración
    SELECT setting_value INTO prefix FROM system_settings WHERE setting_key = 'ticket_prefix';
    
    -- Generar parte de fecha (YYYYMMDD)
    SET date_part = DATE_FORMAT(NOW(), '%Y%m%d');
    
    -- Obtener siguiente número de secuencia para hoy
    SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_number, -4) AS UNSIGNED)), 0) + 1 INTO sequence
    FROM tickets
    WHERE ticket_number LIKE CONCAT(prefix, '-', date_part, '-%');
    
    -- Generar número de ticket completo
    SET ticket_num = CONCAT(prefix, '-', date_part, '-', LPAD(sequence, 4, '0'));
END //

DELIMITER ;

-- ============================================
-- Trigger: Actualizar updated_at en tickets
-- ============================================
DELIMITER //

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
END //

DELIMITER ;

-- ============================================
-- Índices adicionales para optimización
-- ============================================
ALTER TABLE tickets ADD FULLTEXT INDEX idx_fulltext_search (subject, description);

-- ============================================
-- Mensaje de finalización
-- ============================================
SELECT 'Base de datos instalada correctamente' AS mensaje;
SELECT 'Usuario por defecto: admin' AS usuario;
SELECT 'Contraseña por defecto: admin123' AS password;
SELECT '¡IMPORTANTE! Cambie la contraseña del administrador después de iniciar sesión' AS advertencia;

-- Made with Bob
