# 🔧 Instalación de la Extensión PHP IMAP

## Problema Detectado
La extensión `php-imap` no está instalada en tu servidor. Esta extensión es **OBLIGATORIA** para que el sistema pueda recibir emails desde cuentas IMAP (como contacto@vibolabdev.com).

---

## 📋 Instrucciones de Instalación

### Para XAMPP en Windows

#### Opción 1: Habilitar la extensión (si ya está incluida)

1. **Localiza el archivo `php.ini`:**
   - Ruta típica: `C:\xampp\php\php.ini`
   - O desde XAMPP Control Panel: Click en "Config" junto a Apache → "PHP (php.ini)"

2. **Edita el archivo `php.ini`:**
   - Busca la línea: `;extension=imap`
   - Quita el punto y coma (`;`) al inicio para descomentarla:
     ```ini
     extension=imap
     ```

3. **Guarda el archivo y reinicia Apache:**
   - En XAMPP Control Panel: Stop → Start Apache

4. **Verifica la instalación:**
   - Abre: `http://localhost/ticket-system/diagnose-email.php`
   - Verifica que IMAP aparezca como "✓ Instalada"

#### Opción 2: Instalar manualmente (si no está incluida)

1. **Descarga la DLL correcta:**
   - Para PHP 8.x: Descarga `php_imap.dll` desde [PECL](https://pecl.php.net/package/imap)
   - O desde [windows.php.net](https://windows.php.net/downloads/pecl/releases/)

2. **Copia los archivos necesarios:**
   - Copia `php_imap.dll` a: `C:\xampp\php\ext\`
   - También necesitas las DLLs de soporte:
     - `libeay32.dll`
     - `ssleay32.dll`
     - `libsasl.dll`
   - Cópialas a: `C:\xampp\php\`

3. **Edita `php.ini`:**
   - Agrega la línea:
     ```ini
     extension=imap
     ```

4. **Reinicia Apache**

---

### Para Linux (Ubuntu/Debian)

```bash
# Actualizar repositorios
sudo apt update

# Instalar php-imap (ajusta la versión según tu PHP)
sudo apt install php-imap

# O para una versión específica:
sudo apt install php8.1-imap

# Reiniciar Apache o PHP-FPM
sudo systemctl restart apache2
# O si usas PHP-FPM:
sudo systemctl restart php8.1-fpm
```

---

### Para Linux (CentOS/RHEL)

```bash
# Instalar php-imap
sudo yum install php-imap

# O con dnf:
sudo dnf install php-imap

# Reiniciar Apache
sudo systemctl restart httpd
```

---

### Para macOS (con Homebrew)

```bash
# Instalar PHP con IMAP
brew install php --with-imap

# O si ya tienes PHP instalado:
pecl install imap

# Reiniciar Apache
sudo apachectl restart
```

---

## ✅ Verificación Post-Instalación

1. **Verifica que la extensión esté cargada:**
   ```bash
   php -m | grep imap
   ```
   Debería mostrar: `imap`

2. **Verifica en el navegador:**
   - Abre: `http://localhost/ticket-system/diagnose-email.php`
   - La extensión IMAP debe aparecer como "✓ Instalada"

3. **Verifica con phpinfo():**
   - Crea un archivo `info.php` con:
     ```php
     <?php phpinfo(); ?>
     ```
   - Busca la sección "imap"

---

## 🔍 Solución de Problemas

### Error: "Call to undefined function imap_open()"
- La extensión no está habilitada correctamente
- Verifica que hayas editado el `php.ini` correcto (puede haber varios)
- Asegúrate de haber reiniciado Apache

### Error: "The specified module could not be found" (Windows)
- Faltan las DLLs de soporte (libeay32.dll, ssleay32.dll)
- Descárgalas y cópialas a `C:\xampp\php\`

### La extensión aparece en CLI pero no en web
- Hay dos archivos `php.ini` diferentes (uno para CLI, otro para Apache)
- Edita el `php.ini` que usa Apache (verifica con phpinfo())

---

## 📝 Pasos Siguientes (Después de Instalar IMAP)

1. **Configura la cuenta de email:**
   - Ve a: Configuración → Cuentas de Email
   - Agrega contacto@vibolabdev.com con:
     - **IMAP:** imap.vibolabdev.com (puerto 993, SSL)
     - **SMTP:** smtp.vibolabdev.com (puerto 587, TLS o 465, SSL)
     - Usuario y contraseña de la cuenta

2. **Prueba la conexión:**
   - Usa los botones "Test IMAP" y "Test SMTP" en el diagnóstico
   - Verifica que ambas conexiones sean exitosas

3. **Configura el worker automático:**
   
   **En Windows (XAMPP):**
   - Usa el Programador de Tareas de Windows
   - Crea una tarea que ejecute cada 5 minutos:
     ```
     C:\xampp\php\php.exe C:\xampp\htdocs\ticket-system\workers\email_checker.php
     ```

   **En Linux:**
   - Edita el crontab:
     ```bash
     crontab -e
     ```
   - Agrega:
     ```
     */5 * * * * /usr/bin/php /ruta/a/ticket-system/workers/email_checker.php >> /ruta/a/logs/email_checker.log 2>&1
     ```

4. **Verifica que funcione:**
   - Envía un email de prueba a contacto@vibolabdev.com
   - Espera 5 minutos o ejecuta manualmente:
     ```bash
     php workers/email_checker.php
     ```
   - Verifica que se haya creado un ticket en el sistema

---

## 📞 Soporte Adicional

Si después de instalar IMAP sigues teniendo problemas:

1. Verifica los logs en: `logs/email_checker.log`
2. Ejecuta nuevamente: `http://localhost/ticket-system/diagnose-email.php`
3. Verifica que las credenciales de email sean correctas
4. Asegúrate de que el servidor de email permita conexiones IMAP/SMTP

---

**Nota:** Algunos proveedores de email (como Gmail) requieren configuración adicional:
- Habilitar "Acceso de aplicaciones menos seguras"
- O usar "Contraseñas de aplicación" si tienes 2FA activado