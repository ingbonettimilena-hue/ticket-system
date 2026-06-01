<?php
/**
 * Worker para verificar emails periódicamente
 * Este script debe ejecutarse mediante cron o como proceso en segundo plano
 * 
 * Ejemplo de configuración cron (cada 5 minutos):
 * */5 * * * * /usr/bin/php /path/to/ticket-system/workers/email_checker.php >> /path/to/logs/email_checker.log 2>&1
 */

// Evitar ejecución desde navegador
if (php_sapi_name() !== 'cli') {
    die('Este script solo puede ejecutarse desde línea de comandos');
}

// Configurar zona horaria
date_default_timezone_set('America/Buenos_Aires');

// Incluir archivos necesarios
require_once __DIR__ . '/../config/settings.php';
require_once __DIR__ . '/../classes/Database.php';
require_once __DIR__ . '/../classes/IMAPReader.php';

// Configurar logging
$logFile = __DIR__ . '/../logs/email_checker.log';
$logDir = dirname($logFile);

if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}

function logMessage($message, $level = 'INFO') {
    global $logFile;
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] [$level] $message" . PHP_EOL;
    file_put_contents($logFile, $logEntry, FILE_APPEND);
    echo $logEntry; // También mostrar en consola
}

try {
    logMessage("=== Iniciando verificación de emails ===");
    
    // Crear instancia del lector IMAP
    $imapReader = new IMAPReader();
    
    // Procesar todas las cuentas activas
    $results = $imapReader->processAllAccounts();
    
    // Registrar resultados
    foreach ($results as $result) {
        $accountName = $result['account_name'];
        $accountId = $result['account_id'];
        
        if ($result['result']['success']) {
            $processed = $result['result']['emails_processed'];
            logMessage("Cuenta '$accountName' (ID: $accountId): {$result['result']['message']} - $processed emails procesados");
            
            // Registrar errores si los hay
            if (!empty($result['result']['errors'])) {
                foreach ($result['result']['errors'] as $error) {
                    logMessage("  Error: $error", 'WARNING');
                }
            }
        } else {
            logMessage("Cuenta '$accountName' (ID: $accountId): ERROR - {$result['result']['message']}", 'ERROR');
        }
    }
    
    $totalAccounts = count($results);
    $totalProcessed = array_sum(array_column(array_column($results, 'result'), 'emails_processed'));
    
    logMessage("=== Verificación completada: $totalAccounts cuentas verificadas, $totalProcessed emails procesados ===");
    
    exit(0);
    
} catch (Exception $e) {
    logMessage("ERROR CRÍTICO: " . $e->getMessage(), 'CRITICAL');
    logMessage("Stack trace: " . $e->getTraceAsString(), 'CRITICAL');
    exit(1);
}

// Made with Bob
