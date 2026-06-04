<?php
/**
 * Clase IMAPReader
 * Lee emails desde cuentas IMAP y crea tickets automáticamente
 */

require_once __DIR__ . '/EmailAccount.php';
require_once __DIR__ . '/Ticket.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/EmailFilter.php';

class IMAPReader {
    private $db;
    private $emailAccount;
    private $ticket;
    private $emailFilter;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->emailAccount = new EmailAccount();
        $this->ticket = new Ticket();
        $this->emailFilter = new EmailFilter();
    }
    
    /**
     * Procesar todas las cuentas activas
     */
    public function processAllAccounts() {
        $accounts = $this->emailAccount->getAccountsToCheck();
        $results = [];
        
        foreach ($accounts as $account) {
            $result = $this->processAccount($account);
            $results[] = [
                'account_id' => $account['id'],
                'account_name' => $account['name'],
                'result' => $result
            ];
        }
        
        return $results;
    }
    
    /**
     * Procesar una cuenta específica
     */
    public function processAccount($account) {
        try {
            // Conectar al servidor IMAP
            $mailbox = $this->getMailboxString($account);
            $connection = @imap_open(
                $mailbox, 
                $account['imap_username'], 
                $account['imap_password']
            );
            
            if (!$connection) {
                $error = imap_last_error();
                error_log("IMAP connection failed for account {$account['id']}: $error");
                return [
                    'success' => false,
                    'message' => "Error de conexión: $error",
                    'emails_processed' => 0
                ];
            }
            
            // Buscar emails no leídos
            // Buscar emails de los últimos 30 días (en lugar de solo UNSEEN)
            // Esto permite procesar emails que fueron abiertos en la casilla
            // La tabla processed_emails evitará duplicados
            $date = date('d-M-Y', strtotime('-30 days'));
            $emails = imap_search($connection, "SINCE \"$date\"");
            
            if (!$emails) {
                imap_close($connection);
                $this->emailAccount->updateLastCheck($account['id']);
                return [
                    'success' => true,
                    'message' => 'No hay emails nuevos',
                    'emails_processed' => 0
                ];
            }
            
            $processedCount = 0;
            $errors = [];
            
            foreach ($emails as $emailNumber) {
                try {
                    $result = $this->processEmail($connection, $emailNumber, $account);
                    if ($result['success']) {
                        $processedCount++;
                        // Marcar como leído
                        imap_setflag_full($connection, $emailNumber, "\\Seen");
                    } else {
                        $errors[] = $result['message'];
                    }
                } catch (Exception $e) {
                    $errors[] = "Email #$emailNumber: " . $e->getMessage();
                    error_log("Error processing email #$emailNumber: " . $e->getMessage());
                }
            }
            
            imap_close($connection);
            $this->emailAccount->updateLastCheck($account['id']);
            
            return [
                'success' => true,
                'message' => "Procesados $processedCount de " . count($emails) . " emails",
                'emails_processed' => $processedCount,
                'errors' => $errors
            ];
            
        } catch (Exception $e) {
            error_log("Error in processAccount: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'emails_processed' => 0
            ];
        }
    }
    
    /**
     * Procesar un email individual
     */
    private function processEmail($connection, $emailNumber, $account) {
        // Obtener información del email
        $header = imap_headerinfo($connection, $emailNumber);
        $structure = imap_fetchstructure($connection, $emailNumber);
        
        // Obtener Message-ID para evitar duplicados
        $messageId = $header->message_id ?? uniqid('email_', true);
        
        // Verificar si ya fue procesado
        if ($this->isEmailProcessed($account['id'], $messageId)) {
            return [
                'success' => false,
                'message' => 'Email ya procesado anteriormente'
            ];
        }
        
        // Extraer información del remitente
        $from = $header->from[0];
        $fromEmail = $from->mailbox . '@' . $from->host;
        $fromName = isset($from->personal) ? $this->decodeMimeStr($from->personal) : $fromEmail;
        
        // Extraer asunto
        $subject = isset($header->subject) ? $this->decodeMimeStr($header->subject) : 'Sin asunto';
        
        // Extraer cuerpo del mensaje
        $body = $this->getEmailBody($connection, $emailNumber, $structure);
        
        // ===== NUEVO: Verificar filtros de email =====
        $emailData = [
            'from_email' => $fromEmail,
            'subject' => $subject,
            'body' => $body
        ];
        
        $filterResult = $this->emailFilter->shouldFilterEmail($emailData, $account['id']);
        
        if ($filterResult['should_filter']) {
            // Registrar email filtrado
            $this->emailFilter->logFilteredEmail(
                $account['id'],
                $messageId,
                $fromEmail,
                $subject,
                $filterResult['filter_id'],
                $filterResult['reason'],
                $filterResult['action']
            );
            
            // Marcar como procesado para no volver a intentar
            $this->markEmailAsProcessed($account['id'], $messageId, null);
            
            // Marcar como leído en el servidor
            imap_setflag_full($connection, $emailNumber, "\\Seen");
            
            return [
                'success' => false,
                'message' => 'Email filtrado: ' . $filterResult['reason'],
                'filtered' => true
            ];
        }
        // ===== FIN NUEVO =====
        
        // Crear ticket directamente con información del email
        $ticketData = [
            'subject' => $subject,
            'description' => $body,
            'client_email' => $fromEmail,
            'client_name' => $fromName,
            'category_id' => $account['default_category_id'] ?? 2, // Consulta General por defecto
            'priority' => $account['default_priority'] ?? 'media',
            'status' => 'abierto',
            'assigned_to' => $account['auto_assign_to'],
            'email_message_id' => $messageId
        ];
        
        $ticketId = $this->ticket->create($ticketData);
        
        if ($ticketId) {
            // Registrar email como procesado
            $this->markEmailAsProcessed($account['id'], $messageId, $ticketId);
            
            // Procesar adjuntos si existen
            $this->processAttachments($connection, $emailNumber, $structure, $ticketId);
            
            return [
                'success' => true,
                'message' => "Ticket #$ticketId creado exitosamente",
                'ticket_id' => $ticketId
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Error al crear el ticket'
            ];
        }
    }
    
    /**
     * Obtener string de conexión al mailbox
     */
    private function getMailboxString($account) {
        return "{" . $account['imap_host'] . ":" . $account['imap_port'] . 
               "/imap/" . $account['imap_encryption'] . "}INBOX";
    }
    
    /**
     * Verificar si un email ya fue procesado
     */
    private function isEmailProcessed($accountId, $messageId) {
        try {
            $stmt = $this->db->prepare("
                SELECT id FROM processed_emails 
                WHERE email_account_id = :account_id 
                AND message_id = :message_id
            ");
            $stmt->execute([
                ':account_id' => $accountId,
                ':message_id' => $messageId
            ]);
            return $stmt->fetch() !== false;
        } catch (PDOException $e) {
            error_log("Error checking processed email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Marcar email como procesado
     */
    private function markEmailAsProcessed($accountId, $messageId, $ticketId) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO processed_emails (email_account_id, message_id, ticket_id)
                VALUES (:account_id, :message_id, :ticket_id)
            ");
            return $stmt->execute([
                ':account_id' => $accountId,
                ':message_id' => $messageId,
                ':ticket_id' => $ticketId
            ]);
        } catch (PDOException $e) {
            error_log("Error marking email as processed: " . $e->getMessage());
            return false;
        }
    }
    
    
    /**
     * Obtener cuerpo del email
     */
    private function getEmailBody($connection, $emailNumber, $structure) {
        $body = '';
        
        if (isset($structure->parts) && count($structure->parts)) {
            // Email multiparte
            for ($i = 0; $i < count($structure->parts); $i++) {
                $part = $structure->parts[$i];
                
                if ($part->type == 0) { // TEXT
                    $body = imap_fetchbody($connection, $emailNumber, $i + 1);
                    
                    if ($part->encoding == 3) { // BASE64
                        $body = base64_decode($body);
                    } elseif ($part->encoding == 4) { // QUOTED-PRINTABLE
                        $body = quoted_printable_decode($body);
                    }
                    
                    // Preferir texto plano sobre HTML
                    if (isset($part->subtype) && $part->subtype == 'PLAIN') {
                        break;
                    }
                }
            }
        } else {
            // Email simple
            $body = imap_body($connection, $emailNumber);
            
            if ($structure->encoding == 3) {
                $body = base64_decode($body);
            } elseif ($structure->encoding == 4) {
                $body = quoted_printable_decode($body);
            }
        }
        
        return trim($body);
    }
    
    /**
     * Procesar adjuntos del email
     */
    private function processAttachments($connection, $emailNumber, $structure, $ticketId) {
        if (!isset($structure->parts) || !count($structure->parts)) {
            return;
        }
        
        $uploadDir = __DIR__ . '/../uploads/attachments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        for ($i = 0; $i < count($structure->parts); $i++) {
            $part = $structure->parts[$i];
            
            // Verificar si es un adjunto
            if (isset($part->disposition) && strtolower($part->disposition) == 'attachment') {
                $filename = '';
                
                if (isset($part->dparameters)) {
                    foreach ($part->dparameters as $param) {
                        if (strtolower($param->attribute) == 'filename') {
                            $filename = $this->decodeMimeStr($param->value);
                            break;
                        }
                    }
                }
                
                if (empty($filename) && isset($part->parameters)) {
                    foreach ($part->parameters as $param) {
                        if (strtolower($param->attribute) == 'name') {
                            $filename = $this->decodeMimeStr($param->value);
                            break;
                        }
                    }
                }
                
                if (!empty($filename)) {
                    $data = imap_fetchbody($connection, $emailNumber, $i + 1);
                    
                    if ($part->encoding == 3) { // BASE64
                        $data = base64_decode($data);
                    } elseif ($part->encoding == 4) { // QUOTED-PRINTABLE
                        $data = quoted_printable_decode($data);
                    }
                    
                    // Guardar archivo
                    $safeFilename = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
                    $filepath = $uploadDir . $safeFilename;
                    
                    if (file_put_contents($filepath, $data)) {
                        // Registrar en base de datos
                        $this->saveAttachment($ticketId, $filename, $safeFilename, filesize($filepath));
                    }
                }
            }
        }
    }
    
    /**
     * Guardar información del adjunto en BD
     */
    private function saveAttachment($ticketId, $originalName, $filename, $filesize) {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO attachments (ticket_id, filename, original_filename, file_size, uploaded_by)
                VALUES (:ticket_id, :filename, :original_filename, :file_size, NULL)
            ");
            return $stmt->execute([
                ':ticket_id' => $ticketId,
                ':filename' => $filename,
                ':original_filename' => $originalName,
                ':file_size' => $filesize
            ]);
        } catch (PDOException $e) {
            error_log("Error saving attachment: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Decodificar string MIME
     */
    private function decodeMimeStr($string) {
        $decoded = imap_mime_header_decode($string);
        $result = '';
        foreach ($decoded as $part) {
            $result .= $part->text;
        }
        return $result;
    }
}

// Made with Bob
