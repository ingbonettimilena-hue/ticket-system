<?php
/**
 * Script de depuración para verificación de emails
 * Muestra información detallada del proceso
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/IMAPReader.php';

// Requerir autenticación
requireAuth();

$accountId = isset($_GET['id']) ? intval($_GET['id']) : 0;

echo "<h1>🔍 Depuración de Verificación de Emails</h1>";
echo "<hr>";

if ($accountId == 0) {
    echo "<p style='color: red;'>❌ No se proporcionó ID de cuenta</p>";
    echo "<p><a href='test-email-system.php'>Volver</a></p>";
    exit;
}

echo "<h2>1️⃣ Obteniendo cuenta ID: $accountId</h2>";

$emailAccount = new EmailAccount();
$account = $emailAccount->getById($accountId, true);

if (!$account) {
    echo "<p style='color: red;'>❌ Cuenta no encontrada</p>";
    echo "<p><a href='test-email-system.php'>Volver</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Cuenta encontrada: <strong>{$account['name']}</strong> ({$account['email']})</p>";

echo "<h3>Datos de la cuenta:</h3>";
echo "<table border='1' cellpadding='8' style='border-collapse: collapse;'>";
echo "<tr><th>Campo</th><th>Valor</th></tr>";
echo "<tr><td>ID</td><td>{$account['id']}</td></tr>";
echo "<tr><td>Nombre</td><td>{$account['name']}</td></tr>";
echo "<tr><td>Email</td><td>{$account['email']}</td></tr>";
echo "<tr><td>IMAP Host</td><td>{$account['imap_host']}</td></tr>";
echo "<tr><td>IMAP Port</td><td>{$account['imap_port']}</td></tr>";
echo "<tr><td>IMAP Encryption</td><td>{$account['imap_encryption']}</td></tr>";
echo "<tr><td>IMAP Username</td><td>{$account['imap_username']}</td></tr>";
echo "<tr><td>IMAP Password</td><td>" . (empty($account['imap_password']) ? '❌ VACÍA' : '✅ Configurada (' . strlen($account['imap_password']) . ' caracteres)') . "</td></tr>";
echo "<tr><td>Activa</td><td>" . ($account['is_active'] ? '✅ Sí' : '❌ No') . "</td></tr>";
echo "</table>";

if (!$account['is_active']) {
    echo "<p style='color: orange;'>⚠️ La cuenta está INACTIVA. Actívala en la configuración.</p>";
}

echo "<br><h2>2️⃣ Probando conexión IMAP</h2>";

$mailbox = "{" . $account['imap_host'] . ":" . $account['imap_port'] . "/imap/" . $account['imap_encryption'] . "}INBOX";
echo "<p>Mailbox string: <code>$mailbox</code></p>";
echo "<p>Intentando conectar...</p>";

$connection = @imap_open($mailbox, $account['imap_username'], $account['imap_password']);

if (!$connection) {
    $error = imap_last_error();
    echo "<p style='color: red;'>❌ Error de conexión IMAP: <strong>$error</strong></p>";
    echo "<h3>Posibles causas:</h3>";
    echo "<ul>";
    echo "<li>Servidor IMAP incorrecto</li>";
    echo "<li>Puerto incorrecto</li>";
    echo "<li>Usuario o contraseña incorrectos</li>";
    echo "<li>Encriptación incorrecta (prueba cambiar entre SSL y TLS)</li>";
    echo "<li>Firewall bloqueando la conexión</li>";
    echo "<li>IMAP no habilitado en el servidor de correo</li>";
    echo "</ul>";
    echo "<p><a href='test-email-system.php'>Volver</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Conexión IMAP exitosa</p>";

echo "<br><h2>3️⃣ Verificando buzón</h2>";

$check = imap_check($connection);
echo "<p>Total de mensajes: <strong>{$check->Nmsgs}</strong></p>";
echo "<p>Mensajes recientes: <strong>{$check->Recent}</strong></p>";

echo "<br><h2>4️⃣ Buscando emails no leídos</h2>";

$emails = imap_search($connection, 'UNSEEN');

if (!$emails) {
    echo "<p style='color: orange;'>ℹ️ No hay emails no leídos</p>";
    echo "<p>Total de emails en el buzón: {$check->Nmsgs}</p>";
    
    if ($check->Nmsgs > 0) {
        echo "<br><h3>Últimos 5 emails (leídos o no):</h3>";
        $start = max(1, $check->Nmsgs - 4);
        for ($i = $check->Nmsgs; $i >= $start; $i--) {
            $header = imap_headerinfo($connection, $i);
            $from = $header->from[0];
            $fromEmail = $from->mailbox . '@' . $from->host;
            $subject = isset($header->subject) ? imap_utf8($header->subject) : 'Sin asunto';
            $date = date('Y-m-d H:i:s', strtotime($header->date));
            $seen = (strpos($header->Unseen, 'U') === false) ? '✅ Leído' : '📧 No leído';
            
            echo "<p><strong>Email #{$i}</strong>: $seen<br>";
            echo "De: $fromEmail<br>";
            echo "Asunto: $subject<br>";
            echo "Fecha: $date</p>";
        }
    }
    
    imap_close($connection);
    echo "<p><a href='test-email-system.php'>Volver</a></p>";
    exit;
}

echo "<p style='color: green;'>✅ Encontrados <strong>" . count($emails) . "</strong> email(s) no leído(s)</p>";

echo "<br><h2>5️⃣ Procesando emails</h2>";

$imapReader = new IMAPReader();
$processedCount = 0;
$errors = [];

foreach ($emails as $emailNumber) {
    echo "<h3>📧 Procesando email #$emailNumber</h3>";
    
    try {
        $header = imap_headerinfo($connection, $emailNumber);
        $from = $header->from[0];
        $fromEmail = $from->mailbox . '@' . $from->host;
        $fromName = isset($from->personal) ? imap_utf8($from->personal) : $fromEmail;
        $subject = isset($header->subject) ? imap_utf8($header->subject) : 'Sin asunto';
        $messageId = $header->message_id ?? uniqid('email_', true);
        
        echo "<p>";
        echo "<strong>De:</strong> $fromName <$fromEmail><br>";
        echo "<strong>Asunto:</strong> $subject<br>";
        echo "<strong>Message-ID:</strong> $messageId<br>";
        echo "</p>";
        
        // Verificar si ya fue procesado
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT id FROM processed_emails WHERE email_account_id = ? AND message_id = ?");
        $stmt->execute([$accountId, $messageId]);
        
        if ($stmt->fetch()) {
            echo "<p style='color: orange;'>⚠️ Este email ya fue procesado anteriormente</p>";
            continue;
        }
        
        echo "<p style='color: green;'>✅ Email nuevo, procesando...</p>";
        
        // Aquí iría el procesamiento real
        // Por ahora solo mostramos la información
        
        $processedCount++;
        
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
        $errors[] = "Email #$emailNumber: " . $e->getMessage();
    }
}

imap_close($connection);

echo "<br><hr>";
echo "<h2>📊 Resumen</h2>";
echo "<p>✅ Emails procesados: <strong>$processedCount</strong></p>";
if (!empty($errors)) {
    echo "<p style='color: red;'>❌ Errores: <strong>" . count($errors) . "</strong></p>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
}

echo "<br><p><a href='test-email-system.php'>Volver a pruebas</a></p>";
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
table {
    background: white;
}
th {
    background: #007bff;
    color: white;
    text-align: left;
}
</style>

// Made with Bob
