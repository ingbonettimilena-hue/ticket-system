<?php
/**
 * Script de Diagnóstico del Sistema de Notificaciones
 * Verifica todos los componentes necesarios para enviar notificaciones
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/TicketNotifier.php';
require_once __DIR__ . '/classes/SystemSettings.php';
require_once __DIR__ . '/classes/SMTPSender.php';

echo "<h1>🔍 Diagnóstico del Sistema de Notificaciones</h1>";
echo "<pre>";

// 1. Verificar conexión a base de datos
echo "\n=== 1. CONEXIÓN A BASE DE DATOS ===\n";
try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión exitosa\n";
} catch (Exception $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "\n";
    exit;
}

// 2. Verificar configuración de notificaciones
echo "\n=== 2. CONFIGURACIÓN DE NOTIFICACIONES ===\n";
try {
    $settings = new SystemSettings();
    $emailNotifications = $settings->get('email_notifications');
    
    if ($emailNotifications && $emailNotifications['value'] == '1') {
        echo "✅ Notificaciones habilitadas\n";
    } else {
        echo "⚠️ Notificaciones DESHABILITADAS en configuración\n";
        echo "   Valor actual: " . ($emailNotifications['value'] ?? 'no configurado') . "\n";
    }
} catch (Exception $e) {
    echo "⚠️ Error al verificar configuración: " . $e->getMessage() . "\n";
}

// 3. Verificar cuentas de email activas
echo "\n=== 3. CUENTAS DE EMAIL ===\n";
try {
    $stmt = $db->query("SELECT id, email, smtp_host, smtp_port, active FROM email_accounts WHERE active = 1");
    $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($accounts)) {
        echo "❌ NO hay cuentas de email activas\n";
        echo "   Debe configurar al menos una cuenta SMTP activa\n";
    } else {
        echo "✅ Cuentas activas encontradas: " . count($accounts) . "\n";
        foreach ($accounts as $account) {
            echo "   - ID: {$account['id']}, Email: {$account['email']}\n";
            echo "     SMTP: {$account['smtp_host']}:{$account['smtp_port']}\n";
        }
    }
} catch (Exception $e) {
    echo "❌ Error al verificar cuentas: " . $e->getMessage() . "\n";
}

// 4. Verificar tabla de log de notificaciones
echo "\n=== 4. TABLA DE LOG ===\n";
try {
    $stmt = $db->query("SHOW TABLES LIKE 'email_notifications_log'");
    if ($stmt->rowCount() > 0) {
        echo "✅ Tabla email_notifications_log existe\n";
        
        // Verificar últimas notificaciones
        $stmt = $db->query("SELECT COUNT(*) as total FROM email_notifications_log");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "   Total de notificaciones registradas: " . $result['total'] . "\n";
        
        // Últimas 5 notificaciones
        $stmt = $db->query("SELECT * FROM email_notifications_log ORDER BY sent_at DESC LIMIT 5");
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($logs)) {
            echo "\n   Últimas notificaciones:\n";
            foreach ($logs as $log) {
                echo "   - {$log['notification_type']} a {$log['recipient']} ({$log['sent_at']})\n";
            }
        }
    } else {
        echo "⚠️ Tabla email_notifications_log NO existe\n";
        echo "   Ejecutar: install/create-notifications-log-table.sql\n";
    }
} catch (Exception $e) {
    echo "⚠️ Error al verificar tabla: " . $e->getMessage() . "\n";
}

// 5. Verificar ticket de prueba
echo "\n=== 5. TICKET DE PRUEBA ===\n";
try {
    $stmt = $db->query("SELECT id, ticket_number, client_email, client_name FROM tickets ORDER BY id DESC LIMIT 1");
    $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($ticket) {
        echo "✅ Ticket encontrado para prueba:\n";
        echo "   ID: {$ticket['id']}\n";
        echo "   Número: {$ticket['ticket_number']}\n";
        echo "   Cliente: {$ticket['client_name']} ({$ticket['client_email']})\n";
        
        if (empty($ticket['client_email'])) {
            echo "   ⚠️ ADVERTENCIA: El ticket no tiene email de cliente\n";
        }
    } else {
        echo "⚠️ No hay tickets en el sistema\n";
    }
} catch (Exception $e) {
    echo "❌ Error al verificar tickets: " . $e->getMessage() . "\n";
}

// 6. Probar instanciación de TicketNotifier
echo "\n=== 6. INSTANCIACIÓN DE TICKETNOTIFIER ===\n";
try {
    $notifier = new TicketNotifier();
    echo "✅ TicketNotifier instanciado correctamente\n";
} catch (Exception $e) {
    echo "❌ Error al instanciar TicketNotifier: " . $e->getMessage() . "\n";
}

// 7. Verificar logs de PHP
echo "\n=== 7. LOGS DE ERROR PHP ===\n";
$logFile = ini_get('error_log');
if ($logFile && file_exists($logFile)) {
    echo "📄 Archivo de log: $logFile\n";
    echo "   Últimas líneas:\n";
    $lines = file($logFile);
    $lastLines = array_slice($lines, -10);
    foreach ($lastLines as $line) {
        if (stripos($line, 'notification') !== false || stripos($line, 'email') !== false) {
            echo "   " . trim($line) . "\n";
        }
    }
} else {
    echo "⚠️ No se encontró archivo de log de PHP\n";
}

// 8. Resumen y recomendaciones
echo "\n=== 8. RESUMEN Y RECOMENDACIONES ===\n";
$issues = [];

if (!isset($emailNotifications) || $emailNotifications['value'] != '1') {
    $issues[] = "Habilitar notificaciones en Configuración del Sistema";
}

if (empty($accounts)) {
    $issues[] = "Configurar al menos una cuenta SMTP activa en settings.html";
}

if (empty($issues)) {
    echo "✅ Sistema configurado correctamente\n";
    echo "\n💡 Si aún no funcionan las notificaciones:\n";
    echo "   1. Verificar que el ticket tenga un email de cliente válido\n";
    echo "   2. Revisar que el comentario NO sea marcado como interno\n";
    echo "   3. Verificar credenciales SMTP de la cuenta de email\n";
    echo "   4. Revisar logs de error de PHP para más detalles\n";
} else {
    echo "⚠️ Problemas encontrados:\n";
    foreach ($issues as $i => $issue) {
        echo "   " . ($i + 1) . ". $issue\n";
    }
}

echo "\n</pre>";
echo "<p><a href='ticket-detail.php?id=1'>← Volver a Tickets</a></p>";
?>

// Made with Bob
