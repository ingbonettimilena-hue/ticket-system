<?php
/**
 * Ejecutar el worker de verificación de emails desde el navegador
 * Útil para pruebas y ejecución manual
 */

// Configurar para mostrar errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurar tiempo de ejecución
set_time_limit(300); // 5 minutos

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Ejecutar Verificación de Emails</title>
    <style>
        body { font-family: 'Courier New', monospace; margin: 20px; background: #1e1e1e; color: #d4d4d4; }
        .container { max-width: 1200px; margin: 0 auto; background: #252526; padding: 20px; border-radius: 8px; }
        h1 { color: #4ec9b0; border-bottom: 2px solid #4ec9b0; padding-bottom: 10px; }
        .log-entry { padding: 8px; margin: 5px 0; border-left: 3px solid #007acc; background: #1e1e1e; }
        .success { border-left-color: #4ec9b0; color: #4ec9b0; }
        .error { border-left-color: #f48771; color: #f48771; }
        .warning { border-left-color: #dcdcaa; color: #dcdcaa; }
        .info { border-left-color: #9cdcfe; color: #9cdcfe; }
        pre { background: #1e1e1e; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .timestamp { color: #858585; font-size: 0.9em; }
        button { background: #0e639c; color: white; padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; margin: 10px 5px; }
        button:hover { background: #1177bb; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
        .stat-card { background: #1e1e1e; padding: 15px; border-radius: 5px; border-left: 4px solid #007acc; }
        .stat-value { font-size: 2em; font-weight: bold; color: #4ec9b0; }
        .stat-label { color: #858585; font-size: 0.9em; }
    </style>
</head>
<body>
<div class='container'>
    <h1>⚡ Ejecutar Verificación de Emails</h1>
    <p class='timestamp'>Iniciado: " . date('Y-m-d H:i:s') . "</p>
";

// Función para registrar mensajes
function logMessage($message, $type = 'info') {
    $timestamp = date('H:i:s');
    $class = "log-entry $type";
    echo "<div class='$class'><span class='timestamp'>[$timestamp]</span> $message</div>";
    flush();
    ob_flush();
}

try {
    // Incluir archivos necesarios
    logMessage("Cargando clases del sistema...", 'info');
    require_once __DIR__ . '/config/settings.php';
    require_once __DIR__ . '/classes/Database.php';
    require_once __DIR__ . '/classes/EmailAccount.php';
    require_once __DIR__ . '/classes/IMAPReader.php';
    require_once __DIR__ . '/classes/Ticket.php';
    
    logMessage("✓ Clases cargadas correctamente", 'success');
    
    // Verificar extensión IMAP
    logMessage("Verificando extensión php-imap...", 'info');
    if (!extension_loaded('imap')) {
        logMessage("✗ ERROR: Extensión php-imap no está instalada", 'error');
        logMessage("Solución: Ver INSTALAR-PHP-IMAP.md", 'warning');
        echo "</div></body></html>";
        exit;
    }
    logMessage("✓ Extensión php-imap disponible", 'success');
    
    // Crear instancias
    $emailAccount = new EmailAccount();
    $imapReader = new IMAPReader();
    
    // Obtener cuentas activas
    logMessage("Obteniendo cuentas de email activas...", 'info');
    $accounts = $emailAccount->getAccountsToCheck();
    
    if (empty($accounts)) {
        logMessage("✗ No hay cuentas de email activas configuradas", 'error');
        logMessage("Solución: Configura una cuenta en settings.html", 'warning');
        echo "</div></body></html>";
        exit;
    }
    
    logMessage("✓ Se encontraron " . count($accounts) . " cuenta(s) activa(s)", 'success');
    
    // Estadísticas
    $totalProcessed = 0;
    $totalErrors = 0;
    $ticketsCreated = [];
    
    echo "<div class='stats'>";
    echo "<div class='stat-card'><div class='stat-value' id='accounts'>" . count($accounts) . "</div><div class='stat-label'>Cuentas</div></div>";
    echo "<div class='stat-card'><div class='stat-value' id='processed'>0</div><div class='stat-label'>Emails Procesados</div></div>";
    echo "<div class='stat-card'><div class='stat-value' id='tickets'>0</div><div class='stat-label'>Tickets Creados</div></div>";
    echo "<div class='stat-card'><div class='stat-value' id='errors'>0</div><div class='stat-label'>Errores</div></div>";
    echo "</div>";
    
    // Procesar cada cuenta
    foreach ($accounts as $account) {
        echo "<h2 style='color: #9cdcfe; margin-top: 30px;'>📧 Procesando: {$account['name']} ({$account['email']})</h2>";
        
        logMessage("Conectando a servidor IMAP: {$account['imap_host']}:{$account['imap_port']}", 'info');
        
        $result = $imapReader->processAccount($account);
        
        if ($result['success']) {
            $processed = $result['emails_processed'];
            $totalProcessed += $processed;
            
            logMessage("✓ {$result['message']}", 'success');
            logMessage("Emails procesados: $processed", 'info');
            
            if ($processed > 0) {
                logMessage("✓ Se crearon $processed nuevo(s) ticket(s)", 'success');
            }
            
            // Actualizar estadísticas
            echo "<script>
                document.getElementById('processed').textContent = $totalProcessed;
                document.getElementById('tickets').textContent = $totalProcessed;
            </script>";
            
            // Mostrar errores si los hay
            if (!empty($result['errors'])) {
                foreach ($result['errors'] as $error) {
                    logMessage("⚠ $error", 'warning');
                    $totalErrors++;
                }
            }
            
        } else {
            logMessage("✗ Error: {$result['message']}", 'error');
            $totalErrors++;
            
            // Diagnóstico de errores comunes
            if (strpos($result['message'], 'connection') !== false || strpos($result['message'], 'conexión') !== false) {
                logMessage("Posibles causas:", 'warning');
                logMessage("  - Credenciales incorrectas (usuario/contraseña)", 'warning');
                logMessage("  - Host o puerto IMAP incorrecto", 'warning');
                logMessage("  - Firewall bloqueando puerto {$account['imap_port']}", 'warning');
                logMessage("  - Servidor IMAP no permite conexiones externas", 'warning');
            }
        }
        
        // Actualizar última verificación
        $emailAccount->updateLastCheck($account['id']);
        
        echo "<script>document.getElementById('errors').textContent = $totalErrors;</script>";
    }
    
    // Resumen final
    echo "<h2 style='color: #4ec9b0; margin-top: 30px;'>📊 Resumen de Ejecución</h2>";
    
    logMessage("=== RESUMEN ===", 'info');
    logMessage("Cuentas verificadas: " . count($accounts), 'info');
    logMessage("Emails procesados: $totalProcessed", $totalProcessed > 0 ? 'success' : 'info');
    logMessage("Tickets creados: $totalProcessed", $totalProcessed > 0 ? 'success' : 'info');
    logMessage("Errores: $totalErrors", $totalErrors > 0 ? 'error' : 'success');
    
    if ($totalProcessed > 0) {
        echo "<h3 style='color: #4ec9b0;'>✓ Tickets Creados</h3>";
        
        // Obtener tickets recientes
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT t.id, t.ticket_number, t.subject, t.status, u.full_name as client_name, t.created_at
            FROM tickets t
            LEFT JOIN users u ON t.client_id = u.id
            WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            ORDER BY t.created_at DESC
        ");
        
        $recentTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (!empty($recentTickets)) {
            echo "<table style='width: 100%; border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr style='background: #1e1e1e;'>";
            echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e;'>Ticket</th>";
            echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e;'>Asunto</th>";
            echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e;'>Cliente</th>";
            echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e;'>Estado</th>";
            echo "<th style='padding: 10px; text-align: left; border-bottom: 1px solid #3e3e3e;'>Creado</th>";
            echo "</tr>";
            
            foreach ($recentTickets as $ticket) {
                echo "<tr>";
                echo "<td style='padding: 10px; border-bottom: 1px solid #3e3e3e;'><a href='ticket-detail.php?id={$ticket['id']}' style='color: #4ec9b0;'>#{$ticket['ticket_number']}</a></td>";
                echo "<td style='padding: 10px; border-bottom: 1px solid #3e3e3e;'>{$ticket['subject']}</td>";
                echo "<td style='padding: 10px; border-bottom: 1px solid #3e3e3e;'>{$ticket['client_name']}</td>";
                echo "<td style='padding: 10px; border-bottom: 1px solid #3e3e3e;'>{$ticket['status']}</td>";
                echo "<td style='padding: 10px; border-bottom: 1px solid #3e3e3e;'>" . date('d/m/Y H:i:s', strtotime($ticket['created_at'])) . "</td>";
                echo "</tr>";
            }
            
            echo "</table>";
        }
    } else {
        logMessage("ℹ No se encontraron emails nuevos para procesar", 'info');
        logMessage("Esto es normal si:", 'info');
        logMessage("  - No hay emails nuevos en el buzón", 'info');
        logMessage("  - Los emails ya fueron procesados anteriormente", 'info');
    }
    
    echo "<p class='timestamp' style='margin-top: 30px;'>Finalizado: " . date('Y-m-d H:i:s') . "</p>";
    
    echo "<div style='margin-top: 30px; padding: 20px; background: #1e1e1e; border-radius: 5px;'>";
    echo "<h3 style='color: #9cdcfe;'>🔄 Próximos Pasos</h3>";
    echo "<ul style='line-height: 2;'>";
    
    if ($totalProcessed > 0) {
        echo "<li style='color: #4ec9b0;'>✓ El sistema está funcionando correctamente</li>";
        echo "<li>Configura un cron job para ejecutar automáticamente cada 5 minutos</li>";
    } else {
        echo "<li>Envía un email de prueba a la cuenta configurada</li>";
        echo "<li>Espera 1-2 minutos y ejecuta este script nuevamente</li>";
    }
    
    if ($totalErrors > 0) {
        echo "<li style='color: #f48771;'>Revisa los errores mostrados arriba</li>";
        echo "<li>Verifica las credenciales IMAP en settings.html</li>";
    }
    
    echo "<li>Para ejecución automática en Windows, usa el Programador de Tareas</li>";
    echo "<li>Para Linux/Mac, configura un cron job</li>";
    echo "</ul>";
    
    echo "<h4 style='color: #9cdcfe;'>Comando para cron (Linux/Mac):</h4>";
    echo "<pre>*/5 * * * * php " . __DIR__ . "/workers/email_checker.php >> " . __DIR__ . "/logs/email_checker.log 2>&1</pre>";
    
    echo "<h4 style='color: #9cdcfe;'>Ejecutar manualmente:</h4>";
    echo "<pre>php workers/email_checker.php</pre>";
    
    echo "</div>";
    
    echo "<div style='text-align: center; margin-top: 30px;'>";
    echo "<button onclick='location.reload()'>🔄 Ejecutar Nuevamente</button>";
    echo "<button onclick='location.href=\"test-email-processing.php\"'>🧪 Ver Diagnóstico Completo</button>";
    echo "<button onclick='location.href=\"tickets.php\"'>📋 Ver Tickets</button>";
    echo "</div>";
    
} catch (Exception $e) {
    logMessage("✗ ERROR CRÍTICO: " . $e->getMessage(), 'error');
    echo "<pre style='color: #f48771;'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
}

echo "</div>
</body>
</html>";
?>

// Made with Bob
