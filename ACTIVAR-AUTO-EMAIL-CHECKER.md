# 🚀 Activar Verificación Automática de Emails

## ✅ Sistema Implementado

Se ha creado un sistema de verificación automática de emails que funciona en segundo plano mientras usas el sistema.

---

## 📋 Archivos Creados

1. **`auto-email-checker.php`** - Backend que procesa emails
2. **`assets/js/auto-email-checker.js`** - Cliente JavaScript que ejecuta automáticamente
3. **`run-email-checker.php`** - Para ejecución manual desde navegador

---

## 🔧 Cómo Activar

### Opción 1: Activación Automática en el Dashboard (RECOMENDADO)

Agrega esta línea al final del archivo `dashboard.php` (antes del `</body>`):

```html
<script src="assets/js/auto-email-checker.js"></script>
```

**Ubicación exacta:**
```html
    <!-- Otros scripts -->
    <script src="assets/js/auto-email-checker.js"></script>
</body>
</html>
```

### Opción 2: Activación en Todas las Páginas

Agrega el script en el archivo de layout/header común que uses, o en cada página principal:

- `dashboard.php`
- `tickets.php`
- `new-ticket.php`
- `ticket-detail.php`

```html
<script src="assets/js/auto-email-checker.js"></script>
```

---

## ⚙️ Configuración

El intervalo de verificación se configura en:

**Configuración → Notificaciones → Intervalo de Verificación de Emails**

- Valor por defecto: **300 segundos (5 minutos)**
- Mínimo: 60 segundos (1 minuto)
- Máximo: 3600 segundos (1 hora)

---

## 🎯 Cómo Funciona

1. **Carga Automática**: El script se carga cuando abres el dashboard
2. **Verificación Periódica**: Cada X segundos (según configuración) verifica emails
3. **Procesamiento Silencioso**: Trabaja en segundo plano sin interrumpir
4. **Notificaciones**: Muestra alertas cuando se crean nuevos tickets
5. **Indicador Visual**: Pequeño indicador en la esquina inferior derecha

---

## 🔔 Características

### Indicador Visual
- **📧 Verificando emails...** - Cuando está verificando
- **✅ X nuevo(s) ticket(s)** - Cuando se crean tickets
- **⚠️ Error al verificar** - Si hay problemas
- **❌ Error de conexión** - Si no puede conectar

### Notificaciones del Navegador
- Solicita permiso para mostrar notificaciones
- Muestra alerta cuando se crean nuevos tickets
- Click en la notificación te lleva a la lista de tickets

### Verificación Manual
Puedes forzar una verificación inmediata:
```javascript
checkEmailsNow();
```
O desde la consola del navegador (F12).

---

## 🧪 Probar el Sistema

### 1. Activar el Script
Agrega el script a `dashboard.php` como se indicó arriba.

### 2. Abrir el Dashboard
```
http://localhost/ticket-system/dashboard.php
```

### 3. Abrir Consola del Navegador
Presiona `F12` y ve a la pestaña "Console"

### 4. Verificar que Está Funcionando
Deberías ver mensajes como:
```
[AutoEmailChecker] Script cargado
[AutoEmailChecker] Inicializando...
[AutoEmailChecker] Intervalo configurado: 300 segundos
[AutoEmailChecker] Iniciando verificación automática cada 300 segundos
[AutoEmailChecker] Verificando emails...
```

### 5. Enviar Email de Prueba
- Envía un email a contacto@vibolabdev.com
- Espera el tiempo del intervalo (5 minutos por defecto)
- O ejecuta manualmente: `checkEmailsNow()` en la consola

### 6. Verificar Resultado
- Verás una notificación en pantalla
- Se mostrará "X nuevo(s) ticket(s)"
- El ticket aparecerá en la lista

---

## 🔍 Solución de Problemas

### El script no se carga
**Problema:** No ves mensajes en la consola

