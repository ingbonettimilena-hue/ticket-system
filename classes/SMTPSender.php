<?php
/**
 * Clase SMTPSender
 * Envía emails usando SMTP
 */

require_once __DIR__ . '/EmailAccount.php';
require_once __DIR__ . '/Database.php';

class SMTPSender {
    private $db;
    private $emailAccount;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->emailAccount = new EmailAccount();
    }
    
    /**
     * Enviar email usando una cuenta específica
     */
    public function sendEmail($accountId, $to, $subject, $body, $isHtml = true, $attachments = []) {
        $account = $this->emailAccount->getById($accountId, true);
        
        if (!$account) {
            error_log("SMTPSender: Cuenta de email no encontrada (ID: $accountId)");
            return [
                'success' => false,
                'message' => 'Cuenta de email no encontrada'
            ];
        }
        
        error_log("SMTPSender: Intentando enviar email a $to desde {$account['email']}");
        
        try {
            // Crear socket de conexión
            $smtp = $this->connectToSMTP($account);
            
            if (!$smtp['success']) {
                error_log("SMTPSender: Error de conexión - " . $smtp['message']);
                return $smtp;
            }
            
            $socket = $smtp['socket'];
            
            // Autenticación
            $auth = $this->authenticateSMTP($socket, $account);
            if (!$auth['success']) {
                error_log("SMTPSender: Error de autenticación - " . $auth['message']);
                fclose($socket);
                return $auth;
            }
            
            error_log("SMTPSender: Autenticación exitosa");
            
            // Enviar comandos SMTP
            $mailFromResponse = $this->smtpCommand($socket, "MAIL FROM: <{$account['email']}>");
            if (strpos($mailFromResponse, '250') !== 0) {
                error_log("SMTPSender: Error en MAIL FROM - $mailFromResponse");
                fclose($socket);
                return [
                    'success' => false,
                    'message' => 'Error en MAIL FROM: ' . $mailFromResponse
                ];
            }
            
            $rcptToResponse = $this->smtpCommand($socket, "RCPT TO: <$to>");
            if (strpos($rcptToResponse, '250') !== 0) {
                error_log("SMTPSender: Error en RCPT TO - $rcptToResponse");
                fclose($socket);
                return [
                    'success' => false,
                    'message' => 'Error en RCPT TO: ' . $rcptToResponse
                ];
            }
            
            $dataResponse = $this->smtpCommand($socket, "DATA");
            if (strpos($dataResponse, '354') !== 0) {
                error_log("SMTPSender: Error en DATA - $dataResponse");
                fclose($socket);
                return [
                    'success' => false,
                    'message' => 'Error en DATA: ' . $dataResponse
                ];
            }
            
            // Construir mensaje
            $message = $this->buildMessage($account['email'], $to, $subject, $body, $isHtml, $attachments);
            
            // Enviar mensaje
            fputs($socket, $message . "\r\n.\r\n");
            $response = fgets($socket, 512);
            
            error_log("SMTPSender: Respuesta final del servidor - $response");
            
            // Cerrar conexión
            $this->smtpCommand($socket, "QUIT");
            fclose($socket);
            
            if (strpos($response, '250') === 0) {
                error_log("SMTPSender: Email enviado exitosamente a $to");
                return [
                    'success' => true,
                    'message' => 'Email enviado exitosamente'
                ];
            } else {
                error_log("SMTPSender: Error al enviar email - $response");
                return [
                    'success' => false,
                    'message' => 'Error al enviar email: ' . $response
                ];
            }
            
        } catch (Exception $e) {
            error_log("SMTPSender: Excepción - " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Enviar notificación de nuevo ticket
     */
    public function sendNewTicketNotification($ticketId, $accountId = null) {
        try {
            // Obtener información del ticket
            $stmt = $this->db->prepare("
                SELECT t.*, u.email as client_email, u.full_name as client_name,
                       c.name as category_name
                FROM tickets t
                JOIN users u ON t.client_id = u.id
                LEFT JOIN categories c ON t.category_id = c.id
                WHERE t.id = :ticket_id
            ");
            $stmt->execute([':ticket_id' => $ticketId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            // Si no se especifica cuenta, usar la primera activa
            if (!$accountId) {
                $accounts = $this->emailAccount->getAll(true);
                if (empty($accounts)) {
                    return ['success' => false, 'message' => 'No hay cuentas de email configuradas'];
                }
                $accountId = $accounts[0]['id'];
            }
            
            $subject = "Nuevo Ticket #{$ticket['ticket_number']} - {$ticket['subject']}";
            $body = $this->getNewTicketEmailTemplate($ticket);
            
            return $this->sendEmail($accountId, $ticket['client_email'], $subject, $body, true);
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Enviar notificación de actualización de ticket
     */
    public function sendTicketUpdateNotification($ticketId, $updateMessage, $accountId = null) {
        try {
            $stmt = $this->db->prepare("
                SELECT t.*, u.email as client_email, u.full_name as client_name
                FROM tickets t
                JOIN users u ON t.client_id = u.id
                WHERE t.id = :ticket_id
            ");
            $stmt->execute([':ticket_id' => $ticketId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$ticket) {
                return ['success' => false, 'message' => 'Ticket no encontrado'];
            }
            
            if (!$accountId) {
                $accounts = $this->emailAccount->getAll(true);
                if (empty($accounts)) {
                    return ['success' => false, 'message' => 'No hay cuentas de email configuradas'];
                }
                $accountId = $accounts[0]['id'];
            }
            
            $subject = "Actualización Ticket #{$ticket['ticket_number']} - {$ticket['subject']}";
            $body = $this->getTicketUpdateEmailTemplate($ticket, $updateMessage);
            
            return $this->sendEmail($accountId, $ticket['client_email'], $subject, $body, true);
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Conectar al servidor SMTP
     */
    private function connectToSMTP($account) {
        try {
            $host = $account['smtp_host'];
            $port = $account['smtp_port'];
            $encryption = strtolower($account['smtp_encryption'] ?? 'none');
            
            // Para SSL (puerto 465), usar ssl:// en el host
            if ($encryption === 'ssl') {
                $host = "ssl://{$host}";
            }
            
            $socket = @fsockopen($host, $port, $errno, $errstr, 30);
            
            if (!$socket) {
                return [
                    'success' => false,
                    'message' => "Error de conexión SMTP: $errstr ($errno)"
                ];
            }
            
            // Leer respuesta de bienvenida (puede ser multi-línea)
            $response = '';
            while ($line = fgets($socket, 512)) {
                $response .= $line;
                // Si la línea no tiene guión después del código, es la última
                if (preg_match('/^\d{3} /', $line)) {
                    break;
                }
            }
            
            if (strpos($response, '220') !== 0) {
                fclose($socket);
                return [
                    'success' => false,
                    'message' => "Error en respuesta SMTP: $response"
                ];
            }
            
            // EHLO
            $ehloResponse = $this->smtpCommand($socket, "EHLO {$account['smtp_host']}", true);
            
            // STARTTLS para TLS (puerto 587) - Intentar pero no fallar si no funciona
            if ($encryption === 'tls') {
                $starttlsResponse = $this->smtpCommand($socket, "STARTTLS");
                
                if (strpos($starttlsResponse, '220') === 0) {
                    // Intentar habilitar encriptación TLS
                    $cryptoResult = @stream_socket_enable_crypto(
                        $socket,
                        true,
                        STREAM_CRYPTO_METHOD_ANY_CLIENT
                    );
                    
                    if ($cryptoResult) {
                        // TLS exitoso, enviar EHLO nuevamente
                        $this->smtpCommand($socket, "EHLO {$account['smtp_host']}");
                    } else {
                        // TLS falló, pero continuar sin encriptación
                        // Algunos servidores aceptan conexión sin TLS en puerto 587
                        error_log("Advertencia: No se pudo habilitar TLS, continuando sin encriptación");
                    }
                }
                // Si STARTTLS no está disponible, continuar sin él
            }
            
            return [
                'success' => true,
                'socket' => $socket
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Autenticar en el servidor SMTP
     */
    private function authenticateSMTP($socket, $account) {
        try {
            $this->smtpCommand($socket, "AUTH LOGIN");
            $this->smtpCommand($socket, base64_encode($account['smtp_username']));
            $response = $this->smtpCommand($socket, base64_encode($account['smtp_password']));
            
            if (strpos($response, '235') === 0) {
                return ['success' => true];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error de autenticación SMTP: ' . $response
                ];
            }
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Enviar comando SMTP y obtener respuesta
     */
    private function smtpCommand($socket, $command, $multiline = false) {
        fputs($socket, $command . "\r\n");
        
        if ($multiline) {
            // Leer respuesta multi-línea
            $response = '';
            while ($line = fgets($socket, 512)) {
                $response .= $line;
                // Si la línea no tiene guión después del código, es la última
                if (preg_match('/^\d{3} /', $line)) {
                    break;
                }
            }
            return $response;
        } else {
            return fgets($socket, 512);
        }
    }
    
    /**
     * Construir mensaje de email
     */
    private function buildMessage($from, $to, $subject, $body, $isHtml, $attachments = []) {
        $boundary = md5(time());
        
        $headers = [
            "From: $from",
            "To: $to",
            "Subject: $subject",
            "MIME-Version: 1.0",
            "Content-Type: multipart/mixed; boundary=\"$boundary\""
        ];
        
        $message = implode("\r\n", $headers) . "\r\n\r\n";
        
        // Cuerpo del mensaje
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: " . ($isHtml ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $message .= $body . "\r\n\r\n";
        
        // Adjuntos
        foreach ($attachments as $attachment) {
            if (file_exists($attachment['path'])) {
                $content = chunk_split(base64_encode(file_get_contents($attachment['path'])));
                $message .= "--$boundary\r\n";
                $message .= "Content-Type: application/octet-stream; name=\"{$attachment['name']}\"\r\n";
                $message .= "Content-Transfer-Encoding: base64\r\n";
                $message .= "Content-Disposition: attachment; filename=\"{$attachment['name']}\"\r\n\r\n";
                $message .= $content . "\r\n";
            }
        }
        
        $message .= "--$boundary--";
        
        return $message;
    }
    
    /**
     * Template para email de nuevo ticket
     */
    private function getNewTicketEmailTemplate($ticket) {
        $ticketUrl = SITE_URL . "/ticket-detail.php?id=" . $ticket['id'];
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                .content { background: #f8f9fa; padding: 20px; }
                .ticket-info { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #667eea; }
                .button { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 15px 0; }
                .footer { text-align: center; padding: 20px; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎫 Nuevo Ticket Creado</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>{$ticket['client_name']}</strong>,</p>
                    <p>Tu ticket ha sido creado exitosamente y nuestro equipo lo revisará pronto.</p>
                    
                    <div class='ticket-info'>
                        <p><strong>Número de Ticket:</strong> #{$ticket['ticket_number']}</p>
                        <p><strong>Asunto:</strong> {$ticket['subject']}</p>
                        <p><strong>Categoría:</strong> {$ticket['category_name']}</p>
                        <p><strong>Prioridad:</strong> " . ucfirst($ticket['priority']) . "</p>
                        <p><strong>Estado:</strong> " . ucfirst($ticket['status']) . "</p>
                    </div>
                    
                    <p><strong>Descripción:</strong></p>
                    <p>" . nl2br(htmlspecialchars($ticket['description'])) . "</p>
                    
                    <center>
                        <a href='$ticketUrl' class='button'>Ver Ticket</a>
                    </center>
                    
                    <p>Recibirás notificaciones sobre cualquier actualización en tu ticket.</p>
                </div>
                <div class='footer'>
                    <p>Este es un mensaje automático, por favor no respondas a este email.</p>
                    <p>© " . date('Y') . " Sistema de Gestión de Tickets</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
    
    /**
     * Template para email de actualización de ticket
     */
    private function getTicketUpdateEmailTemplate($ticket, $updateMessage) {
        $ticketUrl = SITE_URL . "/ticket-detail.php?id=" . $ticket['id'];
        
        return "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='UTF-8'>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; text-align: center; }
                .content { background: #f8f9fa; padding: 20px; }
                .update-box { background: white; padding: 15px; margin: 15px 0; border-left: 4px solid #28a745; }
                .button { display: inline-block; padding: 12px 24px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin: 15px 0; }
                .footer { text-align: center; padding: 20px; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔔 Actualización de Ticket</h1>
                </div>
                <div class='content'>
                    <p>Hola <strong>{$ticket['client_name']}</strong>,</p>
                    <p>Tu ticket <strong>#{$ticket['ticket_number']}</strong> ha sido actualizado.</p>
                    
                    <div class='update-box'>
                        <p><strong>Actualización:</strong></p>
                        <p>" . nl2br(htmlspecialchars($updateMessage)) . "</p>
                    </div>
                    
                    <p><strong>Estado actual:</strong> " . ucfirst($ticket['status']) . "</p>
                    
                    <center>
                        <a href='$ticketUrl' class='button'>Ver Ticket Completo</a>
                    </center>
                </div>
                <div class='footer'>
                    <p>Este es un mensaje automático, por favor no respondas a este email.</p>
                    <p>© " . date('Y') . " Sistema de Gestión de Tickets</p>
                </div>
            </div>
        </body>
        </html>
        ";
    }
}

// Made with Bob
