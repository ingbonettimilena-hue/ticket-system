<?php
/**
 * Auto Email Checker - Sistema de verificación automática de emails
 * Este script se ejecuta en segundo plano y verifica emails según el intervalo configurado
 */

header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Evitar timeout
set_time_limit(60); // Máximo 60 segundos
ignore_user_abort(true);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/SystemSettings.php';
require_once __DIR__ . '/classes/EmailAccount.php';
require_once __DIR__ . '/classes/IMAPReader.php';

// Función para enviar respuesta JSON y terminar
function sendJsonResponse($data) {
    echo json_encode($data);
    exit;
}

try {
    // Verificar extensión IMAP primero
    if (!extension_loaded('imap')) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Extensión php-imap no instalada',
            'error_type' => 'missing_extension',
            'help' => 'Instale php-imap siguiendo las instrucciones en INSTALAR-PHP-IMAP.md',
            'interval' => 300
        ]);
    }
    
    // Intentar conectar a la base de datos
    try {
        $db = Database::getInstance()->getConnection();
    } catch (Exception $e) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Error de conexión a la base de datos',
            'error_type' => 'database_connection',
            'error_detail' => $e->getMessage(),
            'interval' => 300
        ]);
    }
    
    $settings = new SystemSettings();
    $emailAccount = new EmailAccount();
    $imapReader = new IMAPReader();
    
    // Obtener intervalo de verificación (por defecto 300 segundos = 5 minutos)
    $interval = 300;
    try {
        $intervalSetting = $settings->get('email_check_interval');
        if ($intervalSetting && isset($intervalSetting['value'])) {
            $interval = (int)$intervalSetting['value'];
        }
    } catch (Exception $e) {
        // Usar valor por defecto si hay error
    }
    
    // Verificar si hay cuentas activas
    $accounts = $emailAccount->getAll(true);
    
    if (empty($accounts)) {
        echo json_encode([
            'success' => false,
            'message' => 'No hay cuentas de email activas',
            'interval' => $interval,
            'accounts' => 0
        ]);
        exit;
    }
    
    // Verificar extensión IMAP
    if (!extension_loaded('imap')) {
        echo json_encode([
            'success' => false,
            'message' => 'Extensión php-imap no instalada',
            'interval' => $interval,
            'accounts' => count($accounts)
        ]);
        exit;
    }
    
    // Procesar todas las cuentas con manejo de errores mejorado
    try {
        $results = $imapReader->processAllAccounts();
    } catch (Exception $e) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Error al procesar cuentas de email',
            'error_type' => 'processing_error',
            'error_detail' => $e->getMessage(),
            'interval' => $interval,
            'accounts' => count($accounts)
        ]);
    }
    
    $totalProcessed = 0;
    $totalErrors = 0;
    $accountResults = [];
    $hasConnectionErrors = false;
    
    foreach ($results as $result) {
        $processed = $result['result']['emails_processed'] ?? 0;
        $totalProcessed += $processed;
        
        if (!$result['result']['success']) {
            $totalErrors++;
            // Detectar errores de conexión
            $message = $result['result']['message'] ?? '';
            if (stripos($message, 'conexión') !== false ||
                stripos($message, 'connection') !== false ||
                stripos($message, 'timeout') !== false) {
                $hasConnectionErrors = true;
            }
        }
        
        $accountResults[] = [
            'account' => $result['account_name'],
            'success' => $result['result']['success'],
            'processed' => $processed,
            'message' => $result['result']['message']
        ];
    }
    
    // Preparar respuesta con información detallada
    $response = [
        'success' => true,
        'message' => "Verificación completada",
        'interval' => $interval,
        'accounts' => count($accounts),
        'emails_processed' => $totalProcessed,
        'errors' => $totalErrors,
        'results' => $accountResults,
        'timestamp' => date('Y-m-d H:i:s')
    ];
    
    // Agregar advertencias si hay errores de conexión
    if ($hasConnectionErrors) {
        $response['warning'] = 'Algunos emails no pudieron verificarse por problemas de conexión';
        $response['error_type'] = 'connection_error';
    }
    
    echo json_encode($response);
    
} catch (PDOException $e) {
    // Error de base de datos
    sendJsonResponse([
        'success' => false,
        'message' => 'Error de base de datos',
        'error_type' => 'database_error',
        'error_detail' => $e->getMessage(),
        'interval' => 300,
        'help' => 'Verifique la conexión a la base de datos en config/database.php'
    ]);
} catch (Exception $e) {
    // Error general
    sendJsonResponse([
        'success' => false,
        'message' => 'Error inesperado: ' . $e->getMessage(),
        'error_type' => 'general_error',
        'error_detail' => $e->getMessage(),
        'interval' => 300,
        'help' => 'Revise los logs del servidor para más detalles'
    ]);
}
?>

// Made with Bob
