document.addEventListener('DOMContentLoaded', () => {
    // Variables globales
    let groups = [];
    let users = [];

    // Cargar datos iniciales
    loadStats();
    loadUsers();
    loadGroups();
    loadSettings();

    // Tabs
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const tabName = tab.dataset.tab;
            switchTab(tabName);
        });
    });

    function switchTab(tabName) {
        document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        
        document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        document.getElementById(tabName).classList.add('active');
    }

    // ========== ESTADÍSTICAS ==========

    async function loadStats() {
        try {
            const response = await fetch('/api/settings.php');
            const data = await response.json();

            if (data.success && data.stats) {
                displayStats(data.stats);
            }
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }

    function displayStats(stats) {
        const container = document.getElementById('statsContainer');
        
        const totalSizeGB = (stats.total_size / (1024 * 1024 * 1024)).toFixed(2);
        
        container.innerHTML = `
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
                <div style="background: #e3f2fd; padding: 16px; border-radius: 8px;">
                    <h3 style="margin: 0 0 8px 0; color: #1976d2;">👥 Usuarios</h3>
                    <p style="font-size: 32px; font-weight: bold; margin: 0;">${stats.total_users}</p>
                </div>
                <div style="background: #f3e5f5; padding: 16px; border-radius: 8px;">
                    <h3 style="margin: 0 0 8px 0; color: #7b1fa2;">📁 Grupos</h3>
                    <p style="font-size: 32px; font-weight: bold; margin: 0;">${stats.total_groups}</p>
                </div>
                <div style="background: #e8f5e9; padding: 16px; border-radius: 8px;">
                    <h3 style="margin: 0 0 8px 0; color: #388e3c;">📄 Archivos</h3>
                    <p style="font-size: 32px; font-weight: bold; margin: 0;">${stats.total_files}</p>
                </div>
                <div style="background: #fff3e0; padding: 16px; border-radius: 8px;">
                    <h3 style="margin: 0 0 8px 0; color: #f57c00;">💾 Almacenamiento</h3>
                    <p style="font-size: 32px; font-weight: bold; margin: 0;">${totalSizeGB} GB</p>
                </div>
            </div>
        `;
    }

    // ========== USUARIOS ==========

    async function loadUsers() {
        try {
            const response = await fetch('/api/users.php');
            const data = await response.json();

            if (data.success) {
                users = data.users;
                displayUsers(users);
            }
        } catch (error) {
            console.error('Error loading users:', error);
        }
    }

    function displayUsers(usersList) {
        const container = document.getElementById('usersTable');

        if (usersList.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999;">No hay usuarios</p>';
            return;
        }

        const table = `
            <table>
                <thead>
                    <tr>
                        <th>Usuario</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Grupo</th>
                        <th>Cuota Custom</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${usersList.map(user => `
                        <tr>
                            <td>${escapeHtml(user.username)}</td>
                            <td>${escapeHtml(user.email)}</td>
                            <td>
                                <span class="badge badge-${user.role}">
                                    ${user.role === 'admin' ? 'Admin' : 'Usuario'}
                                </span>
                            </td>
                            <td>${user.group_name || '-'}</td>
                            <td>${user.custom_quota ? user.custom_quota + ' MB' : '-'}</td>
                            <td>
                                <button class="btn btn-secondary btn-sm" onclick="editUser(${user.id})">
                                    Editar
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteUser(${user.id})">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        container.innerHTML = table;
    }

    window.openUserModal = function(userId = null) {
        const modal = document.getElementById('userModal');
        const title = document.getElementById('userModalTitle');
        const form = document.getElementById('userForm');
        
        form.reset();
        document.getElementById('userId').value = '';
        
        // Llenar select de grupos
        const groupSelect = document.getElementById('userGroup');
        groupSelect.innerHTML = '<option value="">Sin grupo</option>';
        groups.forEach(group => {
            groupSelect.innerHTML += `<option value="${group.id}">${escapeHtml(group.name)}</option>`;
        });

        if (userId) {
            title.textContent = 'Editar Usuario';
            const user = users.find(u => u.id === userId);
            if (user) {
                document.getElementById('userId').value = user.id;
                document.getElementById('userUsername').value = user.username;
                document.getElementById('userEmail').value = user.email;
                document.getElementById('userRole').value = user.role;
                document.getElementById('userGroup').value = user.group_id || '';
                document.getElementById('userQuota').value = user.custom_quota || '';
                document.getElementById('userPassword').required = false;
            }
        } else {
            title.textContent = 'Crear Usuario';
            document.getElementById('userPassword').required = true;
        }

        modal.classList.add('active');
    };

    window.closeUserModal = function() {
        document.getElementById('userModal').classList.remove('active');
    };

    document.getElementById('userForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const userId = document.getElementById('userId').value;
        const data = {
            username: document.getElementById('userUsername').value,
            email: document.getElementById('userEmail').value,
            role: document.getElementById('userRole').value,
            group_id: document.getElementById('userGroup').value || null,
            custom_quota: document.getElementById('userQuota').value || null
        };

        const password = document.getElementById('userPassword').value;
        if (password) {
            data.password = password;
        }

        try {
            let response;
            if (userId) {
                data.id = parseInt(userId);
                response = await fetch('/api/users.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
            } else {
                response = await fetch('/api/users.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
            }

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                closeUserModal();
                loadUsers();
                loadStats();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Error de conexión');
            console.error('Error:', error);
        }
    });

    window.editUser = function(userId) {
        openUserModal(userId);
    };

    window.deleteUser = async function(userId) {
        if (!confirm('¿Estás seguro de eliminar este usuario? Se eliminarán también todos sus archivos.')) {
            return;
        }

        try {
            const response = await fetch('/api/users.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: userId })
            });

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                loadUsers();
                loadStats();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Error de conexión');
            console.error('Error:', error);
        }
    };

    // ========== GRUPOS ==========

    async function loadGroups() {
        try {
            const response = await fetch('/api/groups.php');
            const data = await response.json();

            if (data.success) {
                groups = data.groups;
                displayGroups(groups);
            }
        } catch (error) {
            console.error('Error loading groups:', error);
        }
    }

    function displayGroups(groupsList) {
        const container = document.getElementById('groupsTable');

        if (groupsList.length === 0) {
            container.innerHTML = '<p style="text-align: center; color: #999;">No hay grupos</p>';
            return;
        }

        const table = `
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Cuota (MB)</th>
                        <th>Miembros</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${groupsList.map(group => `
                        <tr>
                            <td>${escapeHtml(group.name)}</td>
                            <td>${group.quota_limit || 'Global'}</td>
                            <td>${group.members_count}</td>
                            <td>
                                <button class="btn btn-secondary btn-sm" onclick="editGroup(${group.id})">
                                    Editar
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteGroup(${group.id})">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        container.innerHTML = table;
    }

    window.openGroupModal = function(groupId = null) {
        const modal = document.getElementById('groupModal');
        const title = document.getElementById('groupModalTitle');
        const form = document.getElementById('groupForm');
        
        form.reset();
        document.getElementById('groupId').value = '';

        if (groupId) {
            title.textContent = 'Editar Grupo';
            const group = groups.find(g => g.id === groupId);
            if (group) {
                document.getElementById('groupId').value = group.id;
                document.getElementById('groupName').value = group.name;
                document.getElementById('groupQuota').value = group.quota_limit || '';
            }
        } else {
            title.textContent = 'Crear Grupo';
        }

        modal.classList.add('active');
    };

    window.closeGroupModal = function() {
        document.getElementById('groupModal').classList.remove('active');
    };

    document.getElementById('groupForm').addEventListener('submit', async (e) => {
        e.preventDefault();

        const groupId = document.getElementById('groupId').value;
        const data = {
            name: document.getElementById('groupName').value,
            quota_limit: document.getElementById('groupQuota').value || null
        };

        try {
            let response;
            if (groupId) {
                data.id = parseInt(groupId);
                response = await fetch('/api/groups.php', {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
            } else {
                response = await fetch('/api/groups.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(data)
                });
            }

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                closeGroupModal();
                loadGroups();
                loadStats();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Error de conexión');
            console.error('Error:', error);
        }
    });

    window.editGroup = function(groupId) {
        openGroupModal(groupId);
    };

    window.deleteGroup = async function(groupId) {
        if (!confirm('¿Estás seguro de eliminar este grupo?')) {
            return;
        }

        try {
            const response = await fetch('/api/groups.php', {
                method: 'DELETE',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: groupId })
            });

            const result = await response.json();

            if (result.success) {
                alert(result.message);
                loadGroups();
                loadStats();
            } else {
                alert(result.message);
            }
        } catch (error) {
            alert('Error de conexión');
            console.error('Error:', error);
        }
    };

    // ========== CONFIGURACIÓN ==========

    async function loadSettings() {
        try {
            const response = await fetch('/api/settings.php');
            const data = await response.json();

            if (data.success) {
                displaySettings(data.settings);
            }
        } catch (error) {
            console.error('Error loading settings:', error);
        }
    }

    function displaySettings(settingsList) {
        const container = document.getElementById('settingsForm');

        container.innerHTML = `
            <form id="settingsUpdateForm">
                ${settingsList.map(setting => `
                    <div class="form-group">
                        <label for="setting_${setting.setting_key}">
                            <strong>${formatSettingKey(setting.setting_key)}</strong>
                            ${setting.description ? `<br><small style="color: #666;">${setting.description}</small>` : ''}
                        </label>
                        ${setting.setting_key === 'blocked_extensions' ? 
                            `<textarea id="setting_${setting.setting_key}" rows="3" style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px;">${setting.setting_value}</textarea>` :
                            `<input type="text" id="setting_${setting.setting_key}" value="${setting.setting_value}" style="width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px;">`
                        }
                    </div>
                `).join('')}
                <button type="submit" class="btn btn-primary">Guardar Configuración</button>
            </form>
        `;

        document.getElementById('settingsUpdateForm').addEventListener('submit', async (e) => {
            e.preventDefault();

            for (const setting of settingsList) {
                const value = document.getElementById(`setting_${setting.setting_key}`).value;

                try {
                    await fetch('/api/settings.php', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            key: setting.setting_key,
                            value: value
                        })
                    });
                } catch (error) {
                    console.error('Error updating setting:', error);
                }
            }

            alert('Configuración actualizada exitosamente');
            loadSettings();
        });
    }

    function formatSettingKey(key) {
        return key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
    }

    // ========== UTILIDADES ==========

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
});