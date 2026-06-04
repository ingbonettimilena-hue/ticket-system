<?php
/**
 * Script de prueba para el sistema de recepción de emails
 * Verifica configuración y simula el proceso de recepción
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/IMAPReader.php';
require_once __DIR__ . '/classes/Ticket.php';

// Requerir autenticación
requireAuth();

echo "<h1>🧪 Prueba del Sistema de Recepción de Emails</h1>";
echo "<hr>";

$emailAccount = new EmailAccount();
$imapReader = new IMAPReader();
$ticket = new Ticket();

// Test 1: Verificar tablas necesarias
echo "<h2>1️⃣ Verificación de Tablas</h2>";
$db = Database::getInstance()->getConnection();

$requiredTables = [
    'email_accounts' => 'Cuentas de email',
    'processed_emails' => 'Control de emails procesados',
    'email_log' => 'Log de emails',
    'tickets' => 'Tickets',
    'attachments' => 'Adjuntos'
];

$allTablesExist = true;
foreach ($requiredTables as $table => $description) {
    $stmt = $db->query("SHOW TABLES LIKE '$table'");
    if ($stmt->fetch()) {
        echo "✅ <strong>$table</strong>: $description<br>";
    } else {
        echo "❌ <strong>$table</strong>: NO EXISTE - $description<br>";
        $allTablesExist = false;
    }
}

if (!$allTablesExist) {
    echo "<p style='color: red;'><strong>⚠️ Faltan tablas necesarias. Ejecuta primero: <a href='fix-email-system.php'>fix-email-system.php</a></strong></p>";
    exit;
}

// Test 2: Verificar cuentas de email configuradas
echo "<br><h2>2️⃣ Cuentas de Email Configuradas</h2>";
$accounts = $emailAccount->getAll();

if (empty($accounts)) {
    echo "<p style='color: orange;'>⚠️ No hay cuentas de email configuradas.</p>";
    echo "<p>Ve a <a href='settings.html'>Configuración → Cuentas de Email</a> para agregar una cuenta.</p>";
} else {
    echo "<p>✅ Encontradas <strong>" . count($accounts) . "</strong> cuenta(s) configurada(s):</p>";
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>ID</th><th>Nombre</th><th>Email</th><th>IMAP</th><th>Estado</th><th>Última Verificación</th><th>Acciones</th>";
    echo "</tr>";
    
    foreach ($accounts as $account) {
        $statusBadge = $account['is_active'] ?
            "<span style='background: #28a745; color: white; padding: 3px 8px; border-radius: 3px;'>Activa</span>" :
            "<span style='background: #6c757d; color: white; padding: 3px 8px; border-radius: 3px;'>Inactiva</span>";
        
        echo "<tr>";
        echo "<td>{$account['id']}</td>";
        echo "<td>{$account['name']}</td>";
        echo "<td>{$account['email']}</td>";
        echo "<td>{$account['imap_host']}:{$account['imap_port']}</td>";
        echo "<td>$statusBadge</td>";
        echo "<td>" . ($account['last_check'] ?? 'Nunca') . "</td>";
        echo "<td>";
        echo "<button onclick='testAccount({$account['id']})' style='padding: 5px 10px; margin: 2px;'>🔌 Probar</button>";
        echo "<button onclick='checkNow({$account['id']})' style='padding: 5px 10px; margin: 2px;'>📧 Verificar</button>";
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 3: Verificar estructura de tickets
echo "<br><h2>3️⃣ Verificación de Estructura de Tickets</h2>";
$stmt = $db->query("DESCRIBE tickets");
$ticketColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);

$requiredColumns = ['client_email', 'client_name', 'email_message_id'];
$missingColumns = [];

foreach ($requiredColumns as $col) {
    if (in_array($col, $ticketColumns)) {
        echo "✅ Campo <code>$col</code> existe<br>";
    } else {
        echo "❌ Campo <code>$col</code> NO existe<br>";
        $missingColumns[] = $col;
    }
}

if (!empty($missingColumns)) {
    echo "<p style='color: red;'><strong>⚠️ Faltan campos necesarios en la tabla tickets</strong></p>";
}

// Test 4: Verificar últimos tickets creados desde email
echo "<br><h2>4️⃣ Últimos Tickets Creados desde Email</h2>";
$stmt = $db->query("
    SELECT id, ticket_number, subject, client_email, client_name, status, created_at
    FROM tickets 
    WHERE email_message_id IS NOT NULL 
    ORDER BY created_at DESC 
    LIMIT 10
");
$emailTickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($emailTickets)) {
    echo "<p>ℹ️ No hay tickets creados desde emails aún.</p>";
} else {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>ID</th><th>Número</th><th>Asunto</th><th>Cliente</th><th>Estado</th><th>Fecha</th>";
    echo "</tr>";
    
    foreach ($emailTickets as $t) {
        echo "<tr>";
        echo "<td>{$t['id']}</td>";
        echo "<td><a href='ticket-detail.php?id={$t['id']}'>{$t['ticket_number']}</a></td>";
        echo "<td>" . htmlspecialchars(substr($t['subject'], 0, 50)) . "</td>";
        echo "<td>{$t['client_name']}<br><small>{$t['client_email']}</small></td>";
        echo "<td>{$t['status']}</td>";
        echo "<td>{$t['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 5: Verificar emails procesados
echo "<br><h2>5️⃣ Emails Procesados Recientemente</h2>";
$stmt = $db->query("
    SELECT pe.*, ea.name as account_name, t.ticket_number
    FROM processed_emails pe
    LEFT JOIN email_accounts ea ON pe.email_account_id = ea.id
    LEFT JOIN tickets t ON pe.ticket_id = t.id
    ORDER BY pe.processed_at DESC
    LIMIT 10
");
$processedEmails = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($processedEmails)) {
    echo "<p>ℹ️ No hay emails procesados aún.</p>";
} else {
    echo "<table border='1' cellpadding='8' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr style='background: #007bff; color: white;'>";
    echo "<th>ID</th><th>Cuenta</th><th>Message ID</th><th>Ticket</th><th>Fecha</th>";
    echo "</tr>";
    
    foreach ($processedEmails as $pe) {
        echo "<tr>";
        echo "<td>{$pe['id']}</td>";
        echo "<td>{$pe['account_name']}</td>";
        echo "<td><small>" . htmlspecialchars(substr($pe['message_id'], 0, 40)) . "...</small></td>";
        echo "<td>" . ($pe['ticket_number'] ? "<a href='ticket-detail.php?id={$pe['ticket_id']}'>{$pe['ticket_number']}</a>" : '-') . "</td>";
        echo "<td>{$pe['processed_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
}

// Test 6: Instrucciones
echo "<br><h2>📋 Instrucciones de Uso</h2>";
echo "<div style='background: #e7f3ff; padding: 15px; border-left: 4px solid #007bff;'>";
echo "<h3>Para configurar el sistema de emails:</h3>";
echo "<ol>";
echo "<li><strong>Agregar cuenta de email:</strong> Ve a <a href='settings.html'>Configuración → Cuentas de Email</a></li>";
echo "<li><strong>Configurar IMAP:</strong> Ingresa servidor, puerto (993), usuario y contraseña</li>";
echo "<li><strong>Configurar SMTP:</strong> Ingresa servidor, puerto (587), usuario y contraseña</li>";
echo "<li><strong>Probar conexión:</strong> Usa el botón '🔌 Probar' en esta página</li>";
echo "<li><strong>Verificar manualmente:</strong> Usa el botón '📧 Verificar' para procesar emails ahora</li>";
echo "<li><strong>Automatizar:</strong> Configura un cron job para ejecutar <code>php workers/email_checker.php</code></li>";
echo "</ol>";
echo "</div>";

echo "<br><h2>🔧 Comandos Útiles</h2>";
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6;'>";
echo "<p><strong>Verificar emails manualmente:</strong></p>";
echo "<code style='display: block; background: #e9ecef; padding: 10px; margin: 5px 0;'>php workers/email_checker.php</code>";
echo "<p><strong>Configurar cron (cada 5 minutos):</strong></p>";
echo "<code style='display: block; background: #e9ecef; padding: 10px; margin: 5px 0;'>*/5 * * * * php /ruta/completa/workers/email_checker.php >> /ruta/logs/email.log 2>&1</code>";
echo "</div>";

