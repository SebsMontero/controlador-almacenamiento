document.addEventListener('DOMContentLoaded', () => {
    const uploadForm = document.getElementById('uploadForm');
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadMessage = document.getElementById('uploadMessage');
    const fileInput = document.getElementById('fileInput');

    // Cargar información inicial
    loadFiles();

    // Manejar subida de archivos
    uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const file = fileInput.files[0];
        if (!file) {
            showMessage('Por favor selecciona un archivo', 'error');
            return;
        }

        uploadBtn.disabled = true;
        uploadBtn.textContent = 'Subiendo...';
        uploadMessage.style.display = 'none';

        const formData = new FormData();
        formData.append('file', file);

        try {
            const response = await fetch('/api/upload.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                showMessage(data.message, 'success');
                fileInput.value = '';
                loadFiles(); // Recargar lista
            } else {
                showMessage(data.message, 'error');
            }
        } catch (error) {
            showMessage('Error de conexión. Intenta nuevamente.', 'error');
            console.error('Error:', error);
        } finally {
            uploadBtn.disabled = false;
            uploadBtn.textContent = 'Subir Archivo';
        }
    });

    async function loadFiles() {
        try {
            const response = await fetch('/api/files.php');
            const data = await response.json();

            if (data.success) {
                displayQuotaInfo(data.quota);
                displayFiles(data.files);
            }
        } catch (error) {
            console.error('Error loading files:', error);
        }
    }

    function displayQuotaInfo(quota) {
        const quotaInfo = document.getElementById('quotaInfo');
        
        // Convertir bytes a MB para el display
        const usageMB = (quota.used_bytes / (1024 * 1024)).toFixed(2);
        const availableMB = (quota.available_bytes / (1024 * 1024)).toFixed(2);
        const percentage = Math.min(100, quota.usage_percentage);
        
        let colorClass = 'quota-bar-fill';
        if (percentage > 90) {
            colorClass += ' danger';
        } else if (percentage > 70) {
            colorClass += ' warning';
        }

        quotaInfo.innerHTML = `
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <span><strong>Uso:</strong> ${usageMB} MB de ${quota.quota_mb} MB</span>
                <span><strong>${percentage.toFixed(1)}%</strong></span>
            </div>
            <div class="quota-bar">
                <div class="${colorClass}" style="width: ${percentage}%"></div>
            </div>
            <p style="margin-top: 8px; font-size: 13px; color: #666;">
                <strong>Disponible:</strong> ${availableMB} MB | 
                <strong>Espacio usado:</strong> ${quota.used_formatted} | 
                <strong>Total:</strong> ${quota.total_formatted}
            </p>
        `;
    }

    function displayFiles(files) {
        const filesList = document.getElementById('filesList');

        if (files.length === 0) {
            filesList.innerHTML = '<p style="text-align: center; color: #999;">No has subido archivos aún</p>';
            return;
        }

        const table = `
            <table>
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Tamaño</th>
                        <th>Fecha</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    ${files.map(file => `
                        <tr>
                            <td>${escapeHtml(file.original_filename)}</td>
                            <td>${file.size_formatted}</td>
                            <td>${formatDate(file.uploaded_at)}</td>
                            <td>
                                <button class="btn btn-danger btn-sm" onclick="deleteFile(${file.id})">
                                    Eliminar
                                </button>
                            </td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;

        filesList.innerHTML = table;
    }

    function showMessage(message, type) {
        uploadMessage.textContent = message;
        uploadMessage.className = type === 'success' ? 'success-message' : 'error-message';
        uploadMessage.style.display = 'block';

        if (type === 'success') {
            setTimeout(() => {
                uploadMessage.style.display = 'none';
            }, 5000);
        }
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString('es-ES', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Función global para eliminar archivos
    window.deleteFile = async function(fileId) {
        if (!confirm('¿Estás seguro de eliminar este archivo?')) {
            return;
        }

        try {
            const response = await fetch('/api/delete-file.php', {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ file_id: fileId })
            });

            const data = await response.json();

            if (data.success) {
                loadFiles(); // Recargar lista
            } else {
                alert(data.message || 'Error al eliminar el archivo');
            }
        } catch (error) {
            alert('Error de conexión');
            console.error('Error:', error);
        }
    };
});