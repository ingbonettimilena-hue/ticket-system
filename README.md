# 🎫 Sistema de Gestión de Tickets

Sistema completo de gestión de tickets de soporte técnico desarrollado con HTML, CSS, JavaScript y PHP.

## 📋 Características

- ✅ **Gestión completa de tickets** - Crear, editar, asignar y dar seguimiento a tickets
- 👥 **Sistema de roles** - Admin, Supervisor, Técnico y Cliente
- 🔔 **Notificaciones** - Sistema de notificaciones en tiempo real
- 📊 **Dashboard con estadísticas** - Visualización de métricas y rendimiento
- 💬 **Sistema de comentarios** - Comunicación entre técnicos y clientes
- 📎 **Archivos adjuntos** - Soporte para múltiples tipos de archivos
- 🏷️ **Categorías y prioridades** - Organización eficiente de tickets
- 📧 **Integración de email** - Notificaciones automáticas por correo
- 🔒 **Seguridad** - Autenticación, control de acceso y protección CSRF
- 📱 **Diseño responsive** - Adaptable a todos los dispositivos

## 🚀 Estructura del Proyecto

```
ticket-system/
├── assets/
│   └── css/
│       └── style.css          # Estilos globales del sistema
├── auth/
│   ├── login.php              # Procesamiento de inicio de sesión
│   ├── register.php           # Procesamiento de registro
│   ├── forgot-password.php    # Procesamiento de recuperación
│   └── logout.php             # Cierre de sesión
├── classes/
│   ├── Database.php           # Clase para manejo de base de datos
│   └── User.php               # Clase para gestión de usuarios
├── config/
│   ├── database.php           # Configuración de conexión a BD
│   └── settings.php           # Configuración general del sistema
├── install/
│   └── database.sql           # Script de instalación de BD
├── uploads/
│   └── attachments/           # Carpeta para archivos adjuntos
├── index.html                 # Página de inicio
├── login.html                 # Página de inicio de sesión
├── register.html              # Página de registro
├── forgot-password.html       # Página de recuperación de contraseña
├── dashboard.html             # Panel principal con estadísticas
├── tickets.html               # Lista de tickets
├── ticket-detail.html         # Detalle de un ticket
├── new-ticket.html            # Formulario para crear ticket
├── users.html                 # Gestión de usuarios
└── README.md                  # Este archivo
```

## 🛠️ Instalación

### Requisitos Previos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache/Nginx) o PHP Development Server
- Extensiones PHP: PDO, PDO_MySQL

### Pasos de Instalación

1. **Clonar o descargar el proyecto**
   ```bash
   git clone [url-del-repositorio]
   cd ticket-system
   ```

2. **Configurar la base de datos**
   - Crear una base de datos MySQL
   - Importar el archivo `install/database.sql`
   ```bash
   mysql -u root -p < install/database.sql
   ```

3. **Configurar la conexión**
   - Editar `config/database.php` con tus credenciales:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'ticket_system');
   define('DB_USER', 'tu_usuario');
   define('DB_PASS', 'tu_contraseña');
   ```

4. **Configurar permisos** (Linux/Mac)
   ```bash
   chmod 755 uploads/
   chmod 755 uploads/attachments/
   ```

5. **Iniciar el servidor**
   
   **Opción A: Servidor PHP integrado (Desarrollo)**
   ```bash
   php -S localhost:8000
   ```
   Luego abrir: `http://localhost:8000`

   **Opción B: Apache/Nginx (Producción)**
   - Configurar virtual host apuntando a la carpeta del proyecto
   - Abrir: `http://localhost/ticket-system`

6. **Acceder al sistema**
   - Usuario por defecto: `admin`
   - Contraseña por defecto: `admin123`

### ⚠️ IMPORTANTE: No abrir index.html directamente

