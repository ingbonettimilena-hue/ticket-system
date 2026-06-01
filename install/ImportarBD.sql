-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         8.4.3 - MySQL Community Server - GPL
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para ticket_system
CREATE DATABASE IF NOT EXISTS `ticket_system` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `ticket_system`;

-- Volcando estructura para tabla ticket_system.attachments
CREATE TABLE IF NOT EXISTS `attachments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `comment_id` int DEFAULT NULL,
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_size` int NOT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uploaded_by` int DEFAULT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `uploaded_by` (`uploaded_by`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_comment` (`comment_id`),
  CONSTRAINT `attachments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attachments_ibfk_2` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `attachments_ibfk_3` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.attachments: ~0 rows (aproximadamente)

-- Volcando estructura para tabla ticket_system.categories
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `color` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT '#007bff',
  `active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.categories: ~5 rows (aproximadamente)
INSERT INTO `categories` (`id`, `name`, `description`, `color`, `active`, `created_at`) VALUES
	(1, 'Soporte Técnico', 'Problemas técnicos y errores del sistema', '#dc3545', 1, '2026-05-30 13:15:27'),
	(2, 'Consulta General', 'Consultas generales sobre el servicio', '#007bff', 1, '2026-05-30 13:15:27'),
	(3, 'Solicitud de Cambio', 'Solicitudes de cambios o mejoras', '#ffc107', 1, '2026-05-30 13:15:27'),
	(4, 'Facturación', 'Consultas sobre facturación y pagos', '#28a745', 1, '2026-05-30 13:15:27'),
	(5, 'Otro', 'Otras categorías no especificadas', '#6c757d', 1, '2026-05-30 13:15:27');

-- Volcando estructura para tabla ticket_system.clients
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `active` (`active`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `fk_clients_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.clients: ~1 rows (aproximadamente)
INSERT INTO `clients` (`id`, `email`, `full_name`, `company`, `phone`, `address`, `notes`, `active`, `created_at`, `updated_at`, `created_by`) VALUES
	(1, 'vibo.lab.dev@gmail.com', 'vibolab', 'Vibolab', '', NULL, NULL, 1, '2026-05-31 13:18:16', '2026-05-31 13:18:16', 2);

