// Detail rendering stays in app.js, shared with the administrator's croquis.
document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-security-spaces]');
    if (!root) return;
    root.addEventListener('click', (event) => {
        const selected = event.target.closest('.js-admin-space');
        if (!selected) return;
        root.querySelectorAll('.js-admin-space').forEach(button => {
            button.setAttribute('aria-pressed', String(button === selected));
        });
    });
});
