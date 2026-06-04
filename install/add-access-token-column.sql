-- Agregar columna access_token a la tabla tickets
-- Este token permite a los clientes ver sus tickets sin iniciar sesión

ALTER TABLE tickets 
ADD COLUMN access_token VARCHAR(64) NULL AFTER email_references,
ADD INDEX idx_access_token (access_token);

-- Generar tokens para tickets existentes
UPDATE tickets 
SET access_token = SHA2(CONCAT(id, ticket_number, client_email, RAND()), 256)
WHERE access_token IS NULL;

-- Made with Bob