-- Volcando estructura para tabla ticket_system.comments
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_internal` tinyint(1) DEFAULT '0',
  `is_from_email` tinyint(1) DEFAULT '0',
  `email_from` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_message_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_internal` (`is_internal`),
  KEY `idx_email_message_id` (`email_message_id`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.comments: ~2 rows (aproximadamente)
INSERT INTO `comments` (`id`, `ticket_id`, `user_id`, `comment`, `is_internal`, `is_from_email`, `email_from`, `email_message_id`, `created_at`) VALUES
	(1, 2, 2, 'probando', 0, 0, NULL, NULL, '2026-06-01 16:35:54'),
	(2, 2, 2, 'prueba de alta de comentario', 0, 0, NULL, NULL, '2026-06-01 16:36:03');

-- Volcando estructura para tabla ticket_system.email_accounts
CREATE TABLE IF NOT EXISTS `email_accounts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imap_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imap_port` int DEFAULT '993',
  `imap_username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imap_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `imap_encryption` enum('ssl','tls','none') COLLATE utf8mb4_unicode_ci DEFAULT 'ssl',
  `imap_folder` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'INBOX',
  `smtp_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_port` int DEFAULT '587',
  `smtp_username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_encryption` enum('ssl','tls','none') COLLATE utf8mb4_unicode_ci DEFAULT 'tls',
  `smtp_from_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_category_id` int DEFAULT NULL,
  `auto_assign_to` int DEFAULT NULL,
  `active` tinyint(1) DEFAULT '1',
  `last_check` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `default_category_id` (`default_category_id`),
  KEY `auto_assign_to` (`auto_assign_to`),
  KEY `idx_email` (`email`),
  KEY `idx_active` (`active`),
  CONSTRAINT `email_accounts_ibfk_1` FOREIGN KEY (`default_category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `email_accounts_ibfk_2` FOREIGN KEY (`auto_assign_to`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.email_accounts: ~1 rows (aproximadamente)
INSERT INTO `email_accounts` (`id`, `name`, `email`, `imap_host`, `imap_port`, `imap_username`, `imap_password`, `imap_encryption`, `imap_folder`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password`, `smtp_encryption`, `smtp_from_name`, `default_category_id`, `auto_assign_to`, `active`, `last_check`, `created_at`, `updated_at`) VALUES
	(12, 'vibolab', 'vibo.lab.dev@gmail.com', 'imap.gmail.com', 993, 'vibo.lab.dev@gmail.com', 'RGFNRFBuSGJUZFliZ2VsQ3JUMkR2cjFQNmp0YWYzd01kdTliaVJtVU43az06OgmrqY1hMlSlUaZf59rKl74=', 'ssl', 'INBOX', 'smtp.gmail.com', 465, 'vibo.lab.dev@gmail.com', 'dXV2ek1oS2ZMd25BTHZnQ0xqMXVma2R1UnNXbkZzZXNaREFwaWN1cGpXdz06OpBIEz/wk+1YQ1lI8ubJtJE=', 'ssl', NULL, 2, NULL, 1, NULL, '2026-05-30 20:12:05', '2026-05-30 20:28:50');

-- Volcando estructura para tabla ticket_system.email_log
CREATE TABLE IF NOT EXISTS `email_log` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email_account_id` int NOT NULL,
  `message_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `from_email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ticket_id` int DEFAULT NULL,
  `status` enum('processed','error','ignored') COLLATE utf8mb4_unicode_ci DEFAULT 'processed',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `processed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `idx_message_id` (`message_id`),
  KEY `idx_email_account` (`email_account_id`),
  KEY `idx_processed` (`processed_at`),
  CONSTRAINT `email_log_ibfk_1` FOREIGN KEY (`email_account_id`) REFERENCES `email_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `email_log_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.email_log: ~0 rows (aproximadamente)

-- Volcando estructura para procedimiento ticket_system.generate_ticket_number
DELIMITER //
CREATE PROCEDURE `generate_ticket_number`(OUT ticket_num VARCHAR(20))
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
END//
DELIMITER ;

-- Volcando estructura para tabla ticket_system.notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `ticket_id` int NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `idx_user_read` (`user_id`,`is_read`),
  KEY `idx_created` (`created_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.notifications: ~0 rows (aproximadamente)

-- Volcando estructura para tabla ticket_system.processed_emails
CREATE TABLE IF NOT EXISTS `processed_emails` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email_account_id` int NOT NULL,
  `message_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'ID único del mensaje de email',
  `ticket_id` int DEFAULT NULL COMMENT 'Ticket creado desde este email',
  `processed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_message` (`email_account_id`,`message_id`),
  KEY `idx_ticket` (`ticket_id`),
  CONSTRAINT `processed_emails_ibfk_1` FOREIGN KEY (`email_account_id`) REFERENCES `email_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `processed_emails_ibfk_2` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de emails procesados';

-- Volcando datos para la tabla ticket_system.processed_emails: ~0 rows (aproximadamente)

-- Volcando estructura para tabla ticket_system.system_settings
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `setting_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.system_settings: ~14 rows (aproximadamente)
INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `updated_at`) VALUES
	(1, 'system_name', 'Sistema de Tickets', 'string', 'Nombre del sistema', '2026-05-30 13:15:27'),
	(2, 'timezone', 'America/Buenos_Aires', 'string', 'Zona horaria', '2026-05-30 13:15:27'),
	(3, 'date_format', 'd/m/Y', 'string', 'Formato de fecha', '2026-05-30 13:15:27'),
	(4, 'time_format', 'H:i', 'string', 'Formato de hora', '2026-05-30 13:15:27'),
	(5, 'tickets_per_page', '20', 'integer', 'Tickets por página', '2026-05-30 13:15:27'),
	(6, 'session_timeout', '3600', 'integer', 'Tiempo de sesión en segundos', '2026-05-30 13:15:27'),
	(7, 'max_file_size', '5242880', 'integer', 'Tamaño máximo de archivo en bytes (5MB)', '2026-05-30 13:15:27'),
	(8, 'allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,zip,rar', 'string', 'Extensiones de archivo permitidas', '2026-05-30 13:15:27'),
	(9, 'auto_assign_tickets', '0', 'boolean', 'Asignar tickets automáticamente', '2026-05-30 13:15:27'),
	(10, 'email_notifications', '1', 'boolean', 'Enviar notificaciones por email', '2026-05-30 13:15:27'),
	(11, 'ticket_prefix', 'TKT', 'string', 'Prefijo para números de ticket', '2026-05-30 13:15:27'),
	(12, 'email_check_interval', '300', 'integer', 'Intervalo de verificación de emails en segundos (5 min)', '2026-05-30 13:15:27'),
	(13, 'auto_close_resolved_days', '7', 'integer', 'Días para cerrar automáticamente tickets resueltos', '2026-05-30 13:15:27'),
	(14, 'reply_separator', '--- Responder arriba de esta línea ---', 'string', 'Separador en respuestas de email', '2026-05-30 13:15:27');

-- Volcando estructura para vista ticket_system.technician_performance
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `technician_performance` (
	`id` INT NOT NULL,
	`full_name` VARCHAR(1) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`total_assigned` BIGINT NOT NULL,
	`resolved` DECIMAL(23,0) NULL,
	`in_progress` DECIMAL(23,0) NULL,
	`avg_resolution_hours` DECIMAL(24,4) NULL
) ENGINE=MyISAM;

-- Volcando estructura para tabla ticket_system.tickets
CREATE TABLE IF NOT EXISTS `tickets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('baja','media','alta','urgente') COLLATE utf8mb4_unicode_ci DEFAULT 'media',
  `status` enum('abierto','en_proceso','pendiente_cliente','resuelto','cerrado') COLLATE utf8mb4_unicode_ci DEFAULT 'abierto',
  `category_id` int DEFAULT NULL,
  `client_id` int DEFAULT NULL,
  `client_email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `client_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `assigned_to` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `due_date` datetime DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `closed_at` timestamp NULL DEFAULT NULL,
  `email_message_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_in_reply_to` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_references` text COLLATE utf8mb4_unicode_ci,
  `created_from_email` tinyint(1) DEFAULT '0' COMMENT 'Indica si el ticket fue creado desde un email',
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_number` (`ticket_number`),
  KEY `idx_ticket_number` (`ticket_number`),
  KEY `idx_status` (`status`),
  KEY `idx_priority` (`priority`),
  KEY `idx_client_email` (`client_email`),
  KEY `idx_assigned` (`assigned_to`),
  KEY `idx_created` (`created_at`),
  KEY `idx_category` (`category_id`),
  KEY `idx_email_message_id` (`email_message_id`),
  KEY `idx_created_from_email` (`created_from_email`),
  KEY `idx_client_id` (`client_id`),
  FULLTEXT KEY `idx_fulltext_search` (`subject`,`description`),
  CONSTRAINT `fk_tickets_client` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.tickets: ~3 rows (aproximadamente)
INSERT INTO `tickets` (`id`, `ticket_number`, `subject`, `description`, `priority`, `status`, `category_id`, `client_id`, `client_email`, `client_name`, `assigned_to`, `created_at`, `updated_at`, `due_date`, `resolved_at`, `closed_at`, `email_message_id`, `email_in_reply_to`, `email_references`, `created_from_email`) VALUES
	(1, 'TKT-20260601-0001', 'prueba de sistema', 'error al guardar las configuraciones y el peerfil del usuario administrador', 'media', 'abierto', 2, 1, 'vibo.lab.dev@gmail.com', 'vibolab', NULL, '2026-06-01 16:22:34', '2026-06-01 16:22:34', NULL, NULL, NULL, NULL, NULL, NULL, 0),
	(2, 'TKT-20260601-0002', 'prueba de sistema 2', 'emitir factura por servicios a vibolab por x pesos', 'alta', 'en_proceso', 4, 1, 'vibo.lab.dev@gmail.com', 'vibolab', 3, '2026-06-01 16:27:12', '2026-06-01 16:33:56', NULL, NULL, NULL, NULL, NULL, NULL, 0),
	(3, 'TKT-20260601-0003', 'prueba de sistema', 'probando el sistema para cheuaar confgiruacion', 'media', 'abierto', 2, 1, 'vibo.lab.dev@gmail.com', 'vibolab', NULL, '2026-06-01 16:32:49', '2026-06-01 16:32:49', NULL, NULL, NULL, NULL, NULL, NULL, 0);

-- Volcando estructura para tabla ticket_system.ticket_history
CREATE TABLE IF NOT EXISTS `ticket_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `ticket_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `field_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `old_value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_value` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_action` (`action`),
  CONSTRAINT `ticket_history_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ticket_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.ticket_history: ~8 rows (aproximadamente)
INSERT INTO `ticket_history` (`id`, `ticket_id`, `user_id`, `action`, `field_name`, `old_value`, `new_value`, `created_at`) VALUES
	(1, 1, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:22:34'),
	(2, 2, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:27:12'),
	(3, 2, 2, 'status_changed', 'status', 'abierto', 'en_proceso', '2026-06-01 16:27:48'),
	(4, 2, 2, 'updated', 'priority', 'media', 'alta', '2026-06-01 16:27:51'),
	(5, 3, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:32:49'),
	(6, 2, 2, 'assigned', 'assigned_to', NULL, '3', '2026-06-01 16:33:56'),
	(7, 2, 2, 'comment_added', NULL, NULL, NULL, '2026-06-01 16:35:54'),
	(8, 2, 2, 'comment_added', NULL, NULL, NULL, '2026-06-01 16:36:03');

-- Volcando estructura para vista ticket_system.ticket_stats
-- Creando tabla temporal para superar errores de dependencia de VIEW
CREATE TABLE `ticket_stats` (
	`date` DATE NULL,
	`total_tickets` BIGINT NOT NULL,
	`abiertos` DECIMAL(23,0) NULL,
	`en_proceso` DECIMAL(23,0) NULL,
	`pendiente_cliente` DECIMAL(23,0) NULL,
	`resueltos` DECIMAL(23,0) NULL,
	`cerrados` DECIMAL(23,0) NULL,
	`urgentes` DECIMAL(23,0) NULL,
	`alta_prioridad` DECIMAL(23,0) NULL
) ENGINE=MyISAM;

-- Volcando estructura para tabla ticket_system.users
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','supervisor','tecnico') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tecnico',
  `active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login` timestamp NULL DEFAULT NULL,
  `reset_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reset_token_expires` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_email` (`email`),
  KEY `idx_role` (`role`),
  KEY `idx_active` (`active`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.users: ~3 rows (aproximadamente)
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `active`, `created_at`, `updated_at`, `last_login`, `reset_token`, `reset_token_expires`) VALUES
	(1, 'admin', 'admin@sistema.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador del Sistema', 'admin', 1, '2026-05-30 13:15:27', '2026-06-01 16:08:12', '2026-06-01 16:08:12', NULL, NULL),
	(2, 'mbonetti', 'ingbonettimilena@gmail.com', '$2y$10$YOpX8kNMtPWLC7StraKS3.0Az2r2wV48Cover7xsX4cwMYXSvDqwS', 'Bonetti Milena Carolina', 'admin', 1, '2026-05-31 12:12:38', '2026-06-01 16:32:12', '2026-06-01 16:32:12', NULL, NULL),
	(3, 'Tecnico', 'tecnico@gmail.com', '$2y$10$AE2rdoE3njX8lrE1SW/RuuSDZ0A65RRHMitHj2Ycw7N/lkDX7JVWm', 'Tecnico Gral', 'tecnico', 1, '2026-06-01 16:33:37', '2026-06-01 16:33:37', NULL, NULL, NULL);

-- Volcando estructura para disparador ticket_system.before_ticket_update
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
DELIMITER //
CREATE TRIGGER `before_ticket_update` BEFORE UPDATE ON `tickets` FOR EACH ROW BEGIN
    SET NEW.updated_at = CURRENT_TIMESTAMP;
    
    -- Si el estado cambia a resuelto, registrar fecha
    IF NEW.status = 'resuelto' AND OLD.status != 'resuelto' THEN
        SET NEW.resolved_at = CURRENT_TIMESTAMP;
    END IF;
    
    -- Si el estado cambia a cerrado, registrar fecha
    IF NEW.status = 'cerrado' AND OLD.status != 'cerrado' THEN
        SET NEW.closed_at = CURRENT_TIMESTAMP;
    END IF;
END//
DELIMITER ;
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `technician_performance`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `technician_performance` AS select `u`.`id` AS `id`,`u`.`full_name` AS `full_name`,count(`t`.`id`) AS `total_assigned`,sum((case when ((`t`.`status` = 'resuelto') or (`t`.`status` = 'cerrado')) then 1 else 0 end)) AS `resolved`,sum((case when (`t`.`status` = 'en_proceso') then 1 else 0 end)) AS `in_progress`,avg((case when (`t`.`resolved_at` is not null) then timestampdiff(HOUR,`t`.`created_at`,`t`.`resolved_at`) else NULL end)) AS `avg_resolution_hours` from (`users` `u` left join `tickets` `t` on((`u`.`id` = `t`.`assigned_to`))) where ((`u`.`role` = 'tecnico') and (`u`.`active` = true)) group by `u`.`id`,`u`.`full_name`;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `ticket_stats`;
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `ticket_stats` AS select cast(`tickets`.`created_at` as date) AS `date`,count(0) AS `total_tickets`,sum((case when (`tickets`.`status` = 'abierto') then 1 else 0 end)) AS `abiertos`,sum((case when (`tickets`.`status` = 'en_proceso') then 1 else 0 end)) AS `en_proceso`,sum((case when (`tickets`.`status` = 'pendiente_cliente') then 1 else 0 end)) AS `pendiente_cliente`,sum((case when (`tickets`.`status` = 'resuelto') then 1 else 0 end)) AS `resueltos`,sum((case when (`tickets`.`status` = 'cerrado') then 1 else 0 end)) AS `cerrados`,sum((case when (`tickets`.`priority` = 'urgente') then 1 else 0 end)) AS `urgentes`,sum((case when (`tickets`.`priority` = 'alta') then 1 else 0 end)) AS `alta_prioridad` from `tickets` group by cast(`tickets`.`created_at` as date);

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
