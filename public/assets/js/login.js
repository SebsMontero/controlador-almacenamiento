document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('loginForm');
    const errorMessage = document.getElementById('errorMessage');
    const loginBtn = document.getElementById('loginBtn');

    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        
        // Deshabilitar botón
        loginBtn.disabled = true;
        loginBtn.textContent = 'Iniciando sesión...';
        errorMessage.style.display = 'none';

        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;

        try {
            const response = await fetch('/api/auth-login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ email, password })
            });

            const data = await response.json();

            if (data.success) {
                // Redireccionar según el rol
                if (data.user.role === 'admin') {
                    window.location.href = '/admin.php';
                } else {
                    window.location.href = '/dashboard.php';
                }
            } else {
                showError(data.message || 'Error al iniciar sesión');
            }
        } catch (error) {
            showError('Error de conexión. Por favor, intenta nuevamente.');
            console.error('Error:', error);
        } finally {
            loginBtn.disabled = false;
            loginBtn.textContent = 'Iniciar Sesión';
        }
    });

    function showError(message) {
        errorMessage.textContent = message;
        errorMessage.style.display = 'block';
    }
});