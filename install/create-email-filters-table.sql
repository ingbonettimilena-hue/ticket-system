-- ============================================
-- Tabla de Filtros de Email
-- ============================================
-- Esta tabla permite configurar reglas para filtrar emails
-- y evitar crear tickets desde spam, promociones, etc.

CREATE TABLE IF NOT EXISTS `email_filters` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL COMMENT 'Nombre descriptivo del filtro',
  `filter_type` ENUM('sender_domain', 'sender_email', 'subject_keyword', 'body_keyword', 'sender_blacklist', 'sender_whitelist') NOT NULL COMMENT 'Tipo de filtro',
  `filter_value` VARCHAR(255) NOT NULL COMMENT 'Valor a filtrar (dominio, email, palabra clave, etc.)',
  `action` ENUM('block', 'allow', 'mark_spam') DEFAULT 'block' COMMENT 'Acción a tomar',
  `priority` INT DEFAULT 0 COMMENT 'Prioridad del filtro (mayor = se evalúa primero)',
  `active` TINYINT(1) DEFAULT 1 COMMENT 'Filtro activo',
  `case_sensitive` TINYINT(1) DEFAULT 0 COMMENT 'Sensible a mayúsculas/minúsculas',
  `notes` TEXT COMMENT 'Notas sobre el filtro',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`active`),
  KEY `idx_type` (`filter_type`),
  KEY `idx_priority` (`priority`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Filtros para emails entrantes';

-- ============================================
-- Tabla de Emails Filtrados (Log)
-- ============================================
-- Registra todos los emails que fueron filtrados/bloqueados

CREATE TABLE IF NOT EXISTS `filtered_emails` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email_account_id` INT NOT NULL,
  `message_id` VARCHAR(255) NOT NULL,
  `from_email` VARCHAR(255) NOT NULL,
  `subject` VARCHAR(500),
  `filter_id` INT COMMENT 'ID del filtro que lo bloqueó',
  `filter_reason` VARCHAR(255) COMMENT 'Razón del filtrado',
  `action_taken` ENUM('blocked', 'marked_spam', 'allowed') DEFAULT 'blocked',
  `filtered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_account` (`email_account_id`),
  KEY `idx_from_email` (`from_email`),
  KEY `idx_filter` (`filter_id`),
  KEY `idx_filtered_at` (`filtered_at`),
  FOREIGN KEY (`email_account_id`) REFERENCES `email_accounts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`filter_id`) REFERENCES `email_filters`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log de emails filtrados';

-- ============================================
-- Filtros Predeterminados Comunes
-- ============================================

-- Bloquear dominios de spam comunes
INSERT INTO `email_filters` (`name`, `filter_type`, `filter_value`, `action`, `priority`, `notes`) VALUES
('Bloquear noreply genéricos', 'sender_email', 'noreply@', 'block', 90, 'Bloquea emails de noreply que suelen ser automáticos'),
('Bloquear no-reply genéricos', 'sender_email', 'no-reply@', 'block', 90, 'Bloquea emails de no-reply que suelen ser automáticos'),
('Bloquear donotreply', 'sender_email', 'donotreply@', 'block', 90, 'Bloquea emails de donotreply'),
('Bloquear mailer-daemon', 'sender_email', 'mailer-daemon@', 'block', 95, 'Bloquea notificaciones de error de email');

-- Palabras clave de spam en asunto
INSERT INTO `email_filters` (`name`, `filter_type`, `filter_value`, `action`, `priority`, `notes`) VALUES
('Spam: Viagra', 'subject_keyword', 'viagra', 'block', 80, 'Palabra clave común de spam'),
('Spam: Casino', 'subject_keyword', 'casino', 'block', 80, 'Palabra clave común de spam'),
('Spam: Lottery', 'subject_keyword', 'lottery', 'block', 80, 'Palabra clave común de spam'),
('Spam: Winner', 'subject_keyword', 'you have won', 'block', 80, 'Frase común de spam'),
('Spam: Urgent', 'subject_keyword', 'urgent action required', 'block', 75, 'Frase común de phishing'),
('Spam: Click here', 'subject_keyword', 'click here now', 'block', 75, 'Frase común de spam');

-- Dominios de marketing/promociones comunes
INSERT INTO `email_filters` (`name`, `filter_type`, `filter_value`, `action`, `priority`, `notes`) VALUES
('Marketing: Mailchimp', 'sender_domain', 'mailchimp.com', 'block', 70, 'Plataforma de email marketing'),
('Marketing: SendGrid', 'sender_domain', 'sendgrid.net', 'block', 70, 'Plataforma de email marketing'),
('Marketing: Constant Contact', 'sender_domain', 'constantcontact.com', 'block', 70, 'Plataforma de email marketing');

-- Notificaciones automáticas de redes sociales
INSERT INTO `email_filters` (`name`, `filter_type`, `filter_value`, `action`, `priority`, `notes`) VALUES
('Social: Facebook', 'sender_domain', 'facebookmail.com', 'block', 60, 'Notificaciones de Facebook'),
('Social: Twitter', 'sender_domain', 'twitter.com', 'block', 60, 'Notificaciones de Twitter'),
('Social: LinkedIn', 'sender_domain', 'linkedin.com', 'block', 60, 'Notificaciones de LinkedIn'),
('Social: Instagram', 'sender_domain', 'instagram.com', 'block', 60, 'Notificaciones de Instagram');

-- Ejemplo de whitelist (permitir siempre)
INSERT INTO `email_filters` (`name`, `filter_type`, `filter_value`, `action`, `priority`, `active`, `notes`) VALUES
('Whitelist: Dominio propio', 'sender_domain', 'vibolabdev.com', 'allow', 100, 1, 'Siempre permitir emails del dominio propio'),
('Whitelist: Clientes VIP', 'sender_whitelist', 'vip@cliente.com', 'allow', 100, 0, 'Ejemplo de cliente VIP - activar según necesidad');

-- ============================================
-- Vista para estadísticas de filtrado
-- ============================================

CREATE OR REPLACE VIEW `email_filter_stats` AS
SELECT 
    ef.id,
    ef.name,
    ef.filter_type,
    ef.filter_value,
    ef.action,
    COUNT(fe.id) as emails_filtered,
    MAX(fe.filtered_at) as last_filtered,
    ef.active
FROM email_filters ef
LEFT JOIN filtered_emails fe ON ef.id = fe.filter_id
GROUP BY ef.id, ef.name, ef.filter_type, ef.filter_value, ef.action, ef.active;

-- ============================================
-- Verificación
-- ============================================

SELECT 'Tabla email_filters creada' as status;
SELECT 'Tabla filtered_emails creada' as status;
SELECT COUNT(*) as filtros_predeterminados FROM email_filters;

-- Made with Bob
