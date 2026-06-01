<?php
/**
 * Script de prueba para depurar APIs
 */

session_start();

// Simular usuario autenticado
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['username'] = 'admin';
$_SESSION['full_name'] = 'Administrador';

echo "<h1>Test de APIs</h1>";
echo "<hr>";

// Test 1: System Settings
echo "<h2>1. Test System Settings API</h2>";
$settings = [
    [
        'key' => 'system_name',
        'value' => 'Mi Sistema de Tickets',
        'type' => 'string',
        'category' => 'general'
    ]
];

$ch = curl_init('http://localhost/ticket-system/api/system-settings.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['settings' => $settings]));
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>Response:</strong></p>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";
echo "<hr>";

// Test 2: User Profile Update
echo "<h2>2. Test User Profile Update API</h2>";
$userData = [
    'id' => 1,
    'full_name' => 'Administrador Actualizado',
    'email' => 'admin@example.com'
];

$ch = curl_init('http://localhost/ticket-system/api/users.php');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($userData));
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>Response:</strong></p>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";
echo "<hr>";

// Test 3: Get System Settings
echo "<h2>3. Test Get System Settings</h2>";
$ch = curl_init('http://localhost/ticket-system/api/system-settings.php?category=general');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "<p><strong>HTTP Code:</strong> $httpCode</p>";
echo "<p><strong>Response:</strong></p>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

echo "<hr>";
echo "<p><strong>Session Data:</strong></p>";
echo "<pre>" . print_r($_SESSION, true) . "</pre>";

// Made with Bob
