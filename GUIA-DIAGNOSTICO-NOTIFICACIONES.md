# 🔍 Guía de Diagnóstico de Notificaciones por Email

## Problema Reportado
Las notificaciones no se están enviando cuando se modifica el estado del ticket o se agregan comentarios.

## Scripts de Diagnóstico Creados

### 1. test-notification-system.php
**Propósito:** Verificar la configuración completa del sistema de notificaciones

**Ejecutar:** Abrir en navegador `http://tu-dominio/test-notification-system.php`

**Verifica:**
- ✅ Conexión a base de datos
- ✅ Configuración de notificaciones habilitada
- ✅ Cuentas de email SMTP activas
- ✅ Tabla de log de notificaciones
- ✅ Tickets disponibles para prueba
- ✅ Instanciación de TicketNotifier

### 2. test-send-notification.php
**Propósito:** Probar el envío real de una notificación

**Ejecutar:** Abrir en navegador `http://tu-dominio/test-send-notification.php`

**Hace:**
- Crea un comentario de prueba en el último ticket
- Intenta enviar la notificación
- Muestra el resultado detallado y errores

## Checklist de Verificación

### ✅ Requisitos Básicos

1. **Cuenta SMTP Configurada**
   - Ir a: `settings.html` → Pestaña "Cuentas de Email"
   - Verificar que hay al menos una cuenta activa
   - Probar conexión SMTP

2. **Notificaciones Habilitadas**
   - Ir a: `settings.html` → Pestaña "Sistema"
   - Verificar que "Notificaciones por Email" está activado

3. **Tabla de Log Creada**
   ```sql
   -- Ejecutar si no existe:
   CREATE TABLE IF NOT EXISTS email_notifications_log (
       id INT AUTO_INCREMENT PRIMARY KEY,
       ticket_id INT NOT NULL,
       recipient VARCHAR(255) NOT NULL,
       notification_type VARCHAR(50) NOT NULL,
       related_id INT NULL,
       details TEXT NULL,
       sent_at DATETIME NOT NULL,
       INDEX idx_ticket (ticket_id),
       INDEX idx_sent_at (sent_at)
   );
   ```

4. **Ticket con Email de Cliente**
   - El ticket DEBE tener un `client_email` válido
   - Verificar en la base de datos:
   ```sql
   SELECT id, ticket_number, client_email FROM tickets WHERE id = [ID_TICKET];
   ```

### 🔍 Causas Comunes de Fallo

#### 1. Notificaciones Deshabilitadas
**Síntoma:** Retorna `['success' => false, 'message' => 'Notificaciones deshabilitadas']`

**Solución:**
- Ir a `settings.html`
- Activar "Notificaciones por Email"
- Guardar configuración

#### 2. Sin Cuenta de Email Activa
**Síntoma:** Retorna `['success' => false, 'message' => 'No hay cuenta de email configurada']`

**Solución:**
- Ir a `settings.html` → "Cuentas de Email"
- Agregar cuenta SMTP
- Marcar como "Activa"
- Probar conexión

#### 3. Ticket sin Email de Cliente
**Síntoma:** Retorna `['success' => false, 'message' => 'Ticket no encontrado']` o email vacío

**Solución:**
- Verificar que el ticket tiene `client_email` en la base de datos
- Si falta, actualizar:
```sql
UPDATE tickets SET client_email = 'cliente@ejemplo.com' WHERE id = [ID_TICKET];
```

#### 4. Comentario Marcado como Interno
**Síntoma:** No se envía notificación pero no hay error

**Explicación:** Los comentarios internos NO generan notificaciones (comportamiento esperado)

**Verificar:**
- Al agregar comentario, NO marcar checkbox "Comentario interno"

#### 5. Error de Conexión SMTP
**Síntoma:** Error al enviar email

**Solución:**
- Verificar credenciales SMTP
- Verificar host y puerto
- Verificar que el servidor permite conexiones SMTP
- Revisar logs de PHP para detalles

### 📋 Pasos de Diagnóstico

1. **Ejecutar test-notification-system.php**
   - Anotar todos los ❌ y ⚠️
   - Corregir problemas encontrados

2. **Ejecutar test-send-notification.php**
   - Ver resultado detallado
   - Si falla, revisar mensaje de error específico

3. **Revisar Logs de PHP**
   - Ubicación típica: `/var/log/php/error.log` o según configuración
   - Buscar líneas con "notification" o "email"

4. **Verificar en Base de Datos**
   ```sql
   -- Ver últimas notificaciones enviadas
   SELECT * FROM email_notifications_log ORDER BY sent_at DESC LIMIT 10;
   
   -- Ver configuración
   SELECT * FROM system_settings WHERE setting_key LIKE '%email%';
   
   -- Ver cuentas activas
   SELECT * FROM email_accounts WHERE active = 1;
   ```

5. **Probar Manualmente en ticket-detail.php**
   - Ir a un ticket existente
   - Agregar un comentario público (sin marcar "interno")
   - Verificar mensaje de confirmación
   - Revisar si dice "Notificación enviada al cliente"

### 🐛 Debug Adicional

Si después de todo sigue sin funcionar, agregar debug temporal en `ticket-detail.php`:

```php
// Después de la línea que llama a notifyNewComment
var_dump($notificationResult);
error_log("Notification Result: " . print_r($notificationResult, true));
```

Esto mostrará exactamente qué está retornando el método.

### 📧 Verificar Email Recibido

Si el sistema dice que envió pero el cliente no recibe:

1. **Revisar carpeta de SPAM**
2. **Verificar email del cliente es correcto**
3. **Probar con otro email (Gmail, Outlook)**
4. **Verificar logs del servidor SMTP**
5. **Verificar que el servidor no está en blacklist**

## Solución Rápida

Si todo está configurado pero no funciona, ejecutar en orden:

```bash
# 1. Verificar sistema
http://tu-dominio/test-notification-system.php

# 2. Probar envío
http://tu-dominio/test-send-notification.php

# 3. Si ambos funcionan, el problema está en ticket-detail.php
# Revisar que el código modificado se guardó correctamente
```

## Contacto de Soporte

Si después de seguir esta guía el problema persiste:
1. Capturar pantalla de test-notification-system.php
2. Capturar pantalla de test-send-notification.php
3. Copiar últimas líneas del log de PHP
4. Proporcionar esta información para análisis detallado