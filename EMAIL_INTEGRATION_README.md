# Integración de Email - Sistema de Tickets

## 📧 Descripción

Este módulo permite la integración completa de email con el sistema de tickets, incluyendo:

- **Recepción de emails vía IMAP**: Convierte automáticamente emails en tickets
- **Envío de emails vía SMTP**: Notifica a clientes sobre actualizaciones
- **Asignación automática**: Asigna tickets a técnicos específicos
- **Categorización automática**: Aplica categorías y prioridades por defecto
- **Procesamiento de adjuntos**: Guarda archivos adjuntos de emails

## 🚀 Instalación

### 1. Ejecutar Migración de Base de Datos

```bash
mysql -u usuario -p nombre_base_datos < install/migration_email_accounts.sql
```

O desde phpMyAdmin, importar el archivo `install/migration_email_accounts.sql`

### 2. Configurar Clave de Encriptación

Agregar en `config/settings.php`:

```php
// Clave para encriptar contraseñas de email (cambiar por una clave segura)
define('EMAIL_ENCRYPTION_KEY', 'tu_clave_secreta_aqui_cambiar_esto');

// URL del sitio (para enlaces en emails)
define('SITE_URL', 'http://tu-dominio.com/ticket-system');
```

### 3. Verificar Extensión PHP IMAP

Asegurarse de que la extensión IMAP esté habilitada en PHP:

```bash
php -m | grep imap
```

Si no está instalada:

**Ubuntu/Debian:**
```bash
sudo apt-get install php-imap
sudo systemctl restart apache2
```

**CentOS/RHEL:**
```bash
sudo yum install php-imap
sudo systemctl restart httpd
```

**Windows (XAMPP/Laragon):**
Editar `php.ini` y descomentar:
```ini
extension=imap
```

### 4. Configurar Permisos

```bash
chmod 755 workers/email_checker.php
chmod 755 uploads/attachments
```

## ⚙️ Configuración

### Agregar Cuenta de Email

1. Acceder a **Configuración** → **Cuentas de Email**
2. Hacer clic en **➕ Agregar Cuenta**
3. Completar el formulario:

#### Información General
- **Nombre**: Identificador descriptivo (ej: "Soporte Principal")
- **Email**: Dirección de correo (ej: soporte@empresa.com)

#### Configuración IMAP (Recepción)
- **Servidor**: Dirección del servidor IMAP
- **Puerto**: Generalmente 993 para SSL, 143 para TLS
- **Encriptación**: SSL o TLS
- **Usuario**: Usuario de acceso IMAP
- **Contraseña**: Contraseña de acceso

#### Configuración SMTP (Envío)
- **Servidor**: Dirección del servidor SMTP
- **Puerto**: Generalmente 587 para TLS, 465 para SSL
- **Encriptación**: TLS o SSL
- **Usuario**: Usuario de acceso SMTP
- **Contraseña**: Contraseña de acceso

#### Configuración de Tickets
- **Categoría por Defecto**: Categoría asignada a tickets creados desde email
- **Prioridad por Defecto**: Prioridad inicial de los tickets
- **Asignar Automáticamente a**: Técnico que recibirá los tickets
- **Intervalo de Verificación**: Frecuencia de revisión de emails (segundos)

### Ejemplos de Configuración

#### Gmail
```
IMAP:
- Servidor: imap.gmail.com
- Puerto: 993
- Encriptación: SSL

SMTP:
- Servidor: smtp.gmail.com
- Puerto: 587
- Encriptación: TLS

Nota: Requiere "Contraseña de aplicación" si 2FA está activado
```

#### Outlook/Office 365
```
IMAP:
- Servidor: outlook.office365.com
- Puerto: 993
- Encriptación: SSL

SMTP:
- Servidor: smtp.office365.com
- Puerto: 587
- Encriptación: TLS
```

#### Yahoo Mail
```
IMAP:
- Servidor: imap.mail.yahoo.com
- Puerto: 993
- Encriptación: SSL

SMTP:
- Servidor: smtp.mail.yahoo.com
- Puerto: 587
- Encriptación: TLS
```

## 🔄 Configurar Verificación Automática

### Opción 1: Cron Job (Linux/Mac)

Editar crontab:
```bash
crontab -e
```

Agregar línea para verificar cada 5 minutos:
```bash
*/5 * * * * /usr/bin/php /ruta/completa/ticket-system/workers/email_checker.php >> /ruta/completa/ticket-system/logs/email_checker.log 2>&1
```

### Opción 2: Tarea Programada (Windows)

