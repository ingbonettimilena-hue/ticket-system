/**
 * Auto Email Checker - Cliente JavaScript
 * Verifica emails automáticamente en segundo plano según el intervalo configurado
 */

class AutoEmailChecker {
    constructor() {
        this.interval = 300000; // 5 minutos por defecto (en milisegundos)
        this.timerId = null;
        this.isRunning = false;
        this.lastCheck = null;
        this.statusElement = null;
        this.notificationCount = 0;
        
        this.init();
    }
    
    /**
     * Inicializar el checker
     */
    async init() {
        console.log('[AutoEmailChecker] Inicializando...');
        
        // Obtener intervalo de configuración
        await this.loadInterval();
        
        // Crear elemento de estado en la UI
        this.createStatusElement();
        
        // Iniciar verificación automática
        this.start();
        
        // Verificar inmediatamente al cargar
        this.check();
    }
    
    /**
     * Cargar intervalo desde configuración
     */
    async loadInterval() {
        try {
            const response = await fetch('api/system-settings.php?key=email_check_interval');
            const data = await response.json();
            
            if (data.success && data.data && data.data.value) {
                // Convertir segundos a milisegundos
                this.interval = parseInt(data.data.value) * 1000;
                console.log(`[AutoEmailChecker] Intervalo configurado: ${this.interval / 1000} segundos`);
            }
        } catch (error) {
            console.warn('[AutoEmailChecker] Error al cargar intervalo, usando valor por defecto:', error);
        }
    }
    
