<?php
/**
 * Script para probar el procesamiento de emails y creación de tickets
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/IMAPReader.php';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>Test de Procesamiento de Emails</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; border-bottom: 3px solid #667eea; padding-bottom: 10px; }
        h2 { color: #667eea; margin-top: 25px; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; }
        pre { background: #f4f4f4; padding: 15px; border-radius: 5px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #667eea; color: white; }
        .step { background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 15px 0; }
        button { background: #667eea; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 16px; }
        button:hover { background: #5568d3; }
    </style>
</head>
<body>
<div class='container'>
    <h1>🧪 Test de Procesamiento de Emails</h1>
    <p><strong>Fecha:</strong> " . date('Y-m-d H:i:s') . "</p>
";

try {
    $db = Database::getInstance()->getConnection();
    $emailAccount = new EmailAccount();
    $imapReader = new IMAPReader();
    
    // PASO 1: Verificar extensión IMAP
    echo "<div class='step'>";
    echo "<h2>1. Verificar Extensión PHP IMAP</h2>";
    
    if (extension_loaded('imap')) {
        echo "<p class='success'>✅ Extensión php-imap está instalada</p>";
        
        $functions = ['imap_open', 'imap_search', 'imap_headerinfo', 'imap_fetchbody'];
        echo "<p><strong>Funciones IMAP disponibles:</strong></p>";
        echo "<ul>";
        foreach ($functions as $func) {
            $available = function_exists($func);
            echo "<li>" . ($available ? "✅" : "❌") . " $func</li>";
        }
        echo "</ul>";
    } else {
        echo "<p class='error'>❌ Extensión php-imap NO está instalada</p>";
        echo "<p class='warning'>⚠️ Sin esta extensión, el sistema NO puede leer emails.</p>";
        echo "<p><strong>Solución:</strong> Ver <a href='INSTALAR-PHP-IMAP.md'>INSTALAR-PHP-IMAP.md</a></p>";
        echo "</div></div></body></html>";
        exit;
    }
    echo "</div>";
    
    // PASO 2: Verificar cuentas activas
    echo "<div class='step'>";
    echo "<h2>2. Cuentas de Email Activas</h2>";
    
    $accounts = $emailAccount->getAll(true); // Solo activas
    
    if (empty($accounts)) {
        echo "<p class='error'>❌ No hay cuentas de email activas configuradas</p>";
        echo "<p><strong>Solución:</strong></p>";
        echo "<ol>";
        echo "<li>Ve a <a href='settings.html'>Configuración → Cuentas de Email</a></li>";
        echo "<li>Agrega la cuenta contacto@vibolabdev.com</li>";
        echo "<li>Asegúrate de marcar 'Cuenta activa'</li>";
        echo "</ol>";
        echo "</div></div></body></html>";
        exit;
    }
    
    echo "<p class='success'>✅ Se encontraron " . count($accounts) . " cuenta(s) activa(s)</p>";
    
    echo "<table>";
    echo "<tr><th>ID</th><th>Nombre</th><th>Email</th><th>IMAP</th><th>Última Verificación</th><th>Acción</th></tr>";
    
    foreach ($accounts as $account) {
        $lastCheck = $account['last_check'] ? date('d/m/Y H:i', strtotime($account['last_check'])) : 'Nunca';
        
        echo "<tr>";
        echo "<td>{$account['id']}</td>";
        echo "<td>{$account['name']}</td>";
        echo "<td>{$account['email']}</td>";
        echo "<td>{$account['imap_host']}:{$account['imap_port']}</td>";
        echo "<td>$lastCheck</td>";
        echo "<td><button onclick='testAccount({$account['id']})'>Probar Ahora</button></td>";
        echo "</tr>";
    }
    
    echo "</table>";
    echo "</div>";
    
    // PASO 3: Verificar tabla processed_emails
    echo "<div class='step'>";
    echo "<h2>3. Tabla de Emails Procesados</h2>";
    
    try {
        $stmt = $db->query("SHOW TABLES LIKE 'processed_emails'");
        if ($stmt->rowCount() > 0) {
            echo "<p class='success'>✅ Tabla 'processed_emails' existe</p>";
            
            $stmt = $db->query("SELECT COUNT(*) as total FROM processed_emails");
            $total = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            echo "<p class='info'>ℹ️ Emails procesados hasta ahora: $total</p>";
            
            if ($total > 0) {
                $stmt = $db->query("
                    SELECT pe.*, ea.name as account_name, t.ticket_number 
                    FROM processed_emails pe
                    LEFT JOIN email_accounts ea ON pe.email_account_id = ea.id
                    LEFT JOIN tickets t ON pe.ticket_id = t.id
                    ORDER BY pe.processed_at DESC
                    LIMIT 10
                ");
                $processed = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                echo "<p><strong>Últimos 10 emails procesados:</strong></p>";
                echo "<table>";
                echo "<tr><th>ID</th><th>Cuenta</th><th>Message ID</th><th>Ticket</th><th>Fecha</th></tr>";
                
                foreach ($processed as $p) {
                    echo "<tr>";
                    echo "<td>{$p['id']}</td>";
                    echo "<td>{$p['account_name']}</td>";
                    echo "<td>" . substr($p['message_id'], 0, 50) . "...</td>";
                    echo "<td>#{$p['ticket_number']}</td>";
                    echo "<td>" . date('d/m/Y H:i', strtotime($p['processed_at'])) . "</td>";
                    echo "</tr>";
                }
                
                echo "</table>";
            }
        } else {
            echo "<p class='warning'>⚠️ Tabla 'processed_emails' NO existe</p>";
            echo "<p>Creando tabla...</p>";
            
            $sql = "CREATE TABLE IF NOT EXISTS processed_emails (
                id INT AUTO_INCREMENT PRIMARY KEY,
                email_account_id INT NOT NULL,
                message_id VARCHAR(255) NOT NULL,
                ticket_id INT,
                processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY unique_message (email_account_id, message_id),
                FOREIGN KEY (email_account_id) REFERENCES email_accounts(id) ON DELETE CASCADE,
                FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE SET NULL
            )";
            
            $db->exec($sql);
            echo "<p class='success'>✅ Tabla 'processed_emails' creada</p>";
        }
    } catch (Exception $e) {
        echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    
    echo "</div>";
    
    // PASO 4: Probar conexión IMAP de cada cuenta
    echo "<div class='step'>";
    echo "<h2>4. Probar Conexiones IMAP</h2>";
    
    foreach ($accounts as $account) {
        echo "<h3>Cuenta: {$account['name']} ({$account['email']})</h3>";
        
        $result = $emailAccount->testIMAPConnection($account['id']);
        
        if ($result['success']) {
            echo "<p class='success'>✅ Conexión IMAP exitosa</p>";
            echo "<p class='info'>ℹ️ Mensajes en buzón: {$result['messages']}</p>";
        } else {
            echo "<p class='error'>❌ Error de conexión IMAP: {$result['message']}</p>";
            echo "<p><strong>Posibles causas:</strong></p>";
            echo "<ul>";
            echo "<li>Credenciales incorrectas (usuario/contraseña)</li>";
            echo "<li>Host o puerto IMAP incorrecto</li>";
            echo "<li>Firewall bloqueando puerto 993</li>";
            echo "<li>Servidor IMAP no permite conexiones externas</li>";
            echo "</ul>";
        }
    }
    
    echo "</div>";
    
    // PASO 5: Intentar procesar emails ahora
    echo "<div class='step'>";
    echo "<h2>5. Procesar Emails Ahora</h2>";
    
    echo "<p class='info'>ℹ️ Intentando procesar emails de todas las cuentas activas...</p>";
    
    $results = $imapReader->processAllAccounts();
    
    echo "<table>";
    echo "<tr><th>Cuenta</th><th>Resultado</th><th>Emails Procesados</th><th>Detalles</th></tr>";
    
    foreach ($results as $result) {
        $status = $result['result']['success'] ? 
            "<span class='success'>✅ Éxito</span>" : 
            "<span class='error'>❌ Error</span>";
        
        $processed = $result['result']['emails_processed'] ?? 0;
        $message = $result['result']['message'];
        
        echo "<tr>";
        echo "<td>{$result['account_name']}</td>";
        echo "<td>$status</td>";
        echo "<td>$processed</td>";
        echo "<td>$message</td>";
        echo "</tr>";
        
        // Mostrar errores si los hay
        if (!empty($result['result']['errors'])) {
            echo "<tr>";
            echo "<td colspan='4'>";
            echo "<strong>Errores:</strong><ul>";
            foreach ($result['result']['errors'] as $error) {
                echo "<li class='error'>$error</li>";
            }
            echo "</ul></td>";
            echo "</tr>";
        }
    }
    
    echo "</table>";
    echo "</div>";
    
    // PASO 6: Verificar tickets creados recientemente
    echo "<div class='step'>";
    echo "<h2>6. Tickets Creados Recientemente</h2>";
    
    $stmt = $db->query("
        SELECT t.*, u.full_name as client_name
        FROM tickets t
        LEFT JOIN users u ON t.client_id = u.id
        WHERE t.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ORDER BY t.created_at DESC
        LIMIT 10
    ");
    
    $recentTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($recentTickets)) {
        echo "<p class='warning'>⚠️ No se han creado tickets en la última hora</p>";
        echo "<p><strong>Posibles causas:</strong></p>";
        echo "<ul>";
        echo "<li>No hay emails nuevos en el buzón</li>";
        echo "<li>Los emails ya fueron procesados anteriormente</li>";
        echo "<li>Error en la conexión IMAP (ver Paso 4)</li>";
        echo "<li>El worker no se está ejecutando automáticamente</li>";
        echo "</ul>";
    } else {
        echo "<p class='success'>✅ Se encontraron " . count($recentTickets) . " ticket(s) reciente(s)</p>";
        
        echo "<table>";
        echo "<tr><th>ID</th><th>Número</th><th>Asunto</th><th>Cliente</th><th>Estado</th><th>Creado</th></tr>";
        
        foreach ($recentTickets as $ticket) {
            echo "<tr>";
            echo "<td>{$ticket['id']}</td>";
            echo "<td>#{$ticket['ticket_number']}</td>";
            echo "<td>{$ticket['subject']}</td>";
            echo "<td>{$ticket['client_name']}</td>";
            echo "<td>{$ticket['status']}</td>";
            echo "<td>" . date('d/m/Y H:i:s', strtotime($ticket['created_at'])) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    echo "</div>";
    
    // PASO 7: Verificar worker
    echo "<div class='step'>";
    echo "<h2>7. Worker de Verificación Automática</h2>";
    
    $workerFile = __DIR__ . '/workers/email_checker.php';
    
    if (file_exists($workerFile)) {
        echo "<p class='success'>✅ Worker encontrado: workers/email_checker.php</p>";
        
        $logFile = __DIR__ . '/logs/email_checker.log';
        if (file_exists($logFile)) {
            $lastModified = filemtime($logFile);
            $minutesAgo = round((time() - $lastModified) / 60);
            
            echo "<p class='info'>ℹ️ Última ejecución del worker: hace $minutesAgo minutos</p>";
            
            if ($minutesAgo > 10) {
                echo "<p class='warning'>⚠️ El worker no se ha ejecutado recientemente</p>";
            }
            
            // Mostrar últimas líneas del log
            $lines = file($logFile);
            $lastLines = array_slice($lines, -15);
            echo "<p><strong>Últimas líneas del log:</strong></p>";
            echo "<pre>" . htmlspecialchars(implode('', $lastLines)) . "</pre>";
        } else {
            echo "<p class='warning'>⚠️ No se encontró log del worker. Nunca se ha ejecutado.</p>";
        }
        
        echo "<p><strong>Para ejecutar manualmente:</strong></p>";
        echo "<pre>php workers/email_checker.php</pre>";
        
        echo "<p><strong>Para configurar ejecución automática (cron):</strong></p>";
        echo "<pre>*/5 * * * * php " . __DIR__ . "/workers/email_checker.php >> " . __DIR__ . "/logs/email_checker.log 2>&1</pre>";
        
    } else {
        echo "<p class='error'>❌ Worker no encontrado</p>";
    }
    
    echo "</div>";
    
    // RESUMEN
    echo "<div class='step' style='background: #d4edda; border-left-color: #28a745;'>";
    echo "<h2>📋 Resumen y Recomendaciones</h2>";
    
    echo "<p><strong>Para que los emails generen tickets automáticamente:</strong></p>";
    echo "<ol>";
    echo "<li>✅ Extensión php-imap instalada: " . (extension_loaded('imap') ? "SÍ" : "NO") . "</li>";
    echo "<li>✅ Cuenta activa configurada: " . (count($accounts) > 0 ? "SÍ" : "NO") . "</li>";
    echo "<li>✅ Conexión IMAP funcional: Verificar en Paso 4</li>";
    echo "<li>✅ Worker configurado: Verificar en Paso 7</li>";
    echo "</ol>";
    
    echo "<p><strong>Prueba manual:</strong></p>";
    echo "<ol>";
    echo "<li>Envía un email a contacto@vibolabdev.com</li>";
    echo "<li>Espera 1-2 minutos</li>";
    echo "<li>Ejecuta: <code>php workers/email_checker.php</code></li>";
    echo "<li>Verifica si se creó un ticket en el sistema</li>";
    echo "</ol>";
    
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='error'>";
    echo "<h2>❌ Error Crítico</h2>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
    echo "</div>";
}

echo "
<script>
function testAccount(accountId) {
    if (confirm('¿Procesar emails de esta cuenta ahora?')) {
        window.location.href = 'api/email-accounts.php?action=check_now&id=' + accountId;
    }
}
</script>
</div>
</body>
</html>";
?>

// Made with Bob
