<?php
require_once __DIR__ . '/../src/Config/bootstrap.php';

use App\Middleware\AuthMiddleware;
use App\Controllers\AuthController;

$middleware = new AuthMiddleware();
$middleware->requireAdmin();

$authController = new AuthController();
$user = $authController->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - Storage Controller</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="admin-container">
        <nav class="navbar">
            <h1>⚙️ Panel de Administración</h1>
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($user['username']); ?> (Admin)</span>
                <a href="/logout.php" class="btn-logout">Cerrar Sesión</a>
            </div>
        </nav>

        <div class="main-content">
            <!-- Estadísticas -->
            <div class="card">
                <h2>📊 Estadísticas del Sistema</h2>
                <div id="statsContainer">
                    <p>Cargando estadísticas...</p>
                </div>
            </div>

            <!-- Pestañas -->
            <div class="card">
                <div class="tabs">
                    <button class="tab active" data-tab="users">👥 Usuarios</button>
                    <button class="tab" data-tab="groups">📁 Grupos</button>
                    <button class="tab" data-tab="settings">⚙️ Configuración</button>
                </div>

                <!-- Tab: Usuarios -->
                <div class="tab-content active" id="users">
                    <div style="margin-bottom: 16px;">
                        <button class="btn btn-primary" onclick="openUserModal()">
                            + Crear Usuario
                        </button>
                    </div>
                    <div id="usersTable">
                        <p>Cargando usuarios...</p>
                    </div>
                </div>

                <!-- Tab: Grupos -->
                <div class="tab-content" id="groups">
                    <div style="margin-bottom: 16px;">
                        <button class="btn btn-primary" onclick="openGroupModal()">
                            + Crear Grupo
                        </button>
                    </div>
                    <div id="groupsTable">
                        <p>Cargando grupos...</p>
                    </div>
                </div>

                <!-- Tab: Configuración -->
                <div class="tab-content" id="settings">
                    <div id="settingsForm">
                        <p>Cargando configuración...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Usuario -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <h2 id="userModalTitle">Crear Usuario</h2>
            <form id="userForm">
                <input type="hidden" id="userId">
                
                <div class="form-group">
                    <label for="userUsername">Nombre de usuario</label>
                    <input type="text" id="userUsername" required>
                </div>

                <div class="form-group">
                    <label for="userEmail">Email</label>
                    <input type="email" id="userEmail" required>
                </div>

                <div class="form-group">
                    <label for="userPassword">Contraseña</label>
                    <input type="password" id="userPassword">
                    <small style="color: #666;">Dejar en blanco para no cambiarla (al editar)</small>
                </div>

                <div class="form-group">
                    <label for="userRole">Rol</label>
                    <select id="userRole">
                        <option value="user">Usuario</option>
                        <option value="admin">Administrador</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="userGroup">Grupo</label>
                    <select id="userGroup">
                        <option value="">Sin grupo</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="userQuota">Cuota personalizada (MB)</label>
                    <input type="number" id="userQuota" min="0">
                    <small style="color: #666;">Dejar vacío para usar cuota de grupo o global</small>
                </div>

                <div style="display: flex; gap: 8px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secondary" onclick="closeUserModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Grupo -->
    <div id="groupModal" class="modal">
        <div class="modal-content">
            <h2 id="groupModalTitle">Crear Grupo</h2>
            <form id="groupForm">
                <input type="hidden" id="groupId">
                
                <div class="form-group">
                    <label for="groupName">Nombre del grupo</label>
                    <input type="text" id="groupName" required>
                </div>

                <div class="form-group">
                    <label for="groupQuota">Cuota del grupo (MB)</label>
                    <input type="number" id="groupQuota" min="0">
                    <small style="color: #666;">Dejar vacío para usar cuota global</small>
                </div>

                <div style="display: flex; gap: 8px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <button type="button" class="btn btn-secondary" onclick="closeGroupModal()">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="/assets/js/admin.js"></script>
</body>
</html>