?>

<script>
async function testAccount(id) {
    if (!confirm('¿Probar conexión IMAP y SMTP para esta cuenta?')) return;
    
    try {
        const imapResponse = await fetch(`api/email-accounts.php?action=test_imap&id=${id}`);
        const imapResult = await imapResponse.json();
        
        const smtpResponse = await fetch(`api/email-accounts.php?action=test_smtp&id=${id}`);
        const smtpResult = await smtpResponse.json();
        
        let message = '📊 Resultados de Prueba:\n\n';
        message += `IMAP: ${imapResult.success ? '✅ ' + imapResult.message : '❌ ' + imapResult.message}\n`;
        message += `SMTP: ${smtpResult.success ? '✅ ' + smtpResult.message : '❌ ' + smtpResult.message}`;
        
        alert(message);
    } catch (error) {
        alert('❌ Error: ' + error.message);
    }
}

async function checkNow(id) {
    if (!confirm('¿Verificar emails ahora para esta cuenta?')) return;
    
    const btn = event.target;
    btn.disabled = true;
    btn.textContent = '⏳ Verificando...';
    
    try {
        const response = await fetch(`api/email-accounts.php?action=check_now&id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            alert('✅ ' + result.message + '\nEmails procesados: ' + result.emails_processed);
            location.reload();
        } else {
            alert('❌ ' + result.message);
        }
    } catch (error) {
        alert('❌ Error: ' + error.message);
    } finally {
        btn.disabled = false;
        btn.textContent = '📧 Verificar';
    }
}
</script>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1400px;
    margin: 20px auto;
    padding: 20px;
    background: #f5f5f5;
}
h1, h2, h3 {
    color: #333;
}
code {
    background: #e0e0e0;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
    font-size: 0.9em;
}
table {
    background: white;
    width: 100%;
}
th {
    text-align: left;
}
button {
    cursor: pointer;
    background: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
}
button:hover {
    background: #0056b3;
}
button:disabled {
    background: #6c757d;
    cursor: not-allowed;
}
a {
    color: #007bff;
    text-decoration: none;
}
a:hover {
    text-decoration: underline;
}
</style>

// Made with Bob
