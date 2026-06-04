# Guía Completa: Sistema de Notificaciones por Email a Clientes

## 📋 Índice
1. [Introducción](#introducción)
2. [Instalación](#instalación)
3. [Tipos de Notificaciones](#tipos-de-notificaciones)
4. [Uso de la API](#uso-de-la-api)
5. [Personalización](#personalización)
6. [Monitoreo](#monitoreo)
7. [Solución de Problemas](#solución-de-problemas)

---

## 🎯 Introducción

El sistema de notificaciones por email envía automáticamente correos a los clientes cuando:
- ✉️ Se agrega un nuevo comentario a su ticket
- 🔄 Cambia el estado de su ticket
- 👤 Se asigna un técnico a su ticket
- ✅ Su ticket es marcado como resuelto

### Características

- ✅ **Automático:** Se envía al realizar acciones en tickets
- ✅ **Personalizado:** Emails HTML profesionales con información del ticket
- ✅ **Configurable:** Puede habilitarse/deshabilitarse globalmente
- ✅ **Rastreable:** Log completo de todas las notificaciones enviadas
- ✅ **Inteligente:** No envía notificaciones para comentarios internos

---

## 🔧 Instalación

### Paso 1: Ejecutar el Instalador

```bash
php install-notifications-system.php
```

Esto creará:
- ✅ Tabla `email_notifications_log` (log de notificaciones)
- ✅ Vista `notification_stats` (estadísticas)
- ✅ Verificará configuración del sistema

### Paso 2: Verificar Instalación

```sql
-- Verificar tabla creada
DESCRIBE email_notifications_log;

-- Verificar que las notificaciones están habilitadas
SELECT * FROM system_settings WHERE setting_key = 'email_notifications';
```

### Paso 3: Configurar Cuenta de Email

Asegúrese de tener al menos una cuenta de email activa configurada:

```sql
SELECT * FROM email_accounts WHERE active = 1;
```

Si no tiene ninguna, configure una en `settings.html` o mediante SQL.

---

## 📧 Tipos de Notificaciones

### 1. Nuevo Comentario

**Cuándo se envía:** Al agregar un comentario público (no interno) a un ticket

**Contenido del email:**
- Número y asunto del ticket
- Estado actual del ticket
- Texto del comentario
- Nombre del autor
- Botón para ver el ticket completo

**Código:**
```php
require_once 'classes/TicketNotifier.php';
$notifier = new TicketNotifier();

$result = $notifier->notifyNewComment($ticketId, $commentId);
```

**Ejemplo de uso en API:**
```javascript
fetch('/api/ticket-actions.php?action=add_comment', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        ticket_id: 123,
        comment: 'Estamos trabajando en su solicitud',
        is_internal: false  // false = notifica al cliente
    })
});
```

### 2. Cambio de Estado

**Cuándo se envía:** Al cambiar el estado del ticket

**Contenido del email:**
- Número y asunto del ticket
- Estado anterior → Estado nuevo (con colores)
- Mensaje explicativo

**Código:**
```php
$result = $notifier->notifyStatusChange($ticketId, 'abierto', 'en_progreso');
```

**Ejemplo de uso en API:**
```javascript
fetch('/api/ticket-actions.php?action=change_status', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        ticket_id: 123,
        new_status: 'en_progreso'
    })
});
```

### 3. Asignación de Técnico

**Cuándo se envía:** Al asignar un técnico al ticket

**Contenido del email:**
- Número y asunto del ticket
- Nombre y email del técnico asignado
- Mensaje de que el equipo está trabajando

**Código:**
```php
$result = $notifier->notifyAssignment($ticketId, $technicianId);
```

**Ejemplo de uso en API:**
```javascript
fetch('/api/ticket-actions.php?action=assign', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        ticket_id: 123,
        technician_id: 5
    })
});
```

### 4. Ticket Resuelto

**Cuándo se envía:** Al marcar el ticket como resuelto

**Contenido del email:**
- Número y asunto del ticket
- Icono de éxito ✓
- Nota de resolución (opcional)
- Mensaje de que puede responder si el problema persiste

**Código:**
```php
$result = $notifier->notifyResolution($ticketId, 'Problema solucionado mediante...');
```

**Ejemplo de uso en API:**
```javascript
fetch('/api/ticket-actions.php?action=resolve', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        ticket_id: 123,
        resolution_note: 'Problema solucionado mediante actualización del sistema'
    })
});
```

---

## 🔌 Uso de la API

### API de Acciones de Tickets

**Endpoint:** `/api/ticket-actions.php`

Todas las acciones envían notificaciones automáticamente.

#### 1. Agregar Comentario

```javascript
POST /api/ticket-actions.php?action=add_comment

Body:
{
    "ticket_id": 123,
    "comment": "Texto del comentario",
    "is_internal": false  // true = no notifica
}

Response:
{
    "success": true,
    "message": "Comentario agregado exitosamente",
    "comment_id": 456,
    "notification": {
        "success": true,
        "message": "Email enviado exitosamente"
    }
}
```

#### 2. Cambiar Estado

```javascript
POST /api/ticket-actions.php?action=change_status

Body:
{
    "ticket_id": 123,
    "new_status": "en_progreso"  // abierto, en_progreso, resuelto, cerrado, pendiente
}

Response:
{
    "success": true,
    "message": "Estado actualizado exitosamente",
    "old_status": "abierto",
    "new_status": "en_progreso",
    "notification": {
        "success": true,
        "message": "Email enviado exitosamente"
    }
}
```

#### 3. Asignar Técnico

```javascript
POST /api/ticket-actions.php?action=assign

Body:
{
    "ticket_id": 123,
    "technician_id": 5
}

Response:
{
    "success": true,
    "message": "Ticket asignado exitosamente",
    "notification": {
        "success": true,
        "message": "Email enviado exitosamente"
    }
}
```

#### 4. Resolver Ticket

```javascript
POST /api/ticket-actions.php?action=resolve

Body:
{
    "ticket_id": 123,
    "resolution_note": "Problema solucionado mediante..."  // opcional
}

Response:
{
    "success": true,
    "message": "Ticket marcado como resuelto",
    "notification": {
        "success": true,
        "message": "Email enviado exitosamente"
    }
}
```

---

## 🎨 Personalización

### Personalizar Plantillas de Email

Las plantillas están en `classes/TicketNotifier.php`:

```php
// Métodos de plantillas:
private function buildCommentEmailBody($ticket, $comment)
private function buildStatusChangeEmailBody($ticket, $oldStatus, $newStatus)
private function buildAssignmentEmailBody($ticket, $technician)
private function buildResolutionEmailBody($ticket, $resolutionNote)
```

**Ejemplo de personalización:**

```php
// En TicketNotifier.php, modificar buildCommentEmailBody:

private function buildCommentEmailBody($ticket, $comment) {
    $systemName = 'Mi Empresa';  // Personalizar nombre
    $primaryColor = '#ff6600';    // Personalizar color
    
    // Agregar logo
    $logo = '<img src="https://miempresa.com/logo.png" alt="Logo" style="max-width: 200px;">';
    
    // Modificar HTML según necesidades...
}
```

### Configurar Remitente

El sistema usa la primera cuenta de email activa. Para especificar una cuenta:

```php
// En TicketNotifier.php, modificar getDefaultEmailAccount():

private function getDefaultEmailAccount() {
    // Usar cuenta específica
    return 14;  // ID de la cuenta deseada
    
    // O buscar por nombre
    $stmt = $this->db->query("
        SELECT id FROM email_accounts 
        WHERE name = 'Soporte' AND active = 1 
        LIMIT 1
    ");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['id'] : null;
}
```

### Habilitar/Deshabilitar Notificaciones

```sql
-- Deshabilitar todas las notificaciones
UPDATE system_settings 
SET setting_value = '0' 
WHERE setting_key = 'email_notifications';

-- Habilitar notificaciones
UPDATE system_settings 
SET setting_value = '1' 
WHERE setting_key = 'email_notifications';
```

---

## 📊 Monitoreo

### Ver Notificaciones Enviadas

```sql
-- Últimas 50 notificaciones
SELECT 
    enl.*,
    t.ticket_number,
    t.subject
FROM email_notifications_log enl
JOIN tickets t ON enl.ticket_id = t.id
ORDER BY enl.sent_at DESC
LIMIT 50;
```

### Estadísticas por Tipo

```sql
-- Notificaciones por tipo (últimos 30 días)
SELECT 
    notification_type,
    COUNT(*) as total,
    SUM(CASE WHEN success = 1 THEN 1 ELSE 0 END) as exitosas,
    SUM(CASE WHEN success = 0 THEN 1 ELSE 0 END) as fallidas
FROM email_notifications_log
WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY notification_type;
```

### Notificaciones Fallidas

```sql
-- Ver notificaciones que fallaron
SELECT 
    enl.*,
    t.ticket_number,
    t.subject
FROM email_notifications_log enl
JOIN tickets t ON enl.ticket_id = t.id
WHERE enl.success = 0
ORDER BY enl.sent_at DESC;
```

### Usar la Vista de Estadísticas

```sql
-- Estadísticas diarias
SELECT * FROM notification_stats
WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
ORDER BY date DESC, notification_type;
```

---

## 🔧 Solución de Problemas

### Problema: No se envían notificaciones

**Verificar:**

1. **Notificaciones habilitadas:**
```sql
SELECT * FROM system_settings WHERE setting_key = 'email_notifications';
-- Debe ser '1'
```

2. **Cuenta de email activa:**
```sql
SELECT * FROM email_accounts WHERE active = 1;
-- Debe haber al menos una
```

3. **Configuración SMTP correcta:**
```php
// Probar envío manual
require_once 'classes/SMTPSender.php';
$smtp = new SMTPSender();
$result = $smtp->sendEmail(
    14,  // ID de cuenta
    'test@ejemplo.com',
    'Prueba',
    'Contenido de prueba'
);
print_r($result);
```

4. **Revisar logs:**
```sql
SELECT * FROM email_notifications_log 
WHERE success = 0 
ORDER BY sent_at DESC 
LIMIT 10;
```

### Problema: Cliente no recibe emails

**Verificar:**

1. **Email del cliente correcto:**
```sql
SELECT client_email FROM tickets WHERE id = 123;
```

2. **Carpeta de spam del cliente**

3. **Logs del servidor SMTP**

4. **Probar envío directo:**
```php
$notifier = new TicketNotifier();
$result = $notifier->notifyNewComment(123, 456);
print_r($result);
```

### Problema: Emails se envían pero no se registran

**Solución:**

Verificar que la tabla existe:
```sql
SHOW TABLES LIKE 'email_notifications_log';
```

Si no existe, ejecutar:
```bash
php install-notifications-system.php
```

---

## 📝 Ejemplos Completos

### Ejemplo 1: Flujo Completo de Ticket

```php
// 1. Cliente envía email → Ticket creado automáticamente
// (No se envía notificación, el cliente ya sabe que envió el email)

// 2. Técnico asigna el ticket a sí mismo
$notifier->notifyAssignment($ticketId, $technicianId);
// → Cliente recibe: "Su ticket ha sido asignado a Juan Pérez"

// 3. Técnico cambia estado a "en progreso"
$notifier->notifyStatusChange($ticketId, 'abierto', 'en_progreso');
// → Cliente recibe: "Estado cambió de 'abierto' a 'en progreso'"

// 4. Técnico agrega comentario
$notifier->notifyNewComment($ticketId, $commentId);
// → Cliente recibe: "Juan Pérez comentó: Estamos trabajando en su solicitud..."

// 5. Técnico resuelve el ticket
$notifier->notifyResolution($ticketId, 'Problema solucionado mediante actualización');
// → Cliente recibe: "Su ticket ha sido resuelto ✓"
```

### Ejemplo 2: Integración en Frontend

```javascript
// En ticket-detail.html o similar

// Agregar comentario con notificación
async function addComment(ticketId, comment, isInternal) {
    const response = await fetch('/api/ticket-actions.php?action=add_comment', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            ticket_id: ticketId,
            comment: comment,
            is_internal: isInternal
        })
    });
    
    const result = await response.json();
    
    if (result.success) {
        alert('Comentario agregado');
        if (result.notification.success) {
            console.log('Cliente notificado por email');
        }
    }
}

// Cambiar estado con notificación
async function changeStatus(ticketId, newStatus) {
    const response = await fetch('/api/ticket-actions.php?action=change_status', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            ticket_id: ticketId,
            new_status: newStatus
        })
    });
    
    const result = await response.json();
    
    if (result.success) {
        alert(`Estado cambiado a ${newStatus}`);
        if (result.notification.success) {
            console.log('Cliente notificado por email');
        }
    }
}
```

---

## 🎓 Mejores Prácticas

### 1. Comentarios Internos vs Públicos

```php
// Comentario INTERNO (no notifica al cliente)
$data = [
    'ticket_id' => 123,
    'comment' => 'Nota interna para el equipo',
    'is_internal' => 1  // ← No se envía notificación
];

// Comentario PÚBLICO (notifica al cliente)
$data = [
    'ticket_id' => 123,
    'comment' => 'Hemos identificado el problema',
    'is_internal' => 0  // ← Se envía notificación
];
```

### 2. Agrupar Acciones

Si va a hacer múltiples cambios, considere agruparlos:

```php
// ❌ MAL: Múltiples notificaciones
$notifier->notifyStatusChange($ticketId, 'abierto', 'en_progreso');
$notifier->notifyAssignment($ticketId, $technicianId);
$notifier->notifyNewComment($ticketId, $commentId);
// → Cliente recibe 3 emails

// ✅ MEJOR: Un comentario que resuma todo
$comment = "Su ticket ha sido asignado a Juan Pérez y está en progreso. Estamos trabajando en su solicitud.";
// → Cliente recibe 1 email con toda la información
```

### 3. Mensajes Claros

```php
// ❌ MAL
$comment = "OK";

// ✅ MEJOR
$comment = "Hemos identificado el problema y estamos trabajando en la solución. Le mantendremos informado.";
```

### 4. Notas de Resolución

```php
// ❌ MAL
$notifier->notifyResolution($ticketId);

// ✅ MEJOR
$notifier->notifyResolution($ticketId, 
    "El problema se solucionó actualizando el sistema a la versión 2.0. " .
    "Si experimenta algún inconveniente, no dude en contactarnos."
);
```

---

## 📚 Recursos Adicionales

- **Clase Principal:** `classes/TicketNotifier.php`
- **API:** `api/ticket-actions.php`
- **Instalador:** `install-notifications-system.php`
- **SQL:** `install/create-notifications-log-table.sql`

---

**Fecha de creación:** 2026-06-04  
**Versión:** 1.0  
**Estado:** ✅ Implementado y Probado
