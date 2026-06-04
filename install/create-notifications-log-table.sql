-- ============================================
-- Tabla de Log de Notificaciones por Email
-- ============================================
-- Registra todas las notificaciones enviadas a clientes

CREATE TABLE IF NOT EXISTS `email_notifications_log` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `ticket_id` INT NOT NULL COMMENT 'ID del ticket relacionado',
  `recipient` VARCHAR(255) NOT NULL COMMENT 'Email del destinatario',
  `notification_type` ENUM('comment', 'status_change', 'assignment', 'resolution', 'new_ticket') NOT NULL COMMENT 'Tipo de notificación',
  `related_id` INT DEFAULT NULL COMMENT 'ID relacionado (comment_id, etc.)',
  `details` TEXT COMMENT 'Detalles adicionales',
  `sent_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y hora de envío',
  `success` TINYINT(1) DEFAULT 1 COMMENT 'Si el envío fue exitoso',
  `error_message` TEXT COMMENT 'Mensaje de error si falló',
  PRIMARY KEY (`id`),
  KEY `idx_ticket` (`ticket_id`),
  KEY `idx_recipient` (`recipient`),
  KEY `idx_type` (`notification_type`),
  KEY `idx_sent_at` (`sent_at`),
  FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Log de notificaciones por email enviadas';

-- ============================================
-- Vista para estadísticas de notificaciones
-- ============================================

CREATE OR REPLACE VIEW `notification_stats` AS
SELECT 
    notification_type,
    COUNT(*) as total_sent,
    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as successful,
    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as failed,
    DATE(sent_at) as date
FROM email_notifications_log
GROUP BY notification_type, DATE(sent_at)
ORDER BY date DESC, notification_type;

-- ============================================
-- Verificación
-- ============================================

SELECT 'Tabla email_notifications_log creada' as status;
SELECT 'Vista notification_stats creada' as status;

-- Made with Bob
