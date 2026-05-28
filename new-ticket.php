<?php
/**
 * Crear Nuevo Ticket
 */

require_once __DIR__ . '/config/settings.php';
require_once __DIR__ . '/classes/User.php';
require_once __DIR__ . '/classes/Ticket.php';
require_once __DIR__ . '/classes/Database.php';

// Requerir autenticación
requireAuth();

$user = new User();
$ticket = new Ticket();
$db = Database::getInstance();

$currentUser = $user->getCurrentUser();
$role = getCurrentUserRole();
$userId = getCurrentUserId();

// Obtener categorías
$categories = $db->select("SELECT id, name FROM categories WHERE active = 1 ORDER BY name");

// Obtener clientes (solo para admin/supervisor)
$clients = [];
if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
    $clients = $db->select("SELECT id, username, full_name, email FROM users WHERE role = 'cliente' AND active = 1 ORDER BY full_name");
}

// Obtener técnicos (solo para admin/supervisor)
$technicians = [];
if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])) {
    $technicians = $user->getActiveTechnicians();
}

// Procesar formulario
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validar datos
        $subject = sanitizeInput($_POST['subject'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'media';
        $categoryId = $_POST['category_id'] ?? null;
        $dueDate = $_POST['due_date'] ?? null;
        
        if (empty($subject)) {
            $errors[] = 'El asunto es requerido';
        }
        
        if (empty($description)) {
            $errors[] = 'La descripción es requerida';
        }
        
        if (strlen($description) < 20) {
            $errors[] = 'La descripción debe tener al menos 20 caracteres';
        }
        
        if (empty($errors)) {
            // Preparar datos del ticket
            $ticketData = [
                'subject' => $subject,
                'description' => $description,
                'priority' => $priority,
                'category_id' => $categoryId,
                'due_date' => $dueDate
            ];
            
            // Determinar cliente
            if ($role === ROLE_CLIENTE) {
                $ticketData['client_id'] = $userId;
            } else {
                $ticketData['client_id'] = $_POST['client_id'] ?? null;
                if (empty($ticketData['client_id'])) {
                    $errors[] = 'Debe seleccionar un cliente';
                }
            }
            
            // Asignación (solo admin/supervisor)
            if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR]) && !empty($_POST['assigned_to'])) {
                $ticketData['assigned_to'] = $_POST['assigned_to'];
            }
            
            if (empty($errors)) {
                // Crear ticket
                $ticketId = $ticket->createTicket($ticketData);
                
                if ($ticketId) {
                    // Manejar archivos adjuntos
                    if (!empty($_FILES['attachments']['name'][0])) {
                        foreach ($_FILES['attachments']['name'] as $key => $name) {
                            if ($_FILES['attachments']['error'][$key] === UPLOAD_ERR_OK) {
                                $file = [
                                    'name' => $_FILES['attachments']['name'][$key],
                                    'type' => $_FILES['attachments']['type'][$key],
                                    'tmp_name' => $_FILES['attachments']['tmp_name'][$key],
                                    'error' => $_FILES['attachments']['error'][$key],
                                    'size' => $_FILES['attachments']['size'][$key]
                                ];
                                
                                try {
                                    $fileData = handleFileUpload($file);
                                    $ticket->addAttachment([
                                        'ticket_id' => $ticketId,
                                        'filename' => $fileData['filename'],
                                        'original_filename' => $fileData['original_filename'],
                                        'file_path' => $fileData['file_path'],
                                        'file_size' => $fileData['file_size'],
                                        'mime_type' => $fileData['mime_type'],
                                        'uploaded_by' => $userId
                                    ]);
                                } catch (Exception $e) {
                                    $errors[] = "Error al subir archivo: " . $e->getMessage();
                                }
                            }
                        }
                    }
                    
                    logActivity("Ticket #{$ticketId} creado", 'info');
                    $success = true;
                    
                    // Redirigir al ticket creado
                    header("Location: ticket-detail.php?id={$ticketId}&success=" . urlencode('Ticket creado exitosamente'));
                    exit;
                } else {
                    $errors[] = 'Error al crear el ticket';
                }
            }
        }
    } catch (Exception $e) {
        $errors[] = $e->getMessage();
        logActivity("Error al crear ticket: " . $e->getMessage(), 'error');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ticket - Sistema de Tickets</title>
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
                <li><a href="new-ticket.php" class="active">Nuevo Ticket</a></li>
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
                        <a href="settings.php">Configuración</a>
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
        <div class="container" style="max-width: 900px;">
            <!-- Título -->
            <div class="mb-4">
                <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">➕ Crear Nuevo Ticket</h1>
                <p style="color: #6c757d;">Complete el formulario para crear un nuevo ticket de soporte</p>
            </div>

            <!-- Mensajes de error -->
            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <strong>Errores:</strong>
                <ul style="margin: 0.5rem 0 0 0; padding-left: 1.5rem;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form method="POST" action="new-ticket.php" enctype="multipart/form-data">
                <div class="card">
                    <div class="card-header">
                        <strong>Información del Ticket</strong>
                    </div>
                    <div class="card-body">
                        <!-- Asunto -->
                        <div class="form-group">
                            <label class="form-label" for="subject">
                                Asunto <span style="color: #dc3545;">*</span>
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="subject" 
                                name="subject" 
                                placeholder="Ingrese un asunto descriptivo"
                                required
                                maxlength="200"
                                value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                            >
                            <small style="color: #6c757d;">Máximo 200 caracteres</small>
                        </div>

                        <!-- Categoría y Prioridad -->
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label class="form-label" for="category_id">
                                        Categoría <span style="color: #dc3545;">*</span>
                                    </label>
                                    <select class="form-control" id="category_id" name="category_id" required>
                                        <option value="">Seleccione una categoría</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="form-group">
                                    <label class="form-label" for="priority">
                                        Prioridad <span style="color: #dc3545;">*</span>
                                    </label>
                                    <select class="form-control" id="priority" name="priority" required>
                                        <option value="baja" <?php echo (isset($_POST['priority']) && $_POST['priority'] === 'baja') ? 'selected' : ''; ?>>🟢 Baja</option>
                                        <option value="media" <?php echo (!isset($_POST['priority']) || $_POST['priority'] === 'media') ? 'selected' : ''; ?>>🔵 Media</option>
                                        <option value="alta" <?php echo (isset($_POST['priority']) && $_POST['priority'] === 'alta') ? 'selected' : ''; ?>>🟡 Alta</option>
                                        <option value="urgente" <?php echo (isset($_POST['priority']) && $_POST['priority'] === 'urgente') ? 'selected' : ''; ?>>🔴 Urgente</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Descripción -->
                        <div class="form-group">
                            <label class="form-label" for="description">
                                Descripción <span style="color: #dc3545;">*</span>
                            </label>
                            <textarea 
                                class="form-control" 
                                id="description" 
                                name="description" 
                                rows="8"
                                placeholder="Describa detalladamente el problema o consulta..."
                                required
                            ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <small style="color: #6c757d;">
                                Sea lo más específico posible. Incluya pasos para reproducir el problema si aplica. Mínimo 20 caracteres.
                            </small>
                        </div>

                        <!-- Cliente (solo visible para admin/supervisor) -->
                        <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                        <div class="form-group">
                            <label class="form-label" for="client_id">
                                Cliente <span style="color: #dc3545;">*</span>
                            </label>
                            <select class="form-control" id="client_id" name="client_id" required>
                                <option value="">Seleccione un cliente</option>
                                <?php foreach ($clients as $client): ?>
                                <option value="<?php echo $client['id']; ?>" <?php echo (isset($_POST['client_id']) && $_POST['client_id'] == $client['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($client['full_name'] . ' (' . $client['email'] . ')'); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small style="color: #6c757d;">
                                Seleccione el cliente para quien se crea el ticket
                            </small>
                        </div>
                        <?php endif; ?>

                        <!-- Asignar a (solo visible para admin/supervisor) -->
                        <?php if (in_array($role, [ROLE_ADMIN, ROLE_SUPERVISOR])): ?>
                        <div class="form-group">
                            <label class="form-label" for="assigned_to">
                                Asignar a
                            </label>
                            <select class="form-control" id="assigned_to" name="assigned_to">
                                <option value="">Sin asignar (se asignará automáticamente)</option>
                                <?php foreach ($technicians as $tech): ?>
                                <option value="<?php echo $tech['id']; ?>" <?php echo (isset($_POST['assigned_to']) && $_POST['assigned_to'] == $tech['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tech['full_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <!-- Fecha de vencimiento -->
                        <div class="form-group">
                            <label class="form-label" for="due_date">
                                Fecha de vencimiento (opcional)
                            </label>
                            <input 
                                type="datetime-local" 
                                class="form-control" 
                                id="due_date" 
                                name="due_date"
                                value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>"
                            >
                            <small style="color: #6c757d;">
                                Establezca una fecha límite para resolver este ticket
                            </small>
                        </div>

                        <!-- Archivos adjuntos -->
                        <div class="form-group">
                            <label class="form-label" for="attachments">
                                📎 Archivos adjuntos
                            </label>
                            <input 
                                type="file" 
                                class="form-control" 
                                id="attachments" 
                                name="attachments[]"
                                multiple
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.zip,.rar"
                            >
                            <small style="color: #6c757d;">
                                Puede adjuntar múltiples archivos. Tamaño máximo: 5MB por archivo.<br>
                                Formatos permitidos: PDF, DOC, DOCX, XLS, XLSX, JPG, PNG, GIF, ZIP, RAR
                            </small>
                            
                            <!-- Vista previa de archivos -->
                            <div id="filePreview" style="margin-top: 1rem; display: none;">
                                <strong>Archivos seleccionados:</strong>
                                <ul id="fileList" style="margin-top: 0.5rem; padding-left: 1.5rem;"></ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="card mt-4">
                    <div class="card-body">
                        <div class="d-flex gap-2 justify-content-between">
                            <a href="tickets.php" class="btn btn-secondary">
                                ← Cancelar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                ✅ Crear Ticket
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- Footer -->
    <footer style="background-color: white; padding: 2rem 0; margin-top: 3rem; border-top: 1px solid #dee2e6;">
        <div class="container text-center">
            <p style="color: #6c757d; margin: 0;">© 2026 Sistema de Gestión de Tickets. Todos los derechos reservados.</p>
        </div>
    </footer>

    <script>
        // Vista previa de archivos
        document.getElementById('attachments').addEventListener('change', function(e) {
            const filePreview = document.getElementById('filePreview');
            const fileList = document.getElementById('fileList');
            const files = e.target.files;

            if (files.length > 0) {
                filePreview.style.display = 'block';
                fileList.innerHTML = '';

                Array.from(files).forEach(file => {
                    const li = document.createElement('li');
                    const fileSize = (file.size / 1024).toFixed(2);
                    li.textContent = `${file.name} (${fileSize} KB)`;
                    fileList.appendChild(li);
                });
            } else {
                filePreview.style.display = 'none';
            }
        });

        // Validación del formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const description = document.getElementById('description').value.trim();
            
            if (description.length < 20) {
                e.preventDefault();
                alert('La descripción debe tener al menos 20 caracteres');
                return false;
            }
            
            // Validar tamaño de archivos
            const files = document.getElementById('attachments').files;
            const maxSize = 5 * 1024 * 1024; // 5MB

            for (let i = 0; i < files.length; i++) {
                if (files[i].size > maxSize) {
                    e.preventDefault();
                    alert(`El archivo ${files[i].name} excede el tamaño máximo de 5MB`);
                    return false;
                }
            }
        });
    </script>
</body>
</html>
<!-- Made with Bob -->

// Made with Bob
