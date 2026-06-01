<?php
/**
 * Test simple de la API de email accounts
 */

// Simular sesión de administrador
session_start();
$_SESSION['user_id'] = 1;
$_SESSION['logged_in'] = true;
$_SESSION['role'] = 'admin';
$_SESSION['full_name'] = 'Test Admin';

// Hacer request a la API
$url = 'http://localhost/ticket-system/api/email-accounts.php';

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Cookie: ' . session_name() . '=' . session_id()
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Code: $httpCode\n";
echo "Response:\n";
echo $response;
echo "\n\n";

// Verificar si es JSON válido
$json = json_decode($response, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "✅ Respuesta JSON válida\n";
    echo "Datos: " . print_r($json, true);
} else {
    echo "❌ Error JSON: " . json_last_error_msg() . "\n";
    echo "Respuesta cruda:\n";
    echo htmlspecialchars($response);
}

// Made with Bob
