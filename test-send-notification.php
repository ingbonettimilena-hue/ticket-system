<?php
/**
 * Script de Prueba de Envío de Notificación
 * Prueba enviar una notificación real para un ticket
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/TicketNotifier.php';
require_once __DIR__ . '/classes/Ticket.php';

echo "<h1>📧 Prueba de Envío de Notificación</h1>";
echo "<pre>";

// Obtener el último ticket
$db = Database::getInstance()->getConnection();
$stmt = $db->query("SELECT * FROM tickets ORDER BY id DESC LIMIT 1");
$ticket = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ticket) {
    echo "❌ No hay tickets en el sistema\n";
    exit;
}

echo "=== INFORMACIÓN DEL TICKET ===\n";
echo "ID: {$ticket['id']}\n";
echo "Número: {$ticket['ticket_number']}\n";
echo "Cliente: {$ticket['client_name']}\n";
echo "Email: {$ticket['client_email']}\n";
echo "Estado: {$ticket['status']}\n\n";

if (empty($ticket['client_email'])) {
    echo "❌ ERROR: El ticket no tiene email de cliente\n";
    echo "No se puede enviar notificación sin email de destino\n";
    exit;
}

// Crear un comentario de prueba
echo "=== CREANDO COMENTARIO DE PRUEBA ===\n";
$ticketObj = new Ticket();
$commentId = $ticketObj->addComment(
    $ticket['id'],
    1, // Usuario ID (ajustar según tu sistema)
    "Este es un comentario de prueba para verificar las notificaciones por email.",
    0, // No es interno
    0, // No es desde email
    null,
    null
);

if (!$commentId) {
    echo "❌ Error al crear comentario de prueba\n";
    exit;
}

echo "✅ Comentario creado con ID: $commentId\n\n";

// Intentar enviar notificación
echo "=== ENVIANDO NOTIFICACIÓN ===\n";
try {
    $notifier = new TicketNotifier();
    echo "✅ TicketNotifier instanciado\n";
    
    echo "Llamando a notifyNewComment({$ticket['id']}, $commentId)...\n\n";
    
    $result = $notifier->notifyNewComment($ticket['id'], $commentId);
    
    echo "=== RESULTADO ===\n";
    echo "Success: " . ($result['success'] ? 'SÍ' : 'NO') . "\n";
    echo "Message: " . $result['message'] . "\n";
    
    if (isset($result['error'])) {
        echo "Error: " . $result['error'] . "\n";
    }
    
    if (isset($result['debug'])) {
        echo "\nDebug Info:\n";
        print_r($result['debug']);
    }
    
    if ($result['success']) {
        echo "\n✅ ¡NOTIFICACIÓN ENVIADA EXITOSAMENTE!\n";
        echo "El cliente debería recibir un email en: {$ticket['client_email']}\n";
    } else {
        echo "\n❌ LA NOTIFICACIÓN NO SE ENVIÓ\n";
        echo "Revisar el mensaje de error arriba\n";
    }
    
} catch (Exception $e) {
    echo "❌ EXCEPCIÓN CAPTURADA:\n";
    echo "Mensaje: " . $e->getMessage() . "\n";
    echo "Archivo: " . $e->getFile() . "\n";
    echo "Línea: " . $e->getLine() . "\n";
    echo "\nStack Trace:\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n=== VERIFICAR LOGS ===\n";
echo "1. Revisar logs de PHP para errores\n";
echo "2. Verificar tabla email_notifications_log\n";
echo "3. Revisar configuración SMTP en settings.html\n";

echo "</pre>";
echo "<p><a href='test-notification-system.php'>Ver Diagnóstico Completo</a></p>";
echo "<p><a href='ticket-detail.php?id={$ticket['id']}'>Ver Ticket</a></p>";
?>

// Made with Bob
