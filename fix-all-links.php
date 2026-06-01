<?php
/**
 * Script para corregir todos los enlaces .html a .php en archivos HTML
 */

$directory = __DIR__;
$htmlFiles = glob($directory . '/*.html');
$phpFiles = glob($directory . '/*.php');
$files = array_merge($htmlFiles, $phpFiles);

$replacements = [
    'href="dashboard.php"' => 'href="dashboard.php"',
    'href="tickets.php"' => 'href="tickets.php"',
    'href="new-ticket.php"' => 'href="new-ticket.php"',
    'href="ticket-detail.php"' => 'href="ticket-detail.php"',
    'href="users.php"' => 'href="users.php"',
    'href="reports.php"' => 'href="reports.php"',
    'href="profile.php"' => 'href="profile.php"',
];

echo "<h2>🔧 Corrigiendo enlaces en archivos HTML</h2>";
echo "<table border='1' cellpadding='5'>";
echo "<tr><th>Archivo</th><th>Cambios</th><th>Estado</th></tr>";

$totalChanges = 0;

foreach ($files as $file) {
    $filename = basename($file);
    $content = file_get_contents($file);
    $originalContent = $content;
    $fileChanges = 0;
    
    foreach ($replacements as $search => $replace) {
        $count = 0;
        $content = str_replace($search, $replace, $content, $count);
        $fileChanges += $count;
    }
    
    if ($fileChanges > 0) {
        file_put_contents($file, $content);
        echo "<tr>";
        echo "<td><strong>$filename</strong></td>";
        echo "<td>$fileChanges enlaces corregidos</td>";
        echo "<td style='color: green;'>✅ Actualizado</td>";
        echo "</tr>";
        $totalChanges += $fileChanges;
    } else {
        echo "<tr>";
        echo "<td>$filename</td>";
        echo "<td>0 cambios</td>";
        echo "<td style='color: gray;'>⚪ Sin cambios</td>";
        echo "</tr>";
    }
}

echo "</table>";
echo "<hr>";
echo "<h3>📊 Resumen:</h3>";
echo "<p><strong>Total de enlaces corregidos: $totalChanges</strong></p>";
echo "<p>✅ Todos los archivos HTML ahora apuntan a archivos .php</p>";
echo "<hr>";
echo "<p><a href='dashboard.php'>← Ir al Dashboard</a></p>";

// Made with Bob
