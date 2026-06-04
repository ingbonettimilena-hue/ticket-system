<?php
/**
 * Script de diagnóstico para verificar emails en la cuenta IMAP
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/EmailAccount.php';

echo "=== Diagnóstico de Emails IMAP ===\n\n";

try {
    $emailAccount = new EmailAccount();
    $accounts = $emailAccount->getAccountsToCheck();
    
    if (empty($accounts)) {
        echo "✗ No hay cuentas de email activas configuradas\n";
        exit(1);
    }
    
    foreach ($accounts as $account) {
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
        echo "Cuenta: {$account['name']} ({$account['email']})\n";
        echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";
        
        // Construir string de conexión IMAP
        $mailbox = "{" . $account['imap_host'] . ":" . $account['imap_port'] . 
                   "/imap/" . $account['imap_encryption'] . "}INBOX";
        
        echo "Conectando a: $mailbox\n";
        echo "Usuario: {$account['imap_username']}\n\n";
        
        // Intentar conectar
        $connection = @imap_open(
            $mailbox,
            $account['imap_username'],
            $account['imap_password']
        );
        
        if (!$connection) {
            $error = imap_last_error();
            echo "✗ ERROR DE CONEXIÓN: $error\n\n";
            
            echo "Posibles causas:\n";
            echo "  1. Credenciales incorrectas\n";
            echo "  2. Servidor IMAP no accesible\n";
            echo "  3. Puerto o encriptación incorrectos\n";
            echo "  4. Extensión php-imap no instalada\n\n";
            
            continue;
        }
        
        echo "✓ Conexión exitosa\n\n";
        
        // Obtener información del buzón
        $check = imap_check($connection);
        echo "Información del buzón:\n";
        echo "  Total de mensajes: {$check->Nmsgs}\n";
        echo "  Mensajes recientes: {$check->Recent}\n";
        echo "  Fecha: {$check->Date}\n\n";
        
        // Buscar emails no leídos
        echo "Buscando emails no leídos (UNSEEN)...\n";
        $unseenEmails = imap_search($connection, 'UNSEEN');
        
        if ($unseenEmails) {
            echo "✓ Encontrados " . count($unseenEmails) . " email(s) no leído(s)\n\n";
            
            echo "Detalles de los emails no leídos:\n";
            echo "─────────────────────────────────────────────────────\n";
            
            foreach ($unseenEmails as $emailNum) {
                $header = imap_headerinfo($connection, $emailNum);
                
                $from = $header->from[0];
                $fromEmail = $from->mailbox . '@' . $from->host;
                $fromName = isset($from->personal) ? imap_utf8($from->personal) : $fromEmail;
                
                $subject = isset($header->subject) ? imap_utf8($header->subject) : 'Sin asunto';
                $date = date('d/m/Y H:i', strtotime($header->date));
                
                echo "\nEmail #$emailNum:\n";
                echo "  De: $fromName <$fromEmail>\n";
                echo "  Asunto: $subject\n";
                echo "  Fecha: $date\n";
                echo "  Message-ID: {$header->message_id}\n";
            }
            
            echo "\n─────────────────────────────────────────────────────\n";
            
        } else {
            echo "✓ No hay emails no leídos (UNSEEN)\n\n";
            
            // Buscar TODOS los emails
            echo "Buscando TODOS los emails...\n";
            $allEmails = imap_search($connection, 'ALL');
            
            if ($allEmails) {
                echo "✓ Total de emails en el buzón: " . count($allEmails) . "\n\n";
                
                // Mostrar los últimos 5
                $lastEmails = array_slice($allEmails, -5);
                echo "Últimos 5 emails (pueden estar leídos):\n";
                echo "─────────────────────────────────────────────────────\n";
                
                foreach ($lastEmails as $emailNum) {
                    $header = imap_headerinfo($connection, $emailNum);
                    
                    $from = $header->from[0];
                    $fromEmail = $from->mailbox . '@' . $from->host;
                    $subject = isset($header->subject) ? imap_utf8($header->subject) : 'Sin asunto';
                    $date = date('d/m/Y H:i', strtotime($header->date));
                    
                    // Verificar si está leído
                    $status = imap_fetch_overview($connection, $emailNum)[0];
                    $seen = $status->seen ? '✓ Leído' : '✗ No leído';
                    
                    echo "\nEmail #$emailNum: $seen\n";
                    echo "  De: $fromEmail\n";
                    echo "  Asunto: $subject\n";
                    echo "  Fecha: $date\n";
                }
                
                echo "\n─────────────────────────────────────────────────────\n";
            } else {
                echo "✗ No hay emails en el buzón\n";
            }
        }
        
        imap_close($connection);
        echo "\n";
    }
    
    echo "\n=== Resumen ===\n\n";
    echo "Si no hay emails no leídos:\n";
    echo "  1. Envíe un email de prueba a la cuenta configurada\n";
    echo "  2. NO abra el email en el cliente de correo\n";
    echo "  3. Ejecute nuevamente: php auto-email-checker.php\n";
    echo "  4. El sistema debería crear un ticket automáticamente\n\n";
    
    echo "Si hay emails no leídos pero no se crean tickets:\n";
    echo "  1. Revise los logs en: logs/activity.log\n";
    echo "  2. Verifique que la tabla processed_emails exista\n";
    echo "  3. Ejecute: php fix-processed-emails-table.php\n\n";
    
} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
?>

// Made with Bob
