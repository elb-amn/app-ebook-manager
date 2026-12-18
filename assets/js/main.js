
document.addEventListener('DOMContentLoaded', () => {
    const header = document.querySelector('.site-header');
    const syncHeader = () => header?.classList.toggle('scrolled', window.scrollY > 12);
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });

    document.querySelectorAll('.stat-card strong').forEach((counter) => {
        const target = Number(counter.textContent) || 0;
        const start = performance.now();
        const tick = (now) => {
            const progress = Math.min((now - start) / 700, 1);
            counter.textContent = String(Math.round(target * (1 - Math.pow(1 - progress, 3))));
            if (progress < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    });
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
