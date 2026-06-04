# 📋 INSTRUCCIONES DE MIGRACIÓN A SITIOHOST

## Base de Datos: vibolabd_ticket

---

## 🎯 RESUMEN

La migración se divide en **2 PASOS** para evitar errores con índices y claves foráneas:

1. **PASO 1**: Crear tablas y cargar datos
2. **PASO 2**: Agregar índices, claves únicas y claves foráneas

---

## ⚠️ REQUISITOS PREVIOS

1. Acceso a **phpMyAdmin** o **MySQL** en SitioHost
2. Base de datos creada: `vibolabd_ticket`
3. Usuario con permisos completos sobre la base de datos
4. Backup de datos existentes (si los hay)

---

## 📝 PASO 1: CREAR TABLAS Y CARGAR DATOS

### Archivo: `migration_paso1_tablas_datos.sql`

Este script crea todas las tablas sin índices complejos ni claves foráneas, y carga los datos iniciales.

### Instrucciones:

1. **Acceder a phpMyAdmin** en SitioHost
2. **Seleccionar** la base de datos `vibolabd_ticket`
3. Ir a la pestaña **"SQL"**
4. **Copiar y pegar** el contenido completo de `migration_paso1_tablas_datos.sql`
5. Hacer clic en **"Continuar"** o **"Ejecutar"**
6. **Verificar** que no haya errores

### Tablas creadas en este paso:
- ✅ users
- ✅ categories
- ✅ clients
- ✅ tickets
- ✅ comments
- ✅ attachments
- ✅ ticket_history
- ✅ notifications
- ✅ email_accounts
- ✅ email_log
- ✅ processed_emails
- ✅ system_settings

### ⏱️ Tiempo estimado: 2-3 minutos

---

## 🔗 PASO 2: AGREGAR ÍNDICES Y CLAVES FORÁNEAS

### Archivo: `migration_paso2_indices_claves.sql`

Este script agrega todos los índices, claves únicas y claves foráneas para optimizar el rendimiento y mantener la integridad referencial.

### Instrucciones:

1. **Verificar** que el PASO 1 se completó sin errores
2. En phpMyAdmin, con la base de datos `vibolabd_ticket` seleccionada
3. Ir a la pestaña **"SQL"**
4. **Copiar y pegar** el contenido completo de `migration_paso2_indices_claves.sql`
5. Hacer clic en **"Continuar"** o **"Ejecutar"**
6. **Verificar** que no haya errores

### ⚠️ NOTA IMPORTANTE SOBRE FULLTEXT:

Si aparece un error con el índice FULLTEXT en la tabla `tickets`, es normal en algunas versiones de MySQL. Puedes:

**Opción A**: Comentar la línea del FULLTEXT en el script:
```sql
-- ALTER TABLE `tickets`
--   ADD FULLTEXT KEY `idx_fulltext_search` (`subject`,`description`);
```

**Opción B**: Ejecutar manualmente después:
```sql
ALTER TABLE `tickets` ADD FULLTEXT KEY `idx_fulltext_search` (`subject`,`description`);
```

### ⏱️ Tiempo estimado: 3-5 minutos

---

## ✅ VERIFICACIÓN POST-MIGRACIÓN

### 1. Verificar tablas creadas:

```sql
SHOW TABLES;
```

Deberías ver 12 tablas.

### 2. Verificar datos en tablas principales:

```sql
SELECT COUNT(*) as total_users FROM users;
SELECT COUNT(*) as total_categories FROM categories;
SELECT COUNT(*) as total_tickets FROM tickets;
SELECT COUNT(*) as total_settings FROM system_settings;
```

### 3. Verificar claves foráneas:

```sql
SELECT 
    TABLE_NAME,
    CONSTRAINT_NAME,
    REFERENCED_TABLE_NAME
FROM 
    information_schema.KEY_COLUMN_USAGE
WHERE 
    TABLE_SCHEMA = 'vibolabd_ticket'
    AND REFERENCED_TABLE_NAME IS NOT NULL;
```

### 4. Verificar índices:

```sql
SHOW INDEX FROM tickets;
SHOW INDEX FROM users;
SHOW INDEX FROM email_accounts;
```

---

## 🔧 CONFIGURACIÓN POST-MIGRACIÓN

### 1. Actualizar archivo de configuración

Editar `config/database.php`:

```php
<?php
return [
    'host' => 'localhost',  // o el host proporcionado por SitioHost
    'database' => 'vibolabd_ticket',
    'username' => 'tu_usuario',
    'password' => 'tu_contraseña',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci'
];
```

### 2. Verificar permisos de archivos

```bash
chmod 755 uploads/
chmod 755 uploads/attachments/
chmod 644 logs/activity.log
```

### 3. Probar conexión

Acceder a: `https://tu-dominio.com/test-connection.php`

---

## 🚨 SOLUCIÓN DE PROBLEMAS

### Error: "Table already exists"

**Solución**: Eliminar las tablas existentes antes de ejecutar PASO 1:

```sql
DROP TABLE IF EXISTS processed_emails;
DROP TABLE IF EXISTS email_log;
DROP TABLE IF EXISTS email_accounts;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS ticket_history;
DROP TABLE IF EXISTS attachments;
DROP TABLE IF EXISTS comments;
DROP TABLE IF EXISTS tickets;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS system_settings;
DROP TABLE IF EXISTS users;
```

### Error: "Foreign key constraint fails"

**Causa**: Intentar ejecutar PASO 2 sin completar PASO 1.

**Solución**: Ejecutar primero PASO 1 completamente.

### Error: "Cannot add foreign key constraint"

**Causa**: Datos inconsistentes (referencias a IDs que no existen).

**Solución**: 
1. Verificar que todas las tablas del PASO 1 se crearon correctamente
2. Verificar que los datos se insertaron correctamente
3. Ejecutar PASO 2 nuevamente

### Error con índice FULLTEXT

**Solución**: Ver sección "NOTA IMPORTANTE SOBRE FULLTEXT" en PASO 2.

---

## 📊 DATOS INICIALES INCLUIDOS

### Usuarios (3):
- **admin** / admin@sistema.com (Administrador)
- **mbonetti** / ingbonettimilena@gmail.com (Administrador)
- **Tecnico** / tecnico@gmail.com (Técnico)

### Categorías (5):
- Soporte Técnico
- Consulta General
- Solicitud de Cambio
- Facturación
- Otro

### Configuraciones del Sistema (17):
- Nombre del sistema
- Zona horaria
- Formatos de fecha/hora
- Configuraciones de tickets
- Configuraciones de email
- Y más...

---

## 📞 SOPORTE

Si encuentras problemas durante la migración:

1. Verificar los logs de MySQL en SitioHost
2. Revisar la sección "SOLUCIÓN DE PROBLEMAS"
3. Contactar al soporte de SitioHost si el problema persiste

---

## ✨ PRÓXIMOS PASOS

Después de completar la migración:

1. ✅ Cambiar contraseñas de usuarios por defecto
2. ✅ Configurar cuentas de email
3. ✅ Personalizar configuraciones del sistema
4. ✅ Probar creación de tickets
5. ✅ Verificar notificaciones por email

---

**Fecha de creación**: 2026-06-02  
**Versión**: 1.0  
**Compatible con**: MySQL 5.7+ / MariaDB 10.2+