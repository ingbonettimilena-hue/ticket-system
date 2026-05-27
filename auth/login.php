<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../login.html?error=' . urlencode('Método no permitido'));
    exit;
}

// Obtener datos del formulario
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

// Validar campos vacíos
if (empty($username) || empty($password)) {
    header('Location: ../login.html?error=' . urlencode('Por favor complete todos los campos'));
    exit;
}

try {
    // Conectar a la base de datos
    $database = new Database();
    $db = $database->getConnection();
    
    // Crear instancia de User
    $user = new User($db);
    
    // Buscar usuario por username o email
    $query = "SELECT * FROM users WHERE (username = :username OR email = :username) AND status = 'active' LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Verificar si el usuario existe
    if (!$userData) {
        header('Location: ../login.html?error=' . urlencode('Usuario o contraseña incorrectos'));
        exit;
    }
    
    // Verificar la contraseña
    if (!password_verify($password, $userData['password'])) {
        header('Location: ../login.html?error=' . urlencode('Usuario o contraseña incorrectos'));
        exit;
    }
    
    // Login exitoso - Crear sesión
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['first_name'] = $userData['first_name'];
    $_SESSION['last_name'] = $userData['last_name'];
    $_SESSION['logged_in'] = true;
    
    // Actualizar último login
    $updateQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':id', $userData['id']);
    $updateStmt->execute();
    
    // Si seleccionó "Recordarme", crear cookie
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 días
        
        // Guardar token en la base de datos
        $tokenQuery = "UPDATE users SET remember_token = :token WHERE id = :id";
        $tokenStmt = $db->prepare($tokenQuery);
        $tokenStmt->bindParam(':token', password_hash($token, PASSWORD_DEFAULT));
        $tokenStmt->bindParam(':id', $userData['id']);
        $tokenStmt->execute();
    }
    
    // Redirigir al dashboard
    header('Location: ../dashboard.html');
    exit;
    
} catch (PDOException $e) {
    error_log("Error en login: " . $e->getMessage());
    header('Location: ../login.html?error=' . urlencode('Error en el servidor. Por favor intente más tarde.'));
    exit;
}
?>

// Made with Bob
