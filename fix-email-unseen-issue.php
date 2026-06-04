<?php
/**
 * Fix Email UNSEEN Issue
 * 
 * PROBLEMA IDENTIFICADO:
 * El sistema solo procesa emails con flag UNSEEN (no leídos).
 * Si un correo es abierto en la casilla antes de que el sistema lo procese,
 * nunca será detectado y no se creará el ticket.
 * 
 * SOLUCIÓN:
 * Cambiar la búsqueda de emails para procesar TODOS los emails recientes
 * (últimos 30 días) y usar la tabla processed_emails para evitar duplicados.
 * 
 * Este script actualiza la clase IMAPReader.php con la nueva lógica.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Database.php';

echo "=== Fix Email UNSEEN Issue ===\n\n";

// Verificar que el archivo existe
$imapReaderFile = __DIR__ . '/classes/IMAPReader.php';
if (!file_exists($imapReaderFile)) {
    die("ERROR: No se encuentra el archivo IMAPReader.php\n");
}

// Leer el contenido actual
$content = file_get_contents($imapReaderFile);

// Verificar si ya fue aplicado el fix
if (strpos($content, 'SINCE') !== false) {
    echo "✓ El fix ya fue aplicado anteriormente.\n";
    echo "  La búsqueda ya usa criterio SINCE en lugar de UNSEEN.\n\n";
    exit(0);
}

// Buscar la línea problemática
$oldLine = "            \$emails = imap_search(\$connection, 'UNSEEN');";

if (strpos($content, $oldLine) === false) {
    echo "ERROR: No se encontró la línea a reemplazar.\n";
    echo "El archivo puede haber sido modificado manualmente.\n\n";
    exit(1);
}

// Crear backup
$backupFile = $imapReaderFile . '.backup.' . date('YmdHis');
if (!copy($imapReaderFile, $backupFile)) {
    die("ERROR: No se pudo crear el backup del archivo.\n");
}
echo "✓ Backup creado: " . basename($backupFile) . "\n";

// Nueva lógica: buscar emails de los últimos 30 días
$newCode = <<<'PHP'
            // Buscar emails de los últimos 30 días (en lugar de solo UNSEEN)
            // Esto permite procesar emails que fueron abiertos en la casilla
            // La tabla processed_emails evitará duplicados
            $date = date('d-M-Y', strtotime('-30 days'));
            $emails = imap_search($connection, "SINCE \"$date\"");
PHP;

// Reemplazar
$content = str_replace($oldLine, $newCode, $content);

// Guardar el archivo modificado
if (file_put_contents($imapReaderFile, $content) === false) {
    die("ERROR: No se pudo guardar el archivo modificado.\n");
}

echo "✓ Archivo IMAPReader.php actualizado exitosamente.\n\n";

echo "CAMBIOS REALIZADOS:\n";
echo "-------------------\n";
echo "ANTES:\n";
echo "  - Solo buscaba emails con flag UNSEEN (no leídos)\n";
echo "  - Si un email era abierto en la casilla, nunca se procesaba\n\n";
echo "DESPUÉS:\n";
echo "  - Busca TODOS los emails de los últimos 30 días\n";
echo "  - La tabla processed_emails evita duplicados\n";
echo "  - Los emails abiertos en la casilla SÍ se procesarán\n\n";

echo "IMPORTANTE:\n";
echo "-----------\n";
echo "1. Los emails ya procesados NO se duplicarán (tabla processed_emails)\n";
echo "2. Ahora se procesarán emails que fueron abiertos en la casilla\n";
echo "3. El sistema seguirá marcando emails como leídos después de procesarlos\n";
echo "4. Si necesita revertir, use el backup: " . basename($backupFile) . "\n\n";

// Verificar la tabla processed_emails
echo "Verificando tabla processed_emails...\n";
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->query("SELECT COUNT(*) as total FROM processed_emails");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✓ Tabla processed_emails existe con {$result['total']} registros\n";
} catch (Exception $e) {
    echo "⚠ ADVERTENCIA: Error al verificar tabla processed_emails\n";
    echo "  " . $e->getMessage() . "\n";
    echo "  Asegúrese de que la tabla existe antes de procesar emails.\n";
}

echo "\n=== Fix completado exitosamente ===\n";
echo "\nPróximos pasos:\n";
echo "1. Pruebe el sistema enviando un email a contacto@vibolabdev.com\n";
echo "2. Abra el email en la casilla de correo\n";
echo "3. Ejecute el verificador de emails (auto-email-checker.php)\n";
echo "4. Verifique que se crea el ticket correctamente\n";

?>

// Made with Bob