**Solución:**
1. Verifica que agregaste el script correctamente
2. Verifica la ruta: `assets/js/auto-email-checker.js`
3. Recarga la página con `Ctrl + F5`

### No verifica emails
**Problema:** El script se carga pero no verifica

**Solución:**
1. Verifica que php-imap esté instalado
2. Verifica que haya cuentas activas configuradas
3. Revisa la consola del navegador para errores
4. Ejecuta manualmente: `http://localhost/ticket-system/run-email-checker.php`

### Error de conexión
**Problema:** Muestra "Error de conexión"

**Solución:**
1. Verifica que `auto-email-checker.php` existe
2. Verifica permisos del archivo
3. Revisa errores en la consola del navegador

### No muestra notificaciones
**Problema:** No aparecen notificaciones del navegador

**Solución:**
1. El navegador debe solicitar permiso la primera vez
2. Verifica configuración de notificaciones del navegador
3. Algunos navegadores bloquean notificaciones en localhost

---

## 📊 Monitoreo

### Ver Estado Actual
Click en el indicador visual (esquina inferior derecha) para ver:
- Estado: Activo/Detenido
- Intervalo configurado
- Última verificación

### Ver Logs en Consola
Abre la consola del navegador (F12) para ver:
- Cada verificación realizada
- Emails procesados
- Errores si los hay

### Ver Historial Completo
```
http://localhost/ticket-system/test-email-processing.php
```

---

## 🎛️ Control Manual

### Verificar Ahora
```javascript
checkEmailsNow();
```

### Detener Verificación Automática
```javascript
window.autoEmailChecker.stop();
```

### Reiniciar Verificación Automática
```javascript
window.autoEmailChecker.start();
```

### Cambiar Intervalo (en milisegundos)
```javascript
window.autoEmailChecker.interval = 60000; // 1 minuto
window.autoEmailChecker.stop();
window.autoEmailChecker.start();
```

---

## 🆚 Comparación de Métodos

| Método | Ventajas | Desventajas |
|--------|----------|-------------|
| **Auto-Checker JS** | ✅ Automático mientras usas el sistema<br>✅ No requiere configuración externa<br>✅ Notificaciones en tiempo real | ⚠️ Solo funciona con navegador abierto<br>⚠️ Depende de que uses el sistema |
| **Cron Job** | ✅ Funciona 24/7<br>✅ Independiente del navegador<br>✅ Más confiable | ⚠️ Requiere configuración del servidor<br>⚠️ No disponible en todos los hostings |
| **Manual** | ✅ Control total<br>✅ Sin configuración | ⚠️ Debes ejecutar manualmente<br>⚠️ Fácil de olvidar |

---

## 💡 Recomendación

**Para uso en producción:**
- Usa **Auto-Checker JS** para verificación en tiempo real mientras trabajas
- Configura **Cron Job** como respaldo para cuando no estés usando el sistema
- Así tienes cobertura 24/7

**Para desarrollo/pruebas:**
- Usa **Auto-Checker JS** o ejecuta manualmente con `run-email-checker.php`

---

## ✅ Checklist de Activación

- [ ] Agregar `<script src="assets/js/auto-email-checker.js"></script>` a dashboard.php
- [ ] Recargar dashboard.php en el navegador
- [ ] Verificar mensajes en consola (F12)
- [ ] Configurar intervalo en Configuración → Notificaciones
- [ ] Enviar email de prueba
- [ ] Verificar que se crea el ticket automáticamente
- [ ] (Opcional) Configurar Cron Job para cobertura 24/7

---

## 📞 Soporte

Si tienes problemas:
1. Ejecuta: `http://localhost/ticket-system/test-email-processing.php`
2. Revisa la consola del navegador (F12)
3. Verifica que php-imap esté instalado
4. Verifica que haya cuentas activas configuradas

---

**¡El sistema está listo para funcionar automáticamente!** 🎉