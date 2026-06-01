-- Migración: Tabla de Clientes
-- Descripción: Gestión centralizada de clientes del sistema
-- Fecha: 2026-05-31

-- Crear tabla clients
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int NOT NULL AUTO_INCREMENT,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `notes` text,
  `active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `active` (`active`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `fk_clients_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Agregar columna client_id a tickets si no existe
SET @dbname = DATABASE();
SET @tablename = 'tickets';
SET @columnname = 'client_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' INT NULL AFTER category_id, ADD KEY idx_client_id (client_id), ADD CONSTRAINT fk_tickets_client FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Migrar datos existentes de tickets a clients
INSERT INTO clients (email, full_name, created_at)
SELECT DISTINCT 
    client_email,
    COALESCE(client_name, client_email) as full_name,
    MIN(created_at) as created_at
FROM tickets
WHERE client_email IS NOT NULL
  AND client_email NOT IN (SELECT email FROM clients)
GROUP BY client_email
ON DUPLICATE KEY UPDATE email = email;

-- Actualizar tickets con client_id
UPDATE tickets t
INNER JOIN clients c ON t.client_email = c.email
SET t.client_id = c.id
WHERE t.client_id IS NULL;

-- Mensaje de éxito
SELECT 'Migración completada: Tabla clients creada y datos migrados' as message;

-- Made with Bob