**NO FUNCIONA:** Abrir `index.html` directamente desde el explorador de archivos (file://)

**SÍ FUNCIONA:** Acceder a través de un servidor web:
- `http://localhost:8000` (PHP Development Server)
- `http://localhost/ticket-system` (Apache/Nginx)

**Razón:** El sistema usa PHP para procesar formularios y gestionar sesiones. Los archivos HTML deben ser servidos por un servidor web que soporte PHP.

## 👤 Usuarios por Defecto

| Usuario | Contraseña | Rol |
|---------|-----------|-----|
| admin | admin123 | Administrador |

**⚠️ IMPORTANTE:** Cambiar la contraseña del administrador después de la primera instalación.

## 📊 Base de Datos

### Tablas Principales

- **users** - Usuarios del sistema
- **tickets** - Tickets de soporte
- **categories** - Categorías de tickets
- **comments** - Comentarios en tickets
- **attachments** - Archivos adjuntos
- **ticket_history** - Historial de cambios
- **notifications** - Notificaciones de usuarios
- **email_config** - Configuración de correo
- **system_settings** - Configuración del sistema

## 🎨 Páginas HTML

### 1. index.html
Página de inicio con presentación del sistema y características principales.

### 2. login.html
Formulario de inicio de sesión con validación y mensajes de error.

### 3. register.html
Formulario de registro de nuevos usuarios con validación completa.

### 4. forgot-password.html
Página para recuperación de contraseña mediante email.

### 5. dashboard.html
Panel principal con:
- Estadísticas generales
- Tickets recientes
- Actividad reciente
- Rendimiento de técnicos

### 6. tickets.html
Lista de tickets con:
- Filtros avanzados
- Búsqueda
- Paginación
- Acciones en lote

### 7. ticket-detail.html
Detalle completo del ticket con:
- Información del ticket
- Comentarios
- Archivos adjuntos
- Historial de cambios
- Acciones rápidas

### 8. new-ticket.html
Formulario para crear nuevos tickets con:
- Validación de campos
- Carga de archivos
- Asignación automática
- Guardar borradores

### 9. users.html
Gestión de usuarios con:
- Lista de usuarios
- Filtros por rol y estado
- Crear/editar usuarios
- Activar/desactivar usuarios

## 🎨 Estilos CSS

El archivo `assets/css/style.css` incluye:

- Variables CSS para colores y temas
- Sistema de grid responsive
- Componentes reutilizables (botones, cards, tablas)
- Badges para estados y prioridades
- Modales y formularios
- Animaciones y transiciones
- Diseño responsive para móviles

## 🔐 Roles y Permisos

### Administrador
- Acceso completo al sistema
- Gestión de usuarios
- Configuración del sistema
- Ver todos los tickets
- Reportes completos

### Supervisor
- Ver todos los tickets
- Asignar tickets
- Cambiar prioridades y estados
- Ver reportes
- Agregar notas internas

### Técnico
- Ver tickets asignados
- Cambiar estado de tickets
- Agregar comentarios
- Subir archivos adjuntos

### Cliente
- Ver sus propios tickets
- Crear nuevos tickets
- Agregar comentarios
- Subir archivos adjuntos

## 📧 Configuración de Email

Editar la tabla `email_config` en la base de datos:

```sql
UPDATE email_config SET config_value = 'smtp.gmail.com' WHERE config_key = 'smtp_host';
UPDATE email_config SET config_value = '587' WHERE config_key = 'smtp_port';
UPDATE email_config SET config_value = 'tu_email@gmail.com' WHERE config_key = 'smtp_username';
UPDATE email_config SET config_value = 'tu_contraseña' WHERE config_key = 'smtp_password';
```

## 🔧 Configuración del Sistema

Las configuraciones se pueden modificar en la tabla `system_settings`:

- `system_name` - Nombre del sistema
- `timezone` - Zona horaria
- `tickets_per_page` - Tickets por página
- `max_file_size` - Tamaño máximo de archivos
- `allowed_extensions` - Extensiones permitidas
- `ticket_prefix` - Prefijo para números de ticket

## 📱 Responsive Design

El sistema es completamente responsive y se adapta a:
- 📱 Móviles (< 768px)
- 📱 Tablets (768px - 1024px)
- 💻 Desktop (> 1024px)

## 🎯 Características Técnicas

- **Frontend**: HTML5, CSS3, JavaScript (Vanilla)
- **Backend**: PHP 7.4+
- **Base de Datos**: MySQL 5.7+
- **Patrón de Diseño**: MVC, Singleton
- **Seguridad**: Prepared Statements, CSRF Protection, Password Hashing
- **Validación**: Cliente y Servidor

## 🐛 Solución de Problemas

### "Esta página no funciona" o "Cannot GET /register.html"
**Problema:** Estás abriendo el archivo HTML directamente desde el explorador de archivos.

**Solución:** Debes usar un servidor web:
```bash
# Opción 1: Servidor PHP integrado
php -S localhost:8000

# Opción 2: Usar XAMPP/WAMP/MAMP
# Copiar el proyecto a la carpeta htdocs/www
```

### Error de conexión a la base de datos
- Verificar credenciales en `config/database.php`
- Asegurar que MySQL esté ejecutándose
- Verificar que la base de datos exista

### Los formularios no funcionan
- Asegurarse de estar usando un servidor web con PHP
- Verificar que los archivos PHP en `auth/` tengan permisos de ejecución
- Revisar los logs de error de PHP

### Archivos no se suben
- Verificar permisos de la carpeta `uploads/`
- Verificar `upload_max_filesize` en php.ini
- Verificar `post_max_size` en php.ini

### Sesión expira rápidamente
- Ajustar `SESSION_TIMEOUT` en `config/settings.php`
- Verificar configuración de sesiones en php.ini

### "Cannot POST /auth/login.php"
- Verificar que el servidor web esté ejecutándose
- Verificar que la carpeta `auth/` exista con los archivos PHP
- Verificar la ruta en el atributo `action` del formulario

## 📝 Próximas Mejoras

- [ ] API REST para integración con otras aplicaciones
- [ ] Aplicación móvil nativa
- [ ] Chat en tiempo real
- [ ] Integración con WhatsApp
- [ ] Sistema de tickets por voz
- [ ] Inteligencia artificial para categorización automática
- [ ] Reportes avanzados con gráficos interactivos
- [ ] Exportación de datos a Excel/PDF

## 👨‍💻 Desarrollo

### Agregar nuevas páginas
1. Crear archivo HTML en la raíz
2. Incluir `assets/css/style.css`
3. Copiar la estructura de navegación
4. Agregar contenido específico

### Modificar estilos
- Editar variables CSS en `:root` en `style.css`
- Agregar clases personalizadas al final del archivo

### Agregar funcionalidades PHP
- Crear clases en la carpeta `classes/`
- Seguir el patrón Singleton para Database
- Usar prepared statements para consultas

## 📄 Licencia

Este proyecto es de código abierto y está disponible bajo la licencia MIT.

## 🤝 Contribuciones

Las contribuciones son bienvenidas. Por favor:
1. Fork el proyecto
2. Crear una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abrir un Pull Request

## 📞 Soporte

Para soporte y consultas:
- 📧 Email: soporte@sistema-tickets.com
- 📱 Teléfono: +54 11 1234-5678
- 🌐 Web: www.sistema-tickets.com

## ✨ Créditos

Desarrollado con ❤️ por el equipo de desarrollo.

---

**Made with Bob** 🤖