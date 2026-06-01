-- Script para corregir la tabla system_settings
-- Agrega las columnas faltantes: category y updated_by

USE ticket_system;

-- Agregar columna category si no existe
ALTER TABLE `system_settings` 
ADD COLUMN IF NOT EXISTS `category` varchar(50) DEFAULT 'general' AFTER `setting_type`;

-- Agregar columna updated_by si no existe
ALTER TABLE `system_settings` 
ADD COLUMN IF NOT EXISTS `updated_by` int DEFAULT NULL AFTER `updated_at`;

-- Agregar índice para category si no existe
ALTER TABLE `system_settings` 
ADD INDEX IF NOT EXISTS `idx_category` (`category`);

-- Agregar índice para updated_by si no existe
ALTER TABLE `system_settings` 
ADD INDEX IF NOT EXISTS `idx_updated_by` (`updated_by`);

-- Agregar foreign key si no existe (puede fallar si ya existe, es normal)
ALTER TABLE `system_settings` 
ADD CONSTRAINT `fk_settings_user` 
FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- Cambiar setting_type a ENUM si es varchar
ALTER TABLE `system_settings` 
MODIFY COLUMN `setting_type` varchar(50) DEFAULT 'string';

SELECT 'Tabla system_settings actualizada correctamente' as message;

-- Made with Bob
