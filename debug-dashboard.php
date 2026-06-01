<?php
/**
 * Script de diagnóstico para el dashboard
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 Diagnóstico del Dashboard</h2>";

// 1. Verificar sesión
session_start();
echo "<h3>1. Verificación de Sesión</h3>";
if (isset($_SESSION['user_id'])) {
    echo "✅ Usuario autenticado: ID " . $_SESSION['user_id'] . "<br>";
    echo "✅ Rol: " . ($_SESSION['role'] ?? 'No definido') . "<br>";
    echo "✅ Nombre: " . ($_SESSION['full_name'] ?? 'No definido') . "<br>";
} else {
    echo "❌ No hay sesión activa<br>";
    echo "<p><a href='auth/login.php'>Ir al login</a></p>";
    die();
}

// 2. Cargar dependencias
echo "<h3>2. Cargando Dependencias</h3>";
try {
    require_once __DIR__ . '/config/settings.php';
    echo "✅ settings.php cargado<br>";
    
    require_once __DIR__ . '/classes/Database.php';
    echo "✅ Database.php cargado<br>";
    
    require_once __DIR__ . '/classes/User.php';
    echo "✅ User.php cargado<br>";
    
    require_once __DIR__ . '/classes/Ticket.php';
    echo "✅ Ticket.php cargado<br>";
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    die();
}

// 3. Verificar conexión a BD
echo "<h3>3. Conexión a Base de Datos</h3>";
try {
    $db = Database::getInstance()->getConnection();
    echo "✅ Conexión exitosa<br>";
} catch (Exception $e) {
    echo "❌ Error de conexión: " . $e->getMessage() . "<br>";
    die();
}

// 4. Verificar tablas
echo "<h3>4. Verificando Tablas</h3>";
$tables = ['tickets', 'users', 'categories'];
foreach ($tables as $table) {
    try {
        $stmt = $db->query("SELECT COUNT(*) as count FROM $table");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        echo "✅ Tabla '$table': {$result['count']} registros<br>";
    } catch (Exception $e) {
        echo "❌ Error en tabla '$table': " . $e->getMessage() . "<br>";
    }
}

// 5. Probar clase Ticket
echo "<h3>5. Probando Clase Ticket</h3>";
try {
    $ticket = new Ticket();
    echo "✅ Instancia de Ticket creada<br>";
    
    // Probar countTickets
    $role = $_SESSION['role'];
    $userId = $_SESSION['user_id'];
    
    echo "<h4>Contadores según rol ($role):</h4>";
    
    $filters = [];
    if ($role === 'cliente') {
        $filters['client_id'] = $userId;
        echo "Filtro aplicado: client_id = $userId<br>";
    } elseif ($role === 'tecnico') {
        $filters['assigned_to'] = $userId;
        echo "Filtro aplicado: assigned_to = $userId<br>";
    } else {
        echo "Sin filtros (admin/supervisor)<br>";
    }
    
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Métrica</th><th>Valor</th><th>Tiempo (ms)</th></tr>";
    
    $metrics = [
        'Total' => [],
        'Abiertos' => ['status' => 'abierto'],
        'En Proceso' => ['status' => 'en_proceso'],
        'Resueltos' => ['status' => 'resuelto'],
        'Urgentes' => ['priority' => 'urgente']
    ];
    
    foreach ($metrics as $label => $extraFilters) {
        $start = microtime(true);
        $count = $ticket->countTickets(array_merge($filters, $extraFilters));
        $time = round((microtime(true) - $start) * 1000, 2);
        
        echo "<tr>";
        echo "<td>$label</td>";
        echo "<td><strong>$count</strong></td>";
        echo "<td>{$time}ms</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
    echo "<pre>" . $e->getTraceAsString() . "</pre>";
}

// 6. Probar getAllTickets
echo "<h3>6. Probando getAllTickets</h3>";
try {
    $start = microtime(true);
    $recentTickets = $ticket->getAllTickets($filters, 1, 5);
    $time = round((microtime(true) - $start) * 1000, 2);
    
    echo "✅ Tickets recientes obtenidos: " . count($recentTickets) . " tickets<br>";
    echo "⏱️ Tiempo: {$time}ms<br>";
    
    if (!empty($recentTickets)) {
        echo "<h4>Primeros 3 tickets:</h4>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Número</th><th>Asunto</th><th>Estado</th><th>Prioridad</th></tr>";
        foreach (array_slice($recentTickets, 0, 3) as $t) {
            echo "<tr>";
            echo "<td>{$t['id']}</td>";
            echo "<td>{$t['ticket_number']}</td>";
            echo "<td>" . htmlspecialchars($t['subject']) . "</td>";
            echo "<td>{$t['status']}</td>";
            echo "<td>{$t['priority']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// 7. Verificar método countTickets
echo "<h3>7. Verificando Método countTickets()</h3>";
try {
    $reflection = new ReflectionClass('Ticket');
    if ($reflection->hasMethod('countTickets')) {
        echo "✅ Método countTickets() existe<br>";
        $method = $reflection->getMethod('countTickets');
        echo "Parámetros: " . $method->getNumberOfParameters() . "<br>";
    } else {
        echo "❌ Método countTickets() NO existe<br>";
    }
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

echo "<hr>";
echo "<p><a href='dashboard.php'>← Volver al Dashboard</a></p>";

// Made with Bob
