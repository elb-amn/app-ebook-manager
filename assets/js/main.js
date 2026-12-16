
document.addEventListener('DOMContentLoaded', () => {
    // Fermeture automatique des messages après quelques secondes
    const alerts = document.querySelectorAll('.alert');

    alerts.forEach((alert) => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transition = 'opacity 0.3s ease';

            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });

    // Confirmation des actions sensibles
    const confirmElements = document.querySelectorAll('[data-confirm]');

    confirmElements.forEach((element) => {
        element.addEventListener('click', (event) => {
            const message = element.dataset.confirm;

            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Afficher ou masquer un mot de passe
    const passwordToggles = document.querySelectorAll('[data-password-toggle]');

    passwordToggles.forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const inputId = toggle.dataset.passwordToggle;
            const passwordInput = document.getElementById(inputId);

            if (!passwordInput) {
                return;
            }

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggle.textContent = 'Masquer';
            } else {
                passwordInput.type = 'password';
                toggle.textContent = 'Afficher';
            }
        });
    });

    // Marquer automatiquement le lien de navigation actif
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-links a');

    navLinks.forEach((link) => {
        const linkPath = new URL(link.href).pathname;

        if (linkPath === currentPath) {
            link.classList.add('active');
        }
    });
});