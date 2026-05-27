<?php
session_start();
require_once '../config/database.php';
require_once '../classes/Database.php';
require_once '../classes/User.php';

// Verificar que sea una petición POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../register.html?error=' . urlencode('Método no permitido'));
    exit;
}

// Obtener datos del formulario
$first_name = trim($_POST['first_name'] ?? '');
$last_name = trim($_POST['last_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$password_confirm = $_POST['password_confirm'] ?? '';
$phone = trim($_POST['phone'] ?? '');

// Validar campos obligatorios
if (empty($first_name) || empty($last_name) || empty($email) || empty($username) || empty($password)) {
    header('Location: ../register.html?error=' . urlencode('Por favor complete todos los campos obligatorios'));
    exit;
}

// Validar email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../register.html?error=' . urlencode('Email inválido'));
    exit;
}

// Validar longitud de usuario
if (strlen($username) < 4) {
    header('Location: ../register.html?error=' . urlencode('El usuario debe tener al menos 4 caracteres'));
    exit;
}

// Validar longitud de contraseña
if (strlen($password) < 6) {
    header('Location: ../register.html?error=' . urlencode('La contraseña debe tener al menos 6 caracteres'));
    exit;
}

// Validar coincidencia de contraseñas
if ($password !== $password_confirm) {
    header('Location: ../register.html?error=' . urlencode('Las contraseñas no coinciden'));
    exit;
}

try {
    // Conectar a la base de datos
    $database = new Database();
    $db = $database->getConnection();
    
    // Verificar si el username ya existe
    $checkUsername = "SELECT id FROM users WHERE username = :username LIMIT 1";
    $stmt = $db->prepare($checkUsername);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        header('Location: ../register.html?error=' . urlencode('El nombre de usuario ya está en uso'));
        exit;
    }
    
    // Verificar si el email ya existe
    $checkEmail = "SELECT id FROM users WHERE email = :email LIMIT 1";
    $stmt = $db->prepare($checkEmail);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->fetch()) {
        header('Location: ../register.html?error=' . urlencode('El email ya está registrado'));
        exit;
    }
    
    // Hashear la contraseña
    $password_hash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insertar nuevo usuario (rol por defecto: cliente)
    $insertQuery = "INSERT INTO users (username, email, password, first_name, last_name, phone, role, status, created_at) 
                    VALUES (:username, :email, :password, :first_name, :last_name, :phone, 'cliente', 'active', NOW())";
    
    $stmt = $db->prepare($insertQuery);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $password_hash);
    $stmt->bindParam(':first_name', $first_name);
    $stmt->bindParam(':last_name', $last_name);
    $stmt->bindParam(':phone', $phone);
    
    if ($stmt->execute()) {
        // Registro exitoso
        header('Location: ../login.html?success=' . urlencode('Cuenta creada exitosamente. Por favor inicie sesión.'));
        exit;
    } else {
        header('Location: ../register.html?error=' . urlencode('Error al crear la cuenta. Por favor intente nuevamente.'));
        exit;
    }
    
} catch (PDOException $e) {
    error_log("Error en registro: " . $e->getMessage());
    header('Location: ../register.html?error=' . urlencode('Error en el servidor. Por favor intente más tarde.'));
    exit;
}
?>

// Made with Bob
