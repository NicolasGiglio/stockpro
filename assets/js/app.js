/**
 * StockPro - comportamiento común de la interfaz.
 */
(() => {
    'use strict';

    // Menú lateral en móviles
    const toggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    toggle?.addEventListener('click', () => sidebar.classList.toggle('open'));

    // Confirmación antes de acciones destructivas
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            if (!confirm(form.dataset.confirm)) ev.preventDefault();
        });
    });

    // Cierre automático de alertas
    document.querySelectorAll('[data-autoclose]').forEach((alerta) => {
        setTimeout(() => {
            alerta.classList.add('fade');
            setTimeout(() => alerta.remove(), 400);
        }, 4000);
    });

    // Validación del lado del cliente usando la Constraint Validation API
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            let valido = true;
            form.querySelectorAll('input, select').forEach((campo) => {
                campo.classList.toggle('invalid', !campo.checkValidity());
                if (!campo.checkValidity()) valido = false;
            });
            if (!valido) {
                ev.preventDefault();
                form.querySelector('.invalid')?.focus();
            }
        });
        form.addEventListener('input', (ev) => {
            if (ev.target.classList.contains('invalid') && ev.target.checkValidity()) {
                ev.target.classList.remove('invalid');
            }
        });
    });
})();
