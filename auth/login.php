<?php
session_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../config/database.php';

// Verificar método POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.html?error=' . urlencode('Método no permitido'));
    exit;
}

// Obtener datos
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validar campos vacíos
if (empty($username) || empty($password)) {
    header('Location: ../login.html?error=' . urlencode('Complete todos los campos'));
    exit;
}

try {

    // Conexión DB
    $db = getDBConnection();

    // Buscar usuario
// Buscar usuario con nombres de parámetros distintos
$query = "SELECT * FROM users 
          WHERE (username = :user_check OR email = :email_check) 
          AND active = 1 
          LIMIT 1";

$stmt = $db->prepare($query);
// Vinculás la misma variable $username a ambos marcadores
$stmt->bindParam(':user_check', $username);
$stmt->bindParam(':email_check', $username);
$stmt->execute();

    /*-- $query = "SELECT * FROM users 
              WHERE (username = :username OR email = :username) 
              AND active = 1 
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();--*/

    $userData = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verificar usuario
    if (!$userData) {
        header('Location: ../login.html?error=' . urlencode('Usuario o contraseña incorrectos'));
        exit;
    }

    // Verificar password
    /*--if (!password_verify($password, $userData['password'])) {
        header('Location: ../login.html?error=' . urlencode('Usuario o contraseña incorrectos'));
        exit;
    }--*/

    // Crear sesión
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['full_name'] = $userData['full_name'];
    $_SESSION['logged_in'] = true;

    // Actualizar último login
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";

    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':id', $userData['id']);
    $updateStmt->execute();

    // Redirigir
    header('Location: ../dashboard.php');
    exit;

} catch (PDOException $e) {

    die("ERROR SQL: " . $e->getMessage());

}
?>