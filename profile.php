<?php
/**
 * Perfil de Usuario
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';

// Requerir autenticación
requireAuth();

$user = new User();
$ticket = new Ticket();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener estadísticas del usuario
$filters = [];
if ($role === ROLE_TECNICO) {
    $filters['assigned_to'] = $userId;
    $assignedTickets = $ticket->countTickets($filters);
    $resolvedTickets = $ticket->countTickets(array_merge($filters, ['status' => 'resuelto']));
} else {
    $assignedTickets = 0;
    $resolvedTickets = 0;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <!-- Header y Navegación -->
    <header class="header">
        <nav class="navbar">
            <a href="dashboard.php" class="navbar-brand">
                🎫 Sistema de Tickets
            </a>
            
            <ul class="navbar-menu">
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="tickets.php">Tickets</a></li>
                <li><a href="new-ticket.php">Nuevo Ticket</a></li>
                <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                <li><a href="reports.php">Reportes</a></li>
                <li><a href="users.php">Usuarios</a></li>
                <?php endif; ?>
                
                <li class="user-menu">
                    <a href="#" style="display: flex; align-items: center; gap: 0.5rem;">
                        👤 <?php echo htmlspecialchars($currentUser['full_name']); ?>
                        <span style="font-size: 0.7rem;">▼</span>
                    </a>
                    <div class="user-dropdown">
                        <a href="profile.php">Mi Perfil</a>
                        <?php if ($role === ROLE_ADMIN): ?>
                        <a href="settings.html">Configuración</a>
                        <?php endif; ?>
                        <hr style="margin: 0.5rem 0; border: none; border-top: 1px solid #dee2e6;">
                        <a href="auth/logout.php">Cerrar Sesión</a>
                    </div>
                </li>
            </ul>
        </nav>
    </header>

    <!-- Contenido Principal -->
    <main style="padding: 2rem 0;">
        <div class="container">
            <!-- Título de la página -->
            <div style="margin-bottom: 2rem;">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">👤 Mi Perfil</h1>
                <p style="color: #6c757d;">Administra tu información personal y preferencias</p>
            </div>

            <div class="row">
                <!-- Columna Izquierda: Información del Usuario -->
                <div class="col-4">
                    <div class="card">
                        <div class="card-body" style="text-align: center;">
                            <!-- Avatar -->
                            <div style="width: 120px; height: 120px; margin: 0 auto 1rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: white;">
                                👤
                            </div>
                            
                            <h3 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($currentUser['full_name']); ?></h3>
                            <p style="color: #6c757d; margin-bottom: 1rem;"><?php echo htmlspecialchars($currentUser['email']); ?></p>
                            
                            <span class="badge" style="background-color: var(--danger-color); color: white; padding: 0.5rem 1rem; border-radius: 20px; font-size: 0.875rem;">
                                <?php 
                                $roleIcons = [
                                    ROLE_ADMIN => '👑',
                                    ROLE_SUPERVISOR => '⭐',
                                    ROLE_TECNICO => '🔧',
                                    ROLE_CLIENTE => '👤'
                                ];
                                echo $roleIcons[$role] . ' ' . getRoleLabel($role);
                                ?>
                            </span>

                            <hr style="margin: 1.5rem 0;">

                            <div style="text-align: left;">
                                <p style="margin-bottom: 0.5rem; color: #6c757d;">
                                    <strong>Miembro desde:</strong><br>
                                    <?php echo formatDate($currentUser['created_at'], 'd/m/Y'); ?>
                                </p>
                                <p style="margin-bottom: 0.5rem; color: #6c757d;">
                                    <strong>Último acceso:</strong><br>
                                    <?php echo formatDate($currentUser['last_login'] ?? date('Y-m-d H:i:s'), 'd/m/Y H:i'); ?>
                                </p>
                                <p style="margin-bottom: 0; color: #6c757d;">
                                    <strong>Estado:</strong><br>
                                    <span style="color: var(--success-color);">● Activo</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <?php if ($role === ROLE_TECNICO): ?>
                    <!-- Estadísticas Rápidas -->
                    <div class="card" style="margin-top: 1.5rem;">
                        <div class="card-header">
                            <h4>Mis Estadísticas</h4>
                        </div>
                        <div class="card-body">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; padding-bottom: 1rem; border-bottom: 1px solid #dee2e6;">
                                <span style="color: #6c757d;">Tickets Asignados</span>
                                <strong style="color: var(--primary-color);"><?php echo $assignedTickets; ?></strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: #6c757d;">Tickets Resueltos</span>
                                <strong style="color: var(--success-color);"><?php echo $resolvedTickets; ?></strong>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Columna Derecha: Formularios -->
                <div class="col-8">
                    <!-- Información Personal -->
                    <div class="card">
                        <div class="card-header">
                            <h3>Información Personal</h3>
                        </div>
                        <div class="card-body">
                            <form id="profileForm">
                                <div class="form-group">
                                    <label for="full_name">Nombre Completo</label>
                                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($currentUser['full_name']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="username">Nombre de Usuario</label>
                                    <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars($currentUser['username']); ?>" required readonly>
                                    <small class="form-text">El nombre de usuario no se puede cambiar</small>
                                </div>

                                <div class="form-group">
                                    <label for="email">Correo Electrónico</label>
                                    <input type="email" id="email" name="email" class="form-control" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                                </div>

                                <div class="form-group">
                                    <label for="role">Rol</label>
                                    <input type="text" id="role" class="form-control" value="<?php echo getRoleLabel($role); ?>" readonly>
                                    <small class="form-text">Solo un administrador puede cambiar roles</small>
                                </div>

                                <button type="submit" class="btn btn-primary">💾 Guardar Cambios</button>
                            </form>
                        </div>
                    </div>

                    <!-- Cambiar Contraseña -->
                    <div class="card" style="margin-top: 1.5rem;">
                        <div class="card-header">
                            <h3>Cambiar Contraseña</h3>
                        </div>
                        <div class="card-body">
                            <form id="passwordForm">
                                <div class="form-group">
                                    <label for="current_password">Contraseña Actual</label>
                                    <input type="password" id="current_password" name="current_password" class="form-control" required>
                                </div>

                                <div class="form-group">
                                    <label for="new_password">Nueva Contraseña</label>
                                    <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                                    <small class="form-text">Mínimo 8 caracteres</small>
                                </div>

                                <div class="form-group">
                                    <label for="confirm_password">Confirmar Nueva Contraseña</label>
                                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                                </div>

                                <button type="submit" class="btn btn-primary">🔒 Cambiar Contraseña</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script>
        // Manejar envío del formulario de perfil
        document.getElementById('profileForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const userId = <?php echo $userId; ?>;
            const formData = {
                id: userId,
                full_name: document.getElementById('full_name').value.trim(),
                email: document.getElementById('email').value.trim()
            };
            
            // Validar datos
            if (!formData.full_name) {
                alert('❌ El nombre completo es requerido');
                return;
            }
            
            if (!formData.email) {
                alert('❌ El email es requerido');
                return;
            }
            
            try {
                const response = await fetch('api/users.php', {
                    method: 'PUT',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(formData)
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('✅ Información personal actualizada correctamente');
                    location.reload();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                alert('❌ Error: ' + error.message);
            }
        });

        // Manejar envío del formulario de contraseña
        document.getElementById('passwordForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                alert('❌ Las contraseñas no coinciden');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'change_password');
            formData.append('user_id', <?php echo $userId; ?>);
            formData.append('old_password', document.getElementById('current_password').value);
            formData.append('new_password', newPassword);
            formData.append('confirm_password', confirmPassword);
            
            try {
                const response = await fetch('api/users.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert('✅ Contraseña cambiada correctamente');
                    this.reset();
                } else {
                    alert('❌ ' + result.message);
                }
            } catch (error) {
                alert('❌ Error: ' + error.message);
            }
        });
    </script>
</body>
</html>

// Made with Bob
