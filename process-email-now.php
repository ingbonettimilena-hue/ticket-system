<?php
/**
 * Script para procesar emails y crear tickets CON LOGS DETALLADOS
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

$accountId = isset($_GET['id']) ? intval($_GET['id']) : 0;

echo "<h1>🔄 Procesamiento de Emails con Logs Detallados</h1>";
echo "<hr>";

if ($accountId == 0) {
    echo "<p style='color: red;'>❌ No se proporcionó ID de cuenta</p>";
    exit;
}

echo "<h2>Paso 1: Obtener cuenta</h2>";
$emailAccount = new EmailAccount();
$account = $emailAccount->getById($accountId, true);

if (!$account) {
    echo "<p style='color: red;'>❌ Cuenta no encontrada</p>";
    exit;
}

echo "<p style='color: green;'>✅ Cuenta: {$account['name']} ({$account['email']})</p>";

echo "<h2>Paso 2: Conectar a IMAP</h2>";
$mailbox = "{" . $account['imap_host'] . ":" . $account['imap_port'] . "/imap/" . $account['imap_encryption'] . "}INBOX";
echo "<p>Mailbox: <code>$mailbox</code></p>";

$connection = @imap_open($mailbox, $account['imap_username'], $account['imap_password']);

if (!$connection) {
    echo "<p style='color: red;'>❌ Error IMAP: " . imap_last_error() . "</p>";
    exit;
}

echo "<p style='color: green;'>✅ Conectado a IMAP</p>";

echo "<h2>Paso 3: Buscar emails no leídos</h2>";
$emails = imap_search($connection, 'UNSEEN');

if (!$emails) {
    echo "<p style='color: orange;'>ℹ️ No hay emails no leídos</p>";
    imap_close($connection);
    exit;
}

echo "<p style='color: green;'>✅ Encontrados " . count($emails) . " email(s) no leído(s)</p>";

echo "<h2>Paso 4: Procesar cada email</h2>";

$db = Database::getInstance()->getConnection();
$ticket = new Ticket();

foreach ($emails as $emailNumber) {
    echo "<div style='border: 2px solid #007bff; padding: 15px; margin: 10px 0; background: #f8f9fa;'>";
    echo "<h3>📧 Email #$emailNumber</h3>";
    
    try {
        // Obtener información del email
        echo "<p><strong>4.1:</strong> Obteniendo header...</p>";
        $header = imap_headerinfo($connection, $emailNumber);
        $structure = imap_fetchstructure($connection, $emailNumber);
        
        // Extraer remitente
        echo "<p><strong>4.2:</strong> Extrayendo remitente...</p>";
        $from = $header->from[0];
        $fromEmail = $from->mailbox . '@' . $from->host;
        $fromName = isset($from->personal) ? imap_utf8($from->personal) : $fromEmail;
        echo "<p>De: <strong>$fromName</strong> <$fromEmail></p>";
        
        // Extraer asunto
        echo "<p><strong>4.3:</strong> Extrayendo asunto...</p>";
        $subject = isset($header->subject) ? imap_utf8($header->subject) : 'Sin asunto';
        echo "<p>Asunto: <strong>$subject</strong></p>";
        
        // Extraer cuerpo
        echo "<p><strong>4.4:</strong> Extrayendo cuerpo del mensaje...</p>";
        $body = '';
        if (isset($structure->parts) && count($structure->parts)) {
            for ($i = 0; $i < count($structure->parts); $i++) {
                $part = $structure->parts[$i];
                if ($part->type == 0) {
                    $body = imap_fetchbody($connection, $emailNumber, $i + 1);
                    if ($part->encoding == 3) {
                        $body = base64_decode($body);
                    } elseif ($part->encoding == 4) {
                        $body = quoted_printable_decode($body);
                    }
                    if (isset($part->subtype) && $part->subtype == 'PLAIN') {
                        break;
                    }
                }
            }
        } else {
            $body = imap_body($connection, $emailNumber);
            if ($structure->encoding == 3) {
                $body = base64_decode($body);
            } elseif ($structure->encoding == 4) {
                $body = quoted_printable_decode($body);
            }
        }
        $body = trim($body);
        echo "<p>Cuerpo: " . substr($body, 0, 100) . "...</p>";
        
        // Message ID
        echo "<p><strong>4.5:</strong> Obteniendo Message-ID...</p>";
        $messageId = $header->message_id ?? uniqid('email_', true);
        echo "<p>Message-ID: <code>$messageId</code></p>";
        
        // Verificar si ya fue procesado
        echo "<p><strong>4.6:</strong> Verificando si ya fue procesado...</p>";
        $stmt = $db->prepare("SELECT id FROM processed_emails WHERE email_account_id = ? AND message_id = ?");
        $stmt->execute([$accountId, $messageId]);
        
        if ($stmt->fetch()) {
            echo "<p style='color: orange;'>⚠️ Este email ya fue procesado anteriormente</p>";
            echo "</div>";
            continue;
        }
        echo "<p style='color: green;'>✅ Email nuevo</p>";
        
        // Preparar datos del ticket
        echo "<p><strong>4.7:</strong> Preparando datos del ticket...</p>";
        $ticketData = [
            'subject' => $subject,
            'description' => $body,
            'client_email' => $fromEmail,
            'client_name' => $fromName,
            'category_id' => $account['default_category_id'] ?? 2,
            'priority' => $account['default_priority'] ?? 'media',
            'status' => 'abierto',
            'assigned_to' => $account['auto_assign_to'],
            'email_message_id' => $messageId
        ];
        
        echo "<pre style='background: #e9ecef; padding: 10px;'>";
        print_r($ticketData);
        echo "</pre>";
        
        // Crear ticket
        echo "<p><strong>4.8:</strong> Creando ticket...</p>";
        try {
            $ticketId = $ticket->create($ticketData);
            
            if ($ticketId) {
                echo "<p style='color: green; font-size: 1.2em;'><strong>✅ TICKET CREADO: ID #$ticketId</strong></p>";
                
                // Marcar como procesado
                echo "<p><strong>4.9:</strong> Marcando email como procesado...</p>";
                $stmt = $db->prepare("INSERT INTO processed_emails (email_account_id, message_id, ticket_id) VALUES (?, ?, ?)");
                $stmt->execute([$accountId, $messageId, $ticketId]);
                echo "<p style='color: green;'>✅ Registrado en processed_emails</p>";
                
                // Marcar como leído
                echo "<p><strong>4.10:</strong> Marcando email como leído...</p>";
                imap_setflag_full($connection, $emailNumber, "\\Seen");
                echo "<p style='color: green;'>✅ Email marcado como leído</p>";
                
                echo "<p><a href='ticket-detail.php?id=$ticketId' target='_blank' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px;'>Ver Ticket #$ticketId</a></p>";
            } else {
                echo "<p style='color: red;'><strong>❌ Error: create() retornó false</strong></p>";
            }
        } catch (Exception $e) {
            echo "<p style='color: red;'><strong>❌ Excepción al crear ticket:</strong> " . $e->getMessage() . "</p>";
            echo "<pre>" . $e->getTraceAsString() . "</pre>";
        }
        
    } catch (Exception $e) {
        echo "<p style='color: red;'><strong>❌ Error procesando email:</strong> " . $e->getMessage() . "</p>";
        echo "<pre>" . $e->getTraceAsString() . "</pre>";
    }
    
    echo "</div>";
}

imap_close($connection);

echo "<hr>";
echo "<h2>✅ Proceso Completado</h2>";
echo "<p><a href='tickets.php'>Ver todos los tickets</a> | <a href='test-email-system.php'>Volver a pruebas</a></p>";
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 1200px;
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
}
</style>

// Made with Bob