1. Abrir **Programador de tareas**
2. Crear tarea básica
3. Configurar:
   - **Desencadenador**: Repetir cada 5 minutos
   - **Acción**: Iniciar programa
   - **Programa**: `C:\ruta\php\php.exe`
   - **Argumentos**: `C:\ruta\ticket-system\workers\email_checker.php`

### Opción 3: Verificación Manual

Desde la interfaz web:
1. Ir a **Configuración** → **Cuentas de Email**
2. Hacer clic en el botón **🔄** de la cuenta deseada

## 📝 Uso

### Crear Ticket desde Email

Los clientes pueden enviar un email a la cuenta configurada y automáticamente se creará un ticket con:

- **Asunto del email** → Asunto del ticket
- **Cuerpo del email** → Descripción del ticket
- **Remitente** → Cliente (se crea automáticamente si no existe)
- **Adjuntos** → Se guardan como archivos adjuntos del ticket

### Responder a Tickets

Las notificaciones enviadas a clientes incluyen:
- Número de ticket
- Estado actual
- Enlace directo al ticket
- Información de la actualización

## 🔍 Monitoreo

### Ver Logs

```bash
tail -f logs/email_checker.log
```

### Verificar Estado de Cuentas

En **Configuración** → **Cuentas de Email** se muestra:
- Estado de la cuenta (Activa/Inactiva)
- Última verificación
- Total de emails procesados

### Probar Conexiones

Usar los botones de prueba:
- **🔌 Probar Conexión**: Verifica IMAP y SMTP
- **🔄 Verificar Ahora**: Fuerza verificación inmediata

## 🛠️ Solución de Problemas

### Error: "IMAP extension not loaded"
**Solución**: Instalar y habilitar extensión PHP IMAP

### Error: "Authentication failed"
**Solución**: 
- Verificar usuario y contraseña
- Para Gmail: usar "Contraseña de aplicación"
- Verificar que IMAP/SMTP estén habilitados en la cuenta

### Error: "Connection timeout"
**Solución**:
- Verificar firewall
- Verificar que el servidor permita conexiones salientes
- Verificar puerto y encriptación correctos

### Los emails no se procesan automáticamente
**Solución**:
- Verificar que el cron job esté configurado
- Revisar logs en `logs/email_checker.log`
- Verificar que la cuenta esté activa

### Emails duplicados
**Solución**: El sistema previene duplicados usando Message-ID. Si persiste, verificar configuración de IMAP.

## 📚 API

### Endpoints Disponibles

```
GET    /api/email-accounts.php              - Listar cuentas
GET    /api/email-accounts.php?id={id}      - Obtener cuenta
POST   /api/email-accounts.php              - Crear cuenta
PUT    /api/email-accounts.php              - Actualizar cuenta
DELETE /api/email-accounts.php?id={id}      - Eliminar cuenta

GET    /api/email-accounts.php?action=test_imap&id={id}  - Probar IMAP
GET    /api/email-accounts.php?action=test_smtp&id={id}  - Probar SMTP
GET    /api/email-accounts.php?action=check_now&id={id}  - Verificar ahora
```

## 🔐 Seguridad

- Las contraseñas se almacenan encriptadas en la base de datos
- Solo administradores pueden gestionar cuentas de email
- Las contraseñas nunca se muestran en la interfaz
- Comunicaciones IMAP/SMTP usan SSL/TLS

## 📄 Archivos Creados

```
ticket-system/
├── install/
│   └── migration_email_accounts.sql       # Migración de BD
├── classes/
│   ├── EmailAccount.php                   # Gestión de cuentas
│   ├── IMAPReader.php                     # Lectura de emails
│   └── SMTPSender.php                     # Envío de emails
├── api/
│   └── email-accounts.php                 # API REST
├── workers/
│   └── email_checker.php                  # Worker de verificación
└── logs/
    └── email_checker.log                  # Logs de verificación
```

## 🎯 Características Implementadas

✅ Recepción de emails vía IMAP  
✅ Envío de emails vía SMTP  
✅ Creación automática de tickets desde emails  
✅ Asignación automática de tickets  
✅ Categoría y prioridad por defecto  
✅ Procesamiento de adjuntos  
✅ Prevención de duplicados  
✅ Creación automática de clientes  
✅ Notificaciones por email  
✅ Interfaz de gestión completa  
✅ API REST  
✅ Worker/Cron para verificación automática  
✅ Pruebas de conexión  
✅ Logs detallados  

## 📞 Soporte

Para problemas o preguntas, revisar:
1. Logs en `logs/email_checker.log`
2. Configuración de la cuenta de email
3. Extensiones PHP instaladas
4. Permisos de archivos y directorios