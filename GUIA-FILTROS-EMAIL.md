# Guía Completa: Sistema de Filtros de Email

## 📋 Índice
1. [Introducción](#introducción)
2. [Instalación](#instalación)
3. [Tipos de Filtros](#tipos-de-filtros)
4. [Configuración](#configuración)
5. [Ejemplos de Uso](#ejemplos-de-uso)
6. [Gestión de Filtros](#gestión-de-filtros)
7. [Monitoreo](#monitoreo)
8. [Mejores Prácticas](#mejores-prácticas)

---

## 🎯 Introducción

El sistema de filtros de email permite **bloquear automáticamente** correos no deseados como:
- ✉️ Spam y correos masivos
- 📢 Promociones y marketing
- 🤖 Notificaciones automáticas (redes sociales, etc.)
- 🚫 Emails de dominios específicos
- ⚠️ Phishing y correos sospechosos

### ¿Cómo Funciona?

1. **Email llega** a la casilla de correo
2. **Sistema verifica** contra los filtros configurados (por prioridad)
3. **Acción automática:**
   - ✅ **Allow (Whitelist):** Crea ticket siempre
   - ❌ **Block:** No crea ticket, registra en log
   - ⚠️ **Mark Spam:** Marca como spam, no crea ticket

---

## 🔧 Instalación

### Paso 1: Ejecutar el Instalador

```bash
php install-email-filters.php
```

Esto creará:
- ✅ Tabla `email_filters` (configuración de filtros)
- ✅ Tabla `filtered_emails` (log de emails filtrados)
- ✅ Filtros predeterminados (spam común, marketing, etc.)

### Paso 2: Verificar Instalación

```sql
-- Verificar tablas creadas
SHOW TABLES LIKE '%filter%';

-- Ver filtros instalados
SELECT * FROM email_filters ORDER BY priority DESC;

-- Ver estructura
DESCRIBE email_filters;
DESCRIBE filtered_emails;
```

### Paso 3: Probar el Sistema

```bash
# Enviar email de prueba desde una cuenta de spam
# Verificar que no se crea ticket
php run-email-checker.php

# Ver emails filtrados
SELECT * FROM filtered_emails ORDER BY filtered_at DESC LIMIT 10;
```

---

## 📝 Tipos de Filtros

### 1. `sender_email` - Email del Remitente (Contiene)

Filtra si el email del remitente **contiene** el valor especificado.

**Ejemplo:**
```
Valor: noreply@
Bloquea: noreply@empresa.com, noreply@marketing.com, etc.
```

**Uso común:**
- Bloquear emails automáticos: `noreply@`, `no-reply@`
- Bloquear usuarios específicos: `spam@ejemplo.com`

### 2. `sender_domain` - Dominio del Remitente

Filtra por el **dominio completo** del email.

**Ejemplo:**
```
Valor: mailchimp.com
Bloquea: cualquier@mailchimp.com, info@mailchimp.com
```

**Uso común:**
- Bloquear plataformas de marketing: `mailchimp.com`, `sendgrid.net`
- Bloquear redes sociales: `facebookmail.com`, `twitter.com`

### 3. `subject_keyword` - Palabra Clave en Asunto

Filtra si el **asunto** contiene la palabra/frase especificada.

**Ejemplo:**
```
Valor: viagra
Bloquea: "Compre viagra ahora", "VIAGRA barato"
```

**Uso común:**
- Palabras de spam: `viagra`, `casino`, `lottery`
- Frases de phishing: `urgent action required`, `verify your account`

### 4. `body_keyword` - Palabra Clave en Cuerpo

Filtra si el **cuerpo del mensaje** contiene la palabra/frase.

**Ejemplo:**
```
Valor: click here now
Bloquea: mensajes con "click here now" en el contenido
```

**Uso común:**
- Frases de spam en el contenido
- URLs sospechosas

### 5. `sender_blacklist` - Lista Negra Exacta

Bloquea un **email específico exacto**.

**Ejemplo:**
```
Valor: spammer@ejemplo.com
Bloquea: SOLO spammer@ejemplo.com (exacto)
```

**Uso común:**
- Bloquear remitentes problemáticos específicos
- Lista negra manual

### 6. `sender_whitelist` - Lista Blanca (Siempre Permite)

**Siempre permite** emails de este remitente, ignorando otros filtros.

**Ejemplo:**
```
Valor: cliente-vip@empresa.com
Permite: SIEMPRE crea ticket, sin importar otros filtros
```

**Uso común:**
- Clientes VIP
- Emails internos importantes
- Dominios de confianza

---

## ⚙️ Configuración

### Estructura de un Filtro

```sql
INSERT INTO email_filters (
    name,              -- Nombre descriptivo
    filter_type,       -- Tipo de filtro (ver arriba)
    filter_value,      -- Valor a filtrar
    action,            -- block | allow | mark_spam
    priority,          -- 0-100 (mayor = se evalúa primero)
    active,            -- 1 = activo, 0 = inactivo
    case_sensitive,    -- 1 = sensible a mayúsculas, 0 = no
    notes              -- Notas opcionales
) VALUES (
    'Bloquear Spam Casino',
    'subject_keyword',
    'casino',
    'block',
    80,
    1,
    0,
    'Palabra común en spam de casinos'
);
```

### Prioridad de Filtros

Los filtros se evalúan en orden de **prioridad descendente**:

```
Prioridad 100: Whitelist (siempre permite)
Prioridad 90-95: Filtros críticos (mailer-daemon, etc.)
Prioridad 80-89: Spam obvio (viagra, casino, etc.)
Prioridad 70-79: Marketing y promociones
Prioridad 60-69: Redes sociales
Prioridad 0-59: Filtros personalizados
```

**Importante:** Si un filtro de **whitelist** coincide, se permite inmediatamente sin evaluar otros filtros.

---

## 💡 Ejemplos de Uso

### Ejemplo 1: Bloquear Todo el Marketing

```sql
-- Bloquear dominios de marketing comunes
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Marketing: Mailchimp', 'sender_domain', 'mailchimp.com', 'block', 70),
('Marketing: SendGrid', 'sender_domain', 'sendgrid.net', 'block', 70),
('Marketing: Constant Contact', 'sender_domain', 'constantcontact.com', 'block', 70);

-- Bloquear palabras clave de marketing
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Marketing: Unsubscribe', 'body_keyword', 'unsubscribe', 'block', 65),
('Marketing: Newsletter', 'subject_keyword', 'newsletter', 'block', 65);
```

### Ejemplo 2: Whitelist para Clientes VIP

```sql
-- Permitir siempre emails de clientes importantes
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('VIP: Cliente A', 'sender_whitelist', 'clientea@empresa.com', 'allow', 100),
('VIP: Cliente B', 'sender_whitelist', 'clienteb@empresa.com', 'allow', 100),
('VIP: Dominio Corporativo', 'sender_domain', 'corporativo.com', 'allow', 100);
```

### Ejemplo 3: Bloquear Notificaciones de Redes Sociales

```sql
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Social: Facebook', 'sender_domain', 'facebookmail.com', 'block', 60),
('Social: Twitter', 'sender_domain', 'twitter.com', 'block', 60),
('Social: LinkedIn', 'sender_domain', 'linkedin.com', 'block', 60),
('Social: Instagram', 'sender_domain', 'instagram.com', 'block', 60);
```

### Ejemplo 4: Filtro Temporal

```sql
-- Bloquear temporalmente un remitente problemático
INSERT INTO email_filters (name, filter_type, filter_value, action, priority, active) VALUES
('Temporal: Remitente Problemático', 'sender_email', 'problema@ejemplo.com', 'block', 50, 1);

-- Desactivar después
UPDATE email_filters SET active = 0 WHERE name = 'Temporal: Remitente Problemático';
```

---

## 🛠️ Gestión de Filtros

### Usando SQL Directo

```sql
-- Ver todos los filtros
SELECT * FROM email_filters ORDER BY priority DESC, name;

-- Ver solo filtros activos
SELECT * FROM email_filters WHERE active = 1 ORDER BY priority DESC;

-- Activar/Desactivar filtro
UPDATE email_filters SET active = 1 WHERE id = 5;
UPDATE email_filters SET active = 0 WHERE id = 5;

-- Modificar prioridad
UPDATE email_filters SET priority = 95 WHERE id = 5;

-- Eliminar filtro
DELETE FROM email_filters WHERE id = 5;
```

### Usando la API (Requiere autenticación de admin)

```javascript
// Obtener todos los filtros
fetch('/api/email-filters.php?action=list')
    .then(r => r.json())
    .then(data => console.log(data.filters));

// Crear nuevo filtro
fetch('/api/email-filters.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        name: 'Mi Filtro',
        filter_type: 'sender_domain',
        filter_value: 'spam.com',
        action: 'block',
        priority: 70
    })
});

// Actualizar filtro
fetch('/api/email-filters.php', {
    method: 'PUT',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({
        id: 5,
        active: 0
    })
});

// Eliminar filtro
fetch('/api/email-filters.php', {
    method: 'DELETE',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({id: 5})
});
```

### Usando PHP

```php
require_once 'classes/EmailFilter.php';
$filter = new EmailFilter();

// Crear filtro
$filter->createFilter([
    'name' => 'Mi Filtro',
    'filter_type' => 'sender_domain',
    'filter_value' => 'spam.com',
    'action' => 'block',
    'priority' => 70
]);

// Obtener todos
$filters = $filter->getAllFilters();

// Actualizar
$filter->updateFilter(5, ['active' => 0]);

// Eliminar
$filter->deleteFilter(5);
```

---

## 📊 Monitoreo

### Ver Emails Filtrados Recientemente

```sql
SELECT 
    fe.id,
    fe.from_email,
    fe.subject,
    ef.name as filter_name,
    fe.filter_reason,
    fe.action_taken,
    fe.filtered_at
FROM filtered_emails fe
LEFT JOIN email_filters ef ON fe.filter_id = ef.id
ORDER BY fe.filtered_at DESC
LIMIT 50;
```

### Estadísticas de Filtrado

```sql
-- Emails filtrados por filtro (últimos 30 días)
SELECT 
    ef.name,
    ef.filter_type,
    COUNT(fe.id) as emails_blocked,
    MAX(fe.filtered_at) as last_used
FROM email_filters ef
LEFT JOIN filtered_emails fe ON ef.id = fe.filter_id 
    AND fe.filtered_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
WHERE ef.active = 1
GROUP BY ef.id, ef.name, ef.filter_type
ORDER BY emails_blocked DESC;
```

### Remitentes Más Bloqueados

```sql
SELECT 
    from_email,
    COUNT(*) as times_blocked,
    MAX(filtered_at) as last_blocked
FROM filtered_emails
WHERE filtered_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
GROUP BY from_email
ORDER BY times_blocked DESC
LIMIT 20;
```

### Usando la API

```javascript
// Obtener estadísticas
fetch('/api/email-filters.php?action=stats&days=30')
    .then(r => r.json())
    .then(data => console.log(data.stats));

// Ver emails filtrados
fetch('/api/email-filters.php?action=filtered&limit=50')
    .then(r => r.json())
    .then(data => console.log(data.filtered_emails));
```

---

## ✅ Mejores Prácticas

### 1. Usar Prioridades Correctamente

```
100: Whitelist (clientes VIP, dominio propio)
90-95: Filtros críticos (errores de sistema)
80-89: Spam obvio
70-79: Marketing
60-69: Redes sociales
0-59: Filtros personalizados
```

### 2. Empezar Conservador

- ✅ Comience con filtros obvios (noreply@, mailer-daemon)
- ✅ Monitoree los emails filtrados durante una semana
- ✅ Agregue filtros gradualmente según necesidad
- ❌ No bloquee dominios completos sin verificar

### 3. Usar Whitelist para Proteger Clientes Importantes

```sql
-- Siempre permitir dominio propio
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Whitelist: Dominio Propio', 'sender_domain', 'miempresa.com', 'allow', 100);

-- Clientes VIP
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Whitelist: Cliente VIP', 'sender_email', 'vip@cliente.com', 'allow', 100);
```

### 4. Revisar Regularmente los Emails Filtrados

```sql
-- Revisar semanalmente
SELECT * FROM filtered_emails 
WHERE filtered_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
ORDER BY filtered_at DESC;
```

### 5. Documentar Filtros Personalizados

```sql
-- Siempre agregar notas explicativas
INSERT INTO email_filters (..., notes) VALUES
(..., 'Bloqueado por solicitud del cliente X el 2026-06-04');
```

### 6. Probar Antes de Activar

```sql
-- Crear filtro inactivo primero
INSERT INTO email_filters (..., active) VALUES (..., 0);

-- Probar manualmente
-- Activar después
UPDATE email_filters SET active = 1 WHERE id = X;
```

### 7. Mantener Filtros Actualizados

- 🔄 Revisar mensualmente la efectividad
- 🗑️ Eliminar filtros obsoletos
- ➕ Agregar nuevos según patrones detectados

---

## 🚨 Solución de Problemas

### Problema: Email legítimo fue bloqueado

**Solución:**
```sql
-- 1. Verificar qué filtro lo bloqueó
SELECT * FROM filtered_emails WHERE from_email = 'email@ejemplo.com';

-- 2. Desactivar el filtro problemático
UPDATE email_filters SET active = 0 WHERE id = X;

-- 3. O agregar a whitelist
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Whitelist: Email Legítimo', 'sender_email', 'email@ejemplo.com', 'allow', 100);
```

### Problema: Spam sigue pasando

**Solución:**
```sql
-- 1. Identificar el patrón del spam
SELECT from_email, subject FROM filtered_emails WHERE action_taken = 'allowed';

-- 2. Crear filtro específico
INSERT INTO email_filters (name, filter_type, filter_value, action, priority) VALUES
('Spam: Patrón Detectado', 'subject_keyword', 'palabra_spam', 'block', 80);
```

### Problema: Demasiados emails bloqueados

**Solución:**
```sql
-- Revisar filtros más agresivos
SELECT * FROM email_filters WHERE priority > 70 AND active = 1;

-- Desactivar temporalmente
UPDATE email_filters SET active = 0 WHERE priority > 80;
```

---

## 📚 Recursos Adicionales

- **Clase PHP:** `classes/EmailFilter.php`
- **API:** `api/email-filters.php`
- **Instalador:** `install-email-filters.php`
- **SQL:** `install/create-email-filters-table.sql`

---

**Fecha de creación:** 2026-06-04  
**Versión:** 1.0  
**Autor:** Sistema de Tickets - Bob
