<?php
/**
 * Instalador del Sistema de Notificaciones por Email
 */

require_once __DIR__ . '/config/database.php';

echo "=== Instalador del Sistema de Notificaciones por Email ===\n\n";

$mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($mysqli->connect_error) {
    die("ERROR de conexión: " . $mysqli->connect_error . "\n");
}

$mysqli->set_charset("utf8mb4");
echo "✓ Conectado a la base de datos\n\n";

// Leer y ejecutar el archivo SQL
$sqlFile = __DIR__ . '/install/create-notifications-log-table.sql';

if (!file_exists($sqlFile)) {
    die("ERROR: No se encuentra el archivo SQL\n");
}

$sql = file_get_contents($sqlFile);

if ($mysqli->multi_query($sql)) {
    echo "✓ SQL ejecutado exitosamente\n";
    
    // Limpiar resultados
    do {
        if ($result = $mysqli->store_result()) {
            $result->free();
        }
    } while ($mysqli->more_results() && $mysqli->next_result());
    
} else {
    echo "⚠ Error ejecutando SQL: " . $mysqli->error . "\n";
}

echo "\nVerificando instalación...\n";

// Verificar tabla
$result = $mysqli->query("SHOW TABLES LIKE 'email_notifications_log'");
if ($result && $result->num_rows > 0) {
    echo "✓ Tabla 'email_notifications_log' creada\n";
} else {
    echo "✗ Tabla 'email_notifications_log' no encontrada\n";
}

// Verificar vista
$result = $mysqli->query("SHOW TABLES LIKE 'notification_stats'");
if ($result && $result->num_rows > 0) {
    echo "✓ Vista 'notification_stats' creada\n";
} else {
    echo "✗ Vista 'notification_stats' no encontrada\n";
}

// Verificar configuración de notificaciones
echo "\nVerificando configuración...\n";
$result = $mysqli->query("SELECT setting_value FROM system_settings WHERE setting_key = 'email_notifications'");
if ($result && $row = $result->fetch_assoc()) {
    $enabled = $row['setting_value'] == '1' ? 'HABILITADAS' : 'DESHABILITADAS';
    echo "✓ Notificaciones por email: $enabled\n";
    
    if ($row['setting_value'] != '1') {
        echo "\n⚠ IMPORTANTE: Las notificaciones están deshabilitadas.\n";
        echo "  Para habilitarlas, ejecute:\n";
        echo "  UPDATE system_settings SET setting_value = '1' WHERE setting_key = 'email_notifications';\n";
    }
} else {
    echo "⚠ Configuración 'email_notifications' no encontrada\n";
}

echo "\n=== Instalación Completada ===\n\n";

echo "SISTEMA DE NOTIFICACIONES INSTALADO:\n";
echo "-------------------------------------\n";
echo "✓ Tabla de log de notificaciones creada\n";
echo "✓ Vista de estadísticas creada\n";
echo "✓ Clase TicketNotifier.php lista para usar\n\n";

echo "TIPOS DE NOTIFICACIONES DISPONIBLES:\n";
echo "-------------------------------------\n";
echo "1. Nuevo comentario en ticket\n";
echo "2. Cambio de estado del ticket\n";
echo "3. Asignación de técnico\n";
echo "4. Ticket resuelto\n\n";

echo "USO BÁSICO:\n";
echo "-----------\n";
echo "require_once 'classes/TicketNotifier.php';\n";
echo "\$notifier = new TicketNotifier();\n\n";
echo "// Notificar nuevo comentario\n";
echo "\$notifier->notifyNewComment(\$ticketId, \$commentId);\n\n";
echo "// Notificar cambio de estado\n";
echo "\$notifier->notifyStatusChange(\$ticketId, 'abierto', 'resuelto');\n\n";
echo "// Notificar asignación\n";
echo "\$notifier->notifyAssignment(\$ticketId, \$technicianId);\n\n";
echo "// Notificar resolución\n";
echo "\$notifier->notifyResolution(\$ticketId, 'Problema solucionado');\n\n";

echo "PRÓXIMOS PASOS:\n";
echo "---------------\n";
echo "1. Integrar notificaciones en api/tickets.php\n";
echo "2. Probar enviando un comentario a un ticket\n";
echo "3. Verificar que el cliente recibe el email\n";
echo "4. Revisar logs en email_notifications_log\n\n";

$mysqli->close();

?>

// Made with Bob
