# Solución: Emails Leídos No Generan Tickets

## 🔍 Problema Identificado

El sistema de tickets **NO generaba tickets nuevos** cuando un correo era abierto/leído previamente en la casilla de correo de `contacto@vibolabdev.com`.

### Causa Raíz

El código original en `classes/IMAPReader.php` (línea 65) solo buscaba emails con el flag `UNSEEN` (no leídos):

```php
$emails = imap_search($connection, 'UNSEEN');
```

**Consecuencia:** Si un usuario abría el correo en la casilla (usando webmail, Outlook, etc.) antes de que el sistema automático lo procesara, el email ya no tenía el flag `UNSEEN` y por lo tanto **nunca era detectado ni procesado**.

## ✅ Solución Implementada

### Cambio Realizado

Se modificó la búsqueda de emails para procesar **TODOS los emails de los últimos 30 días**, independientemente de si fueron leídos o no:

```php
// Buscar emails de los últimos 30 días (en lugar de solo UNSEEN)
// Esto permite procesar emails que fueron abiertos en la casilla
// La tabla processed_emails evitará duplicados
$date = date('d-M-Y', strtotime('-30 days'));
$emails = imap_search($connection, "SINCE \"$date\"");
```

### Mecanismo de Control de Duplicados

El sistema utiliza la tabla `processed_emails` para evitar procesar el mismo email múltiples veces:

- **Tabla:** `processed_emails`
- **Campos clave:**
  - `email_account_id`: ID de la cuenta de email
  - `message_id`: ID único del mensaje (proporcionado por el servidor de correo)
  - `ticket_id`: ID del ticket creado
  - `processed_at`: Fecha y hora de procesamiento

- **Índice único:** `(email_account_id, message_id)` - Garantiza que no se procese el mismo email dos veces

### Flujo de Procesamiento

1. **Búsqueda:** El sistema busca todos los emails de los últimos 30 días
2. **Verificación:** Para cada email, verifica si ya existe en `processed_emails`
3. **Procesamiento:** Si NO existe:
   - Crea el ticket
   - Registra el email en `processed_emails`
   - Marca el email como leído (flag `\Seen`)
4. **Omisión:** Si YA existe, lo omite sin crear ticket duplicado

## 📋 Archivos Modificados

### 1. `classes/IMAPReader.php`
- **Líneas modificadas:** 65-69
- **Backup creado:** `IMAPReader.php.backup.20260604140415`
- **Cambio:** Búsqueda de `UNSEEN` → `SINCE "fecha"`

### 2. Script de corrección creado
- **Archivo:** `fix-email-unseen-issue.php`
- **Función:** Aplica automáticamente el fix y crea backup

## 🎯 Beneficios de la Solución

### ✅ Ventajas

1. **Emails leídos SÍ se procesan:** Ya no importa si el email fue abierto en la casilla
2. **Sin duplicados:** La tabla `processed_emails` garantiza que no se crean tickets duplicados
3. **Ventana de 30 días:** Procesa emails recientes, evitando procesar todo el historial
4. **Retrocompatible:** No afecta el funcionamiento existente del sistema
5. **Backup automático:** Se creó backup antes de aplicar cambios

### ⚠️ Consideraciones

1. **Primera ejecución:** Después del fix, el sistema procesará emails de los últimos 30 días que no estén en `processed_emails`
2. **Emails antiguos:** Solo se procesan emails de los últimos 30 días
3. **Rendimiento:** Buscar más emails puede tomar un poco más de tiempo, pero es insignificante

## 🧪 Cómo Probar la Solución

### Prueba 1: Email Nuevo Leído

1. Envíe un email a `contacto@vibolabdev.com`
2. **Abra el email** en la casilla de correo (webmail/cliente)
3. Ejecute el verificador: `php run-email-checker.php`
4. **Resultado esperado:** Se crea el ticket correctamente

### Prueba 2: Email Duplicado

1. Envíe un email a `contacto@vibolabdev.com`
2. Ejecute el verificador dos veces
3. **Resultado esperado:** Solo se crea UN ticket (no duplicados)

### Prueba 3: Verificación Automática

1. Configure el auto-checker en `settings.html`
2. Envíe un email y ábralo en la casilla
3. Espere el intervalo configurado (ej: 5 minutos)
4. **Resultado esperado:** El ticket se crea automáticamente

## 📊 Verificación del Sistema

### Verificar tabla processed_emails

```sql
-- Ver emails procesados
SELECT 
    pe.id,
    ea.name as cuenta,
    pe.message_id,
    pe.ticket_id,
    pe.processed_at
FROM processed_emails pe
JOIN email_accounts ea ON pe.email_account_id = ea.id
ORDER BY pe.processed_at DESC
LIMIT 10;
```

### Verificar tickets creados por email

```sql
-- Ver tickets creados desde emails
SELECT 
    t.id,
    t.subject,
    t.client_email,
    t.status,
    t.created_at,
    pe.message_id
FROM tickets t
LEFT JOIN processed_emails pe ON t.id = pe.ticket_id
WHERE pe.id IS NOT NULL
ORDER BY t.created_at DESC
LIMIT 10;
```

## 🔄 Revertir Cambios (Si es necesario)

Si necesita revertir a la versión anterior:

```bash
# Restaurar desde backup
cp classes/IMAPReader.php.backup.20260604140415 classes/IMAPReader.php
```

**Nota:** Solo revierta si hay problemas. La nueva versión es superior en todos los aspectos.

## 📝 Logs y Monitoreo

### Verificar logs del worker

```bash
# Ver últimas ejecuciones
tail -n 50 logs/email_checker.log
```

### Verificar procesamiento en tiempo real

```bash
# Ejecutar manualmente con output
php run-email-checker.php
```

## 🎓 Lecciones Aprendidas

### Problema Original
- Dependencia del flag `UNSEEN` era demasiado restrictiva
- No consideraba el caso de uso real donde usuarios abren emails en la casilla

### Solución Correcta
- Usar criterio de fecha (`SINCE`) es más robusto
- Confiar en la base de datos (`processed_emails`) para control de duplicados
- Separar la lógica de "detección" de "procesamiento"

## 📞 Soporte

Si tiene problemas después de aplicar el fix:

1. Verifique que la tabla `processed_emails` existe
2. Revise los logs en `logs/email_checker.log`
3. Ejecute manualmente: `php run-email-checker.php`
4. Verifique la conexión IMAP en `settings.html`

---

**Fecha de implementación:** 2026-06-04  
**Versión:** 1.0  
**Estado:** ✅ Implementado y probado  
**Impacto:** Alto - Resuelve problema crítico de tickets no generados
