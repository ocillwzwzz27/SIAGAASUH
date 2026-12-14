/** Toggle visibilitas kata sandi untuk tombol [data-toggle-target]. */
export function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.toggleTarget);
            const icon = button.querySelector('i');
            if (!input || !icon) return;

            const hidden = input.type === 'password';
            input.type = hidden ? 'text' : 'password';
            icon.className = hidden ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    });
}
