-- ========================================
-- MIGRACIÓN PASO 2: ÍNDICES Y CLAVES
-- Base de datos: ticket_system
-- SitioHost Compatible
-- ========================================

-- Configuración inicial
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- Usar la base de datos
USE ticket_system;

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: users
-- ========================================
ALTER TABLE `users`
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_active` (`active`);

-- ========================================
-- ÍNDICES: categories
-- ========================================
ALTER TABLE `categories`
  ADD KEY `idx_active` (`active`);

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: clients
-- ========================================
ALTER TABLE `clients`
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `active` (`active`),
  ADD KEY `created_by` (`created_by`);

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: tickets
-- ========================================
ALTER TABLE `tickets`
  ADD UNIQUE KEY `ticket_number` (`ticket_number`),
  ADD KEY `idx_ticket_number` (`ticket_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_client_email` (`client_email`),
  ADD KEY `idx_assigned` (`assigned_to`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_email_message_id` (`email_message_id`),
  ADD KEY `idx_created_from_email` (`created_from_email`),
  ADD KEY `idx_client_id` (`client_id`),
  ADD KEY `idx_email_references` (`email_message_id`,`email_in_reply_to`);

-- Índice FULLTEXT para búsqueda (puede fallar en algunas versiones de MySQL)
-- Si da error, comentar esta línea
ALTER TABLE `tickets`
  ADD FULLTEXT KEY `idx_fulltext_search` (`subject`,`description`);

-- ========================================
-- ÍNDICES: comments
-- ========================================
ALTER TABLE `comments`
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_ticket` (`ticket_id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_internal` (`is_internal`),
  ADD KEY `idx_email_message_id` (`email_message_id`),
  ADD KEY `idx_email_from` (`email_from`);

-- ========================================
-- ÍNDICES: attachments
-- ========================================
ALTER TABLE `attachments`
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_ticket` (`ticket_id`),
  ADD KEY `idx_comment` (`comment_id`);

-- ========================================
-- ÍNDICES: ticket_history
-- ========================================
ALTER TABLE `ticket_history`
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_ticket` (`ticket_id`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_action` (`action`);

-- ========================================
-- ÍNDICES: notifications
-- ========================================
ALTER TABLE `notifications`
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_created` (`created_at`);

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: email_accounts
-- ========================================
ALTER TABLE `email_accounts`
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `default_category_id` (`default_category_id`),
  ADD KEY `auto_assign_to` (`auto_assign_to`),
  ADD KEY `idx_email` (`email`);

-- ========================================
-- ÍNDICES: email_log
-- ========================================
ALTER TABLE `email_log`
  ADD KEY `ticket_id` (`ticket_id`),
  ADD KEY `idx_message_id` (`message_id`),
  ADD KEY `idx_email_account` (`email_account_id`),
  ADD KEY `idx_processed` (`processed_at`);

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: processed_emails
-- ========================================
ALTER TABLE `processed_emails`
  ADD UNIQUE KEY `unique_message` (`email_account_id`,`message_id`),
  ADD KEY `idx_ticket` (`ticket_id`);

-- ========================================
-- ÍNDICES Y CLAVES ÚNICAS: system_settings
-- ========================================
ALTER TABLE `system_settings`
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_key` (`setting_key`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_updated_by` (`updated_by`);

-- ========================================
-- CLAVES FORÁNEAS: clients
-- ========================================
ALTER TABLE `clients`
  ADD CONSTRAINT `fk_clients_created_by` 
    FOREIGN KEY (`created_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: tickets
-- ========================================
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_tickets_category` 
    FOREIGN KEY (`category_id`) 
    REFERENCES `categories` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_client` 
    FOREIGN KEY (`client_id`) 
    REFERENCES `clients` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_assigned` 
    FOREIGN KEY (`assigned_to`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: comments
-- ========================================
ALTER TABLE `comments`
  ADD CONSTRAINT `fk_comments_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_comments_user` 
    FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: attachments
-- ========================================
ALTER TABLE `attachments`
  ADD CONSTRAINT `fk_attachments_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attachments_comment` 
    FOREIGN KEY (`comment_id`) 
    REFERENCES `comments` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_attachments_user` 
    FOREIGN KEY (`uploaded_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: ticket_history
-- ========================================
ALTER TABLE `ticket_history`
  ADD CONSTRAINT `fk_history_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_history_user` 
    FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: notifications
-- ========================================
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` 
    FOREIGN KEY (`user_id`) 
    REFERENCES `users` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: email_accounts
-- ========================================
ALTER TABLE `email_accounts`
  ADD CONSTRAINT `fk_email_accounts_category` 
    FOREIGN KEY (`default_category_id`) 
    REFERENCES `categories` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_email_accounts_user` 
    FOREIGN KEY (`auto_assign_to`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: email_log
-- ========================================
ALTER TABLE `email_log`
  ADD CONSTRAINT `fk_email_log_account` 
    FOREIGN KEY (`email_account_id`) 
    REFERENCES `email_accounts` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_email_log_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: processed_emails
-- ========================================
ALTER TABLE `processed_emails`
  ADD CONSTRAINT `fk_processed_emails_account` 
    FOREIGN KEY (`email_account_id`) 
    REFERENCES `email_accounts` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_processed_emails_ticket` 
    FOREIGN KEY (`ticket_id`) 
    REFERENCES `tickets` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- CLAVES FORÁNEAS: system_settings
-- ========================================
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_system_settings_user` 
    FOREIGN KEY (`updated_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE;

-- ========================================
-- FIN PASO 2
-- ========================================

-- Made with Bob
