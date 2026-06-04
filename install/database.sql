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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.clients: ~0 rows (aproximadamente)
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
  KEY `idx_email_from` (`email_from`),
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
  `is_active` tinyint(1) DEFAULT '1',
  `imap_folder` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'INBOX',
  `smtp_host` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_port` int DEFAULT '587',
  `smtp_username` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `smtp_encryption` enum('ssl','tls','none') COLLATE utf8mb4_unicode_ci DEFAULT 'tls',
  `smtp_from_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_category_id` int DEFAULT NULL,
  `default_priority` enum('baja','media','alta','urgente') COLLATE utf8mb4_unicode_ci DEFAULT 'media',
  `auto_assign_to` int DEFAULT NULL,
  `last_check` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `default_category_id` (`default_category_id`),
  KEY `auto_assign_to` (`auto_assign_to`),
  KEY `idx_email` (`email`),
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.email_accounts: ~1 rows (aproximadamente)
INSERT INTO `email_accounts` (`id`, `name`, `email`, `imap_host`, `imap_port`, `imap_username`, `imap_password`, `imap_encryption`, `is_active`, `imap_folder`, `smtp_host`, `smtp_port`, `smtp_username`, `smtp_password`, `smtp_encryption`, `smtp_from_name`, `default_category_id`, `default_priority`, `auto_assign_to`, `last_check`, `created_at`, `updated_at`) VALUES
	(14, 'contacto', 'contacto@vibolabdev.com', 'mail.vibolabdev.com', 993, 'contacto@vibolabdev.com', 'eUtwM0Y0cVdwc1JLQ1Qvb0VkUU1DZTVGMGpNckRTQjlkVzlWWW5tUzdvOD06OkP/NBrIXFjIPN5wKrBXe0c=', 'ssl', 1, 'INBOX', 'mail.vibolabdev.com', 587, 'contacto@vibolabdev.com', 'RUE5aDBweGRpS2NuRGtFL3huU1oxZEExRnZXS3YzejlSWVlpRjdGVmZTST06OknnOxY/ovXp0Y7pYMoYr3k=', 'tls', NULL, 2, 'media', NULL, NULL, '2026-06-01 23:53:21', '2026-06-02 11:50:27');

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.email_log: ~0 rows (aproximadamente)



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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de emails procesados';

-- Volcando datos para la tabla ticket_system.processed_emails: ~0 rows (aproximadamente)
INSERT INTO `processed_emails` (`id`, `email_account_id`, `message_id`, `ticket_id`, `processed_at`) VALUES
	(1, 14, '<CAMyODn8JbJrewFK-AfRCu3iNJdahdLmmkqg0_SJoepnJBoV6NA@mail.gmail.com>', 4, '2026-06-02 00:27:02'),
	(2, 14, '<CAMyODn8+JLN_kyS94d0-gPOODfWTV5OpmFmbfTBxfAQCWGkoWg@mail.gmail.com>', 5, '2026-06-02 00:27:02');

-- Volcando estructura para tabla ticket_system.system_settings
CREATE TABLE IF NOT EXISTS `system_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci,
  `setting_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'general',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_key` (`setting_key`),
  KEY `idx_category` (`category`),
  KEY `idx_updated_by` (`updated_by`),
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.system_settings: ~14 rows (aproximadamente)
INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `category`, `description`, `updated_at`, `updated_by`) VALUES
	(1, 'system_name', 'Sistema de Tickets ViBolab', 'string', 'general', NULL, '2026-06-01 21:36:43', 2),
	(2, 'timezone', 'America/Buenos_Aires', 'string', 'general', NULL, '2026-06-01 21:36:43', 2),
	(3, 'date_format', 'd/m/Y', 'string', 'general', NULL, '2026-06-01 21:36:43', 2),
	(4, 'time_format', 'H:i', 'string', 'general', NULL, '2026-06-01 21:36:43', 2),
	(5, 'tickets_per_page', '20', 'number', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(6, 'session_timeout', '3600', 'number', 'general', NULL, '2026-06-01 21:36:43', 2),
	(7, 'max_file_size', '5', 'number', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(8, 'allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif,zip,rar', 'string', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(9, 'auto_assign_tickets', 'false', 'boolean', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(10, 'email_notifications', '1', 'boolean', 'general', 'Enviar notificaciones por email', '2026-05-30 13:15:27', NULL),
	(11, 'ticket_prefix', 'TK', 'string', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(12, 'email_check_interval', '300', 'integer', 'general', 'Intervalo de verificación de emails en segundos (5 min)', '2026-05-30 13:15:27', NULL),
	(13, 'auto_close_resolved_days', '7', 'number', 'tickets', NULL, '2026-06-01 21:36:20', 2),
	(14, 'reply_separator', '--- Responder arriba de esta línea ---', 'string', 'general', 'Separador en respuestas de email', '2026-05-30 13:15:27', NULL),
	(37, 'email_max_attachments', '10', 'integer', 'general', 'Número máximo de adjuntos por email', '2026-06-01 22:05:21', NULL),
	(38, 'email_process_batch_size', '50', 'integer', 'general', 'Cantidad de emails a procesar por lote', '2026-06-01 22:05:21', NULL),
	(39, 'email_retry_failed', '1', 'boolean', 'general', 'Reintentar emails fallidos', '2026-06-01 22:05:21', NULL),
	(40, 'email_delete_after_process', '0', 'boolean', 'general', 'Eliminar emails después de procesarlos', '2026-06-01 22:05:21', NULL);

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
  KEY `idx_email_references` (`email_message_id`,`email_in_reply_to`),
  FULLTEXT KEY `idx_fulltext_search` (`subject`,`description`),
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.tickets: ~3 rows (aproximadamente)
INSERT INTO `tickets` (`id`, `ticket_number`, `subject`, `description`, `priority`, `status`, `category_id`, `client_id`, `client_email`, `client_name`, `assigned_to`, `created_at`, `updated_at`, `due_date`, `resolved_at`, `closed_at`, `email_message_id`, `email_in_reply_to`, `email_references`, `created_from_email`) VALUES
	(1, 'TKT-20260601-0001', 'prueba de sistema', 'error al guardar las configuraciones y el peerfil del usuario administrador', 'media', 'abierto', 2, 1, 'vibo.lab.dev@gmail.com', 'vibolab', NULL, '2026-06-01 16:22:34', '2026-06-01 16:22:34', NULL, NULL, NULL, NULL, NULL, NULL, 0),
	(2, 'TKT-20260601-0002', 'prueba de sistema 2', 'emitir factura por servicios a vibolab por x pesos', 'alta', 'en_proceso', 4, 1, 'vibo.lab.dev@gmail.com', 'vibolab', 3, '2026-06-01 16:27:12', '2026-06-01 16:33:56', NULL, NULL, NULL, NULL, NULL, NULL, 0),
	(3, 'TKT-20260601-0003', 'prueba de sistema', 'probando el sistema para cheuaar confgiruacion', 'media', 'abierto', 2, 1, 'vibo.lab.dev@gmail.com', 'vibolab', NULL, '2026-06-01 16:32:49', '2026-06-01 16:32:49', NULL, NULL, NULL, NULL, NULL, NULL, 0),
	(4, 'TK-20260601-0001', 'prueba', 'prueba', 'media', 'abierto', 2, NULL, 'ingbonettimilena@gmail.com', 'Milena Bonetti', NULL, '2026-06-02 00:27:02', '2026-06-02 00:27:02', NULL, NULL, NULL, '<CAMyODn8JbJrewFK-AfRCu3iNJdahdLmmkqg0_SJoepnJBoV6NA@mail.gmail.com>', NULL, NULL, 0),
	(5, 'TK-20260601-0002', 'probando', 'probando', 'media', 'abierto', 2, NULL, 'ingbonettimilena@gmail.com', 'Milena Bonetti', NULL, '2026-06-02 00:27:02', '2026-06-02 00:27:02', NULL, NULL, NULL, '<CAMyODn8+JLN_kyS94d0-gPOODfWTV5OpmFmbfTBxfAQCWGkoWg@mail.gmail.com>', NULL, NULL, 0);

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
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla ticket_system.ticket_history: ~8 rows (aproximadamente)
INSERT INTO `ticket_history` (`id`, `ticket_id`, `user_id`, `action`, `field_name`, `old_value`, `new_value`, `created_at`) VALUES
	(1, 1, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:22:34'),
	(2, 2, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:27:12'),
	(3, 2, 2, 'status_changed', 'status', 'abierto', 'en_proceso', '2026-06-01 16:27:48'),
	(4, 2, 2, 'updated', 'priority', 'media', 'alta', '2026-06-01 16:27:51'),
	(5, 3, 2, 'created', NULL, NULL, NULL, '2026-06-01 16:32:49'),
	(6, 2, 2, 'assigned', 'assigned_to', NULL, '3', '2026-06-01 16:33:56'),
	(7, 2, 2, 'comment_added', NULL, NULL, NULL, '2026-06-01 16:35:54'),
	(8, 2, 2, 'comment_added', NULL, NULL, NULL, '2026-06-01 16:36:03'),
	(9, 4, 2, 'created', NULL, NULL, NULL, '2026-06-02 00:27:02'),
	(10, 5, 2, 'created', NULL, NULL, NULL, '2026-06-02 00:27:02');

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
	(2, 'mbonetti', 'ingbonettimilena@gmail.com', '$2y$10$F3poOtjgYIwE0p2u9/9emujEhmfBDa5jy8mi5D34kTYSZcvEYgQby', 'Bonetti Milena Carolina', 'admin', 1, '2026-05-31 12:12:38', '2026-06-02 13:20:22', '2026-06-02 13:19:16', '$2y$10$N7Go0dU8v396MePh046XGuROVe.VBgnRcSupgewxBdPAym3LBzhlG', '2026-06-02 17:20:22'),
	(3, 'Tecnico', 'tecnico@gmail.com', '$2y$10$AE2rdoE3njX8lrE1SW/RuuSDZ0A65RRHMitHj2Ycw7N/lkDX7JVWm', 'Tecnico Gral', 'tecnico', 1, '2026-06-01 16:33:37', '2026-06-01 16:33:37', NULL, NULL, NULL);

-- Volcando estructura para disparador ticket_system.before_ticket_update
SET @OLDTMP_SQL_MODE=@@SQL_MODE, SQL_MODE='ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';
SET SQL_MODE=@OLDTMP_SQL_MODE;

-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `technician_performance`;


-- Eliminando tabla temporal y crear estructura final de VIEW
DROP TABLE IF EXISTS `ticket_stats`;


/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
