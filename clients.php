<?php
session_start();

// Verificar autenticación
if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

$pageTitle = 'Gestión de Clientes';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Sistema de Tickets</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-ticket-alt"></i> Ticket System</h2>
            </div>
            <nav class="sidebar-nav">
                <a href="dashboard.php"><i class="fas fa-home"></i> Dashboard</a>
                <a href="tickets.php"><i class="fas fa-list"></i> Tickets</a>
                <a href="new-ticket.php"><i class="fas fa-plus"></i> Nuevo Ticket</a>
                <a href="clients.php" class="active"><i class="fas fa-users"></i> Clientes</a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="users.php"><i class="fas fa-user-cog"></i> Usuarios</a>
                <a href="reports.php"><i class="fas fa-chart-bar"></i> Reportes</a>
                <a href="settings.php"><i class="fas fa-cog"></i> Configuración</a>
                <?php endif; ?>
            </nav>
            <div class="sidebar-footer">
                <a href="profile.php"><i class="fas fa-user"></i> Perfil</a>
                <a href="auth/logout.php"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <header class="content-header">
                <h1><?php echo $pageTitle; ?></h1>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['full_name']); ?></span>
                    <span class="badge badge-<?php echo $_SESSION['role']; ?>"><?php echo ucfirst($_SESSION['role']); ?></span>
                </div>
            </header>

            <div class="content-body">
                <!-- Filtros y búsqueda -->
                <div class="filters-section">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" id="searchInput" placeholder="Buscar por nombre, email o empresa...">
                    </div>
                    <div class="filter-buttons">
                        <button class="btn btn-primary" onclick="openClientModal()">
                            <i class="fas fa-plus"></i> Nuevo Cliente
                        </button>
                        <select id="statusFilter" onchange="loadClients()">
                            <option value="">Todos los estados</option>
                            <option value="1" selected>Activos</option>
                            <option value="0">Inactivos</option>
                        </select>
                    </div>
                </div>

                <!-- Tabla de clientes -->
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Email</th>
                                <th>Empresa</th>
                                <th>Teléfono</th>
                                <th>Tickets</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="clientsTableBody">
                            <tr>
                                <td colspan="7" class="text-center">
                                    <i class="fas fa-spinner fa-spin"></i> Cargando clientes...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Paginación -->
                <div class="pagination" id="pagination"></div>
            </div>
        </main>
    </div>

    <!-- Modal para crear/editar cliente -->
    <div id="clientModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Nuevo Cliente</h2>
                <span class="close" onclick="closeClientModal()">&times;</span>
            </div>
            <form id="clientForm" onsubmit="saveClient(event)">
                <input type="hidden" id="clientId">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="fullName">Nombre Completo *</label>
                        <input type="text" id="fullName" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="company">Empresa</label>
                        <input type="text" id="company">
                    </div>
                    <div class="form-group">
                        <label for="phone">Teléfono</label>
                        <input type="tel" id="phone">
                    </div>
                </div>

                <div class="form-group">
                    <label for="address">Dirección</label>
                    <textarea id="address" rows="2"></textarea>
                </div>

                <div class="form-group">
                    <label for="notes">Notas</label>
                    <textarea id="notes" rows="3"></textarea>
                </div>

                <div class="form-group">
                    <label>
                        <input type="checkbox" id="active" checked>
                        Cliente activo
                    </label>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeClientModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para ver detalles del cliente -->
    <div id="clientDetailModal" class="modal">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h2>Detalles del Cliente</h2>
                <span class="close" onclick="closeClientDetailModal()">&times;</span>
            </div>
            <div id="clientDetailContent">
                <i class="fas fa-spinner fa-spin"></i> Cargando...
            </div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let searchTimeout;

        // Cargar clientes al iniciar
        document.addEventListener('DOMContentLoaded', function() {
            loadClients();
            
            // Búsqueda con debounce
            document.getElementById('searchInput').addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    currentPage = 1;
                    loadClients();
                }, 500);
            });
        });

        // Cargar lista de clientes
        async function loadClients(page = 1) {
            currentPage = page;
            const search = document.getElementById('searchInput').value;
            const status = document.getElementById('statusFilter').value;
            
            const params = new URLSearchParams({
                page: page,
                per_page: 20
            });
            
            if (search) params.append('search', search);
            if (status !== '') params.append('active', status);
            
            try {
                const response = await fetch(`api/clients.php?${params}`);
                const data = await response.json();
                
                if (data.success) {
                    displayClients(data.data);
                    displayPagination(data.pagination);
                } else {
                    showError('Error al cargar clientes: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Error de conexión al cargar clientes');
            }
        }

        // Mostrar clientes en la tabla
        function displayClients(clients) {
            const tbody = document.getElementById('clientsTableBody');
            
            if (clients.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center">No se encontraron clientes</td></tr>';
                return;
            }
            
            tbody.innerHTML = clients.map(client => `
                <tr>
                    <td>
                        <strong>${escapeHtml(client.full_name)}</strong>
                    </td>
                    <td>${escapeHtml(client.email)}</td>
                    <td>${client.company ? escapeHtml(client.company) : '-'}</td>
                    <td>${client.phone ? escapeHtml(client.phone) : '-'}</td>
                    <td>
                        <span class="badge badge-info">${client.total_tickets || 0} total</span>
                        ${client.open_tickets > 0 ? `<span class="badge badge-warning">${client.open_tickets} abiertos</span>` : ''}
                    </td>
                    <td>
                        <span class="badge badge-${client.active == 1 ? 'success' : 'secondary'}">
                            ${client.active == 1 ? 'Activo' : 'Inactivo'}
                        </span>
                    </td>
                    <td class="actions">
                        <button class="btn-icon" onclick="viewClient(${client.id})" title="Ver detalles">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn-icon" onclick="editClient(${client.id})" title="Editar">
                            <i class="fas fa-edit"></i>
                        </button>
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                        <button class="btn-icon btn-danger" onclick="deleteClient(${client.id}, '${escapeHtml(client.full_name)}')" title="Eliminar">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
            `).join('');
        }

        // Mostrar paginación
        function displayPagination(pagination) {
            const container = document.getElementById('pagination');
            
            if (pagination.total_pages <= 1) {
                container.innerHTML = '';
                return;
            }
            
            let html = '<div class="pagination-info">';
            html += `Mostrando ${((pagination.page - 1) * pagination.per_page) + 1} - `;
            html += `${Math.min(pagination.page * pagination.per_page, pagination.total)} de ${pagination.total} clientes`;
            html += '</div><div class="pagination-buttons">';
            
            if (pagination.page > 1) {
                html += `<button onclick="loadClients(${pagination.page - 1})">Anterior</button>`;
            }
            
            for (let i = Math.max(1, pagination.page - 2); i <= Math.min(pagination.total_pages, pagination.page + 2); i++) {
                html += `<button class="${i === pagination.page ? 'active' : ''}" onclick="loadClients(${i})">${i}</button>`;
            }
            
            if (pagination.page < pagination.total_pages) {
                html += `<button onclick="loadClients(${pagination.page + 1})">Siguiente</button>`;
            }
            
            html += '</div>';
            container.innerHTML = html;
        }

        // Abrir modal para nuevo cliente
        function openClientModal() {
            document.getElementById('modalTitle').textContent = 'Nuevo Cliente';
            document.getElementById('clientForm').reset();
            document.getElementById('clientId').value = '';
            document.getElementById('active').checked = true;
            document.getElementById('clientModal').style.display = 'block';
        }

        // Cerrar modal de cliente
        function closeClientModal() {
            document.getElementById('clientModal').style.display = 'none';
        }

        // Editar cliente
        async function editClient(id) {
            try {
                const response = await fetch(`api/clients.php?id=${id}`);
                const data = await response.json();
                
                if (data.success) {
                    const client = data.data;
                    document.getElementById('modalTitle').textContent = 'Editar Cliente';
                    document.getElementById('clientId').value = client.id;
                    document.getElementById('fullName').value = client.full_name;
                    document.getElementById('email').value = client.email;
                    document.getElementById('company').value = client.company || '';
                    document.getElementById('phone').value = client.phone || '';
                    document.getElementById('address').value = client.address || '';
                    document.getElementById('notes').value = client.notes || '';
                    document.getElementById('active').checked = client.active == 1;
                    document.getElementById('clientModal').style.display = 'block';
                } else {
                    showError('Error al cargar cliente: ' + data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Error de conexión al cargar cliente');
            }
        }

        // Guardar cliente
        async function saveClient(event) {
            event.preventDefault();
            
            const clientId = document.getElementById('clientId').value;
            const clientData = {
                full_name: document.getElementById('fullName').value,
                email: document.getElementById('email').value,
                company: document.getElementById('company').value,
                phone: document.getElementById('phone').value,
                address: document.getElementById('address').value,
                notes: document.getElementById('notes').value,
                active: document.getElementById('active').checked ? 1 : 0
            };
            
            if (clientId) {
                clientData.id = clientId;
            }
            
            try {
                const response = await fetch('api/clients.php', {
                    method: clientId ? 'PUT' : 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(clientData)
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess(data.message);
                    closeClientModal();
                    loadClients(currentPage);
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Error de conexión al guardar cliente');
            }
        }

        // Ver detalles del cliente
        async function viewClient(id) {
            document.getElementById('clientDetailModal').style.display = 'block';
            document.getElementById('clientDetailContent').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cargando...';
            
            try {
                const response = await fetch(`api/clients.php?id=${id}`);
                const data = await response.json();
                
                if (data.success) {
                    const client = data.data;
                    
                    // Cargar tickets del cliente
                    const ticketsResponse = await fetch(`api/clients.php?client_id=${id}&tickets=1`);
                    const ticketsData = await ticketsResponse.json();
                    
                    let html = `
                        <div class="client-detail">
                            <div class="detail-section">
                                <h3>Información del Cliente</h3>
                                <div class="detail-grid">
                                    <div class="detail-item">
                                        <label>Nombre:</label>
                                        <span>${escapeHtml(client.full_name)}</span>
                                    </div>
                                    <div class="detail-item">
                                        <label>Email:</label>
                                        <span>${escapeHtml(client.email)}</span>
                                    </div>
                                    <div class="detail-item">
                                        <label>Empresa:</label>
                                        <span>${client.company ? escapeHtml(client.company) : '-'}</span>
                                    </div>
                                    <div class="detail-item">
                                        <label>Teléfono:</label>
                                        <span>${client.phone ? escapeHtml(client.phone) : '-'}</span>
                                    </div>
                                    <div class="detail-item">
                                        <label>Dirección:</label>
                                        <span>${client.address ? escapeHtml(client.address) : '-'}</span>
                                    </div>
                                    <div class="detail-item">
                                        <label>Estado:</label>
                                        <span class="badge badge-${client.active == 1 ? 'success' : 'secondary'}">
                                            ${client.active == 1 ? 'Activo' : 'Inactivo'}
                                        </span>
                                    </div>
                                </div>
                                ${client.notes ? `
                                    <div class="detail-item full-width">
                                        <label>Notas:</label>
                                        <p>${escapeHtml(client.notes)}</p>
                                    </div>
                                ` : ''}
                            </div>
                            
                            <div class="detail-section">
                                <h3>Estadísticas</h3>
                                <div class="stats-grid">
                                    <div class="stat-card">
                                        <i class="fas fa-ticket-alt"></i>
                                        <div class="stat-value">${client.total_tickets || 0}</div>
                                        <div class="stat-label">Total Tickets</div>
                                    </div>
                                    <div class="stat-card">
                                        <i class="fas fa-folder-open"></i>
                                        <div class="stat-value">${client.open_tickets || 0}</div>
                                        <div class="stat-label">Tickets Abiertos</div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="detail-section">
                                <h3>Tickets Recientes</h3>
                                ${ticketsData.success && ticketsData.data.length > 0 ? `
                                    <table class="data-table">
                                        <thead>
                                            <tr>
                                                <th>Ticket</th>
                                                <th>Asunto</th>
                                                <th>Estado</th>
                                                <th>Fecha</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            ${ticketsData.data.map(ticket => `
                                                <tr>
                                                    <td><a href="ticket-detail.php?id=${ticket.id}">#${ticket.ticket_number}</a></td>
                                                    <td>${escapeHtml(ticket.subject)}</td>
                                                    <td><span class="badge badge-${ticket.status}">${ticket.status}</span></td>
                                                    <td>${formatDate(ticket.created_at)}</td>
                                                </tr>
                                            `).join('')}
                                        </tbody>
                                    </table>
                                ` : '<p>No hay tickets registrados</p>'}
                            </div>
                        </div>
                    `;
                    
                    document.getElementById('clientDetailContent').innerHTML = html;
                } else {
                    document.getElementById('clientDetailContent').innerHTML = '<p class="error">Error al cargar detalles del cliente</p>';
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('clientDetailContent').innerHTML = '<p class="error">Error de conexión</p>';
            }
        }

        // Cerrar modal de detalles
        function closeClientDetailModal() {
            document.getElementById('clientDetailModal').style.display = 'none';
        }

        // Eliminar cliente
        async function deleteClient(id, name) {
            if (!confirm(`¿Está seguro de eliminar el cliente "${name}"?\n\nSi tiene tickets asociados, solo se desactivará.`)) {
                return;
            }
            
            try {
                const response = await fetch('api/clients.php', {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ id: id })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    showSuccess(data.message);
                    loadClients(currentPage);
                } else {
                    showError(data.message);
                }
            } catch (error) {
                console.error('Error:', error);
                showError('Error de conexión al eliminar cliente');
            }
        }

        // Funciones auxiliares
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('es-AR', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function showSuccess(message) {
            alert(message);
        }

        function showError(message) {
            alert('Error: ' + message);
        }

        // Cerrar modales al hacer clic fuera
        window.onclick = function(event) {
            const clientModal = document.getElementById('clientModal');
            const detailModal = document.getElementById('clientDetailModal');
            
            if (event.target === clientModal) {
                closeClientModal();
            }
            if (event.target === detailModal) {
                closeClientDetailModal();
            }
        }
    </script>
</body>
</html>

// Made with Bob
