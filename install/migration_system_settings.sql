-- Migración: Sistema de Configuración General
-- Descripción: Tabla para almacenar configuraciones del sistema
-- Fecha: 2026-05-31

-- Crear tabla system_settings si no existe
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `category` varchar(50) DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `category` (`category`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `fk_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertar configuraciones por defecto
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_type`, `category`, `description`) VALUES
('system_name', 'Sistema de Gestión de Tickets', 'string', 'general', 'Nombre del sistema'),
('timezone', 'America/Buenos_Aires', 'string', 'general', 'Zona horaria del sistema'),
('date_format', 'd/m/Y', 'string', 'general', 'Formato de fecha'),
('time_format', 'H:i', 'string', 'general', 'Formato de hora'),
('session_timeout', '3600', 'number', 'general', 'Tiempo de sesión en segundos'),
('tickets_per_page', '20', 'number', 'tickets', 'Tickets por página'),
('allow_client_close_ticket', 'false', 'boolean', 'tickets', 'Permitir a clientes cerrar tickets'),
('require_ticket_category', 'true', 'boolean', 'tickets', 'Requerir categoría en tickets'),
('auto_assign_tickets', 'false', 'boolean', 'tickets', 'Asignar tickets automáticamente'),
('email_notifications', 'true', 'boolean', 'notifications', 'Enviar notificaciones por email'),
('notify_new_ticket', 'true', 'boolean', 'notifications', 'Notificar nuevos tickets'),
('notify_ticket_assigned', 'true', 'boolean', 'notifications', 'Notificar asignación de tickets'),
('notify_ticket_comment', 'true', 'boolean', 'notifications', 'Notificar nuevos comentarios'),
('notify_ticket_status_change', 'true', 'boolean', 'notifications', 'Notificar cambios de estado'),
('max_file_size', '5242880', 'number', 'files', 'Tamaño máximo de archivo en bytes (5MB)'),
('allowed_file_extensions', '["pdf","doc","docx","xls","xlsx","jpg","jpeg","png","gif","zip","rar"]', 'json', 'files', 'Extensiones de archivo permitidas')
ON DUPLICATE KEY UPDATE 
  `setting_value` = VALUES(`setting_value`),
  `description` = VALUES(`description`);

-- Mensaje de éxito
SELECT 'Migración completada: Tabla system_settings creada y configuraciones por defecto insertadas' as message;

-- Made with Bob