    /**
     * Crear elemento de estado en la UI
     */
    createStatusElement() {
        // Verificar si ya existe
        if (document.getElementById('email-checker-status')) {
            this.statusElement = document.getElementById('email-checker-status');
            return;
        }
        
        // Crear elemento
        const statusDiv = document.createElement('div');
        statusDiv.id = 'email-checker-status';
        statusDiv.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            font-size: 14px;
            z-index: 9999;
            display: none;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        `;
        
        statusDiv.innerHTML = `
            <span id="email-checker-icon">📧</span>
            <span id="email-checker-text">Verificando emails...</span>
        `;
        
        // Click para ver detalles
        statusDiv.addEventListener('click', () => {
            this.showDetails();
        });
        
        document.body.appendChild(statusDiv);
        this.statusElement = statusDiv;
    }
    
    /**
     * Iniciar verificación automática
     */
    start() {
        if (this.isRunning) {
            console.log('[AutoEmailChecker] Ya está en ejecución');
            return;
        }
        
        console.log(`[AutoEmailChecker] Iniciando verificación automática cada ${this.interval / 1000} segundos`);
        
        this.isRunning = true;
        
        // Configurar timer
        this.timerId = setInterval(() => {
            this.check();
        }, this.interval);
    }
    
    /**
     * Detener verificación automática
     */
    stop() {
        if (this.timerId) {
            clearInterval(this.timerId);
            this.timerId = null;
        }
        
        this.isRunning = false;
        console.log('[AutoEmailChecker] Verificación automática detenida');
    }
    
    /**
     * Verificar emails ahora
     */
    async check() {
        console.log('[AutoEmailChecker] Verificando emails...');
        
        // Mostrar indicador solo brevemente
        this.showStatus('Verificando emails...', '🔄');
        
        try {
            const response = await fetch('auto-email-checker.php', {
                method: 'GET',
                cache: 'no-cache'
            });
            
            // Verificar si la respuesta es válida
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            this.lastCheck = new Date();
            
            if (data.success) {
                const processed = data.emails_processed || 0;
                
                if (processed > 0) {
                    console.log(`[AutoEmailChecker] ✓ ${processed} email(s) procesado(s)`);
                    this.showStatus(`${processed} nuevo(s) ticket(s)`, '✅', 5000);
                    this.notificationCount += processed;
                    
                    // Mostrar notificación del navegador
                    this.showBrowserNotification(processed);
                    
                    // Actualizar contador de notificaciones si existe
                    this.updateNotificationBadge();
                    
                } else {
                    // Sin emails nuevos - ocultar indicador inmediatamente sin mensaje
                    console.log('[AutoEmailChecker] ✓ Sin emails nuevos');
                    this.hideStatus(500); // Ocultar rápidamente
                }
                
                // Mostrar advertencia SOLO si hay errores de conexión reales
                if (data.warning && data.errors > 0) {
                    console.warn('[AutoEmailChecker] ⚠ Advertencia:', data.warning);
                    this.showStatus(data.warning, '⚠️', 5000);
                }
                
            } else {
                // Manejar diferentes tipos de errores
                const errorType = data.error_type || 'unknown';
                const errorMessage = data.message || 'Error desconocido';
                
                console.warn('[AutoEmailChecker] ⚠ Error:', errorMessage);
                console.warn('[AutoEmailChecker] Tipo:', errorType);
                
                if (data.error_detail) {
                    console.warn('[AutoEmailChecker] Detalle:', data.error_detail);
                }
                
                // Solo mostrar mensajes para errores críticos
                // No mostrar para errores menores de conexión temporal
                let displayMessage = '';
                let icon = '⚠️';
                let shouldDisplay = true;
                
                switch (errorType) {
                    case 'missing_extension':
                        displayMessage = 'php-imap no instalado';
                        icon = '❌';
                        break;
                    case 'database_connection':
                        displayMessage = 'Error de BD';
                        icon = '❌';
                        break;
                    case 'connection_error':
                        // No mostrar mensaje visual para errores de conexión temporales
                        // Solo registrar en consola
                        shouldDisplay = false;
                        break;
                    case 'processing_error':
                        displayMessage = 'Error al procesar';
                        icon = '⚠️';
                        break;
                    default:
                        displayMessage = errorMessage;
                }
                
                // Solo mostrar si es un error crítico
                if (shouldDisplay && displayMessage) {
                    this.showStatus(displayMessage, icon, 5000);
                } else {
                    this.hideStatus(500);
                }
                
                // Si hay ayuda disponible, mostrarla en consola
                if (data.help) {
                    console.info('[AutoEmailChecker] 💡 Ayuda:', data.help);
                }
            }
            
        } catch (error) {
            // Error de red - solo registrar en consola, no mostrar al usuario
            console.error('[AutoEmailChecker] ✗ Error de red:', error);
            // Ocultar indicador sin mostrar mensaje de error
            this.hideStatus(500);
        }
    }
    
    /**
     * Mostrar estado en la UI
     */
    showStatus(text, icon = '📧', duration = 0) {
        if (!this.statusElement) return;
        
        const iconElement = document.getElementById('email-checker-icon');
        const textElement = document.getElementById('email-checker-text');
        
        if (iconElement) iconElement.textContent = icon;
        if (textElement) textElement.textContent = text;
        
        this.statusElement.style.display = 'flex';
        
        if (duration > 0) {
            setTimeout(() => {
                this.hideStatus();
            }, duration);
        }
    }
    
    /**
     * Ocultar estado
     */
    hideStatus(delay = 0) {
        if (!this.statusElement) return;
        
        setTimeout(() => {
            this.statusElement.style.display = 'none';
        }, delay);
    }
    
    /**
     * Mostrar notificación del navegador
     */
    async showBrowserNotification(count) {
        // Verificar si las notificaciones están soportadas
        if (!('Notification' in window)) {
            return;
        }
        
        // Solicitar permiso si es necesario
        if (Notification.permission === 'default') {
            await Notification.requestPermission();
        }
        
        // Mostrar notificación si está permitido
        if (Notification.permission === 'granted') {
            const notification = new Notification('Nuevos Tickets', {
                body: `Se ${count === 1 ? 'ha creado' : 'han creado'} ${count} nuevo${count > 1 ? 's' : ''} ticket${count > 1 ? 's' : ''} desde emails`,
                icon: '/favicon.ico',
                badge: '/favicon.ico',
                tag: 'new-tickets',
                requireInteraction: false
            });
            
            notification.onclick = () => {
                window.focus();
                window.location.href = 'tickets.php';
                notification.close();
            };
            
            // Auto-cerrar después de 5 segundos
            setTimeout(() => notification.close(), 5000);
        }
    }
    
    /**
     * Actualizar badge de notificaciones
     */
    updateNotificationBadge() {
        // Buscar elemento de notificaciones en el navbar
        const notificationBadge = document.querySelector('.notification-badge');
        if (notificationBadge) {
            const currentCount = parseInt(notificationBadge.textContent) || 0;
            notificationBadge.textContent = currentCount + this.notificationCount;
            notificationBadge.style.display = 'inline-block';
        }
    }
    
    /**
     * Mostrar detalles
     */
    showDetails() {
        const lastCheckText = this.lastCheck ? 
            `Última verificación: ${this.lastCheck.toLocaleTimeString()}` : 
            'Aún no se ha verificado';
        
        const intervalText = `Intervalo: cada ${this.interval / 1000} segundos`;
        const statusText = this.isRunning ? 'Estado: Activo ✓' : 'Estado: Detenido ✗';
        
        alert(`📧 Auto Email Checker\n\n${statusText}\n${intervalText}\n${lastCheckText}\n\nClick en "Verificar Ahora" para forzar verificación.`);
    }
    
    /**
     * Verificar manualmente
     */
    async checkNow() {
        await this.check();
    }
}

// Inicializar automáticamente cuando el DOM esté listo
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.autoEmailChecker = new AutoEmailChecker();
    });
} else {
    window.autoEmailChecker = new AutoEmailChecker();
}

// Exponer función global para verificación manual
window.checkEmailsNow = function() {
    if (window.autoEmailChecker) {
        window.autoEmailChecker.checkNow();
    }
};

console.log('[AutoEmailChecker] Script cargado');

// Made with Bob
