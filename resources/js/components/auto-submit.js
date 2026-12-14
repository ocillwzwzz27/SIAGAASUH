/**
 * Submit form otomatis saat elemen filter [data-auto-submit] berubah,
 * tanpa onchange inline di Blade.
 */
document.addEventListener('change', (event) => {
    const field = event.target;

    if (field.matches?.('[data-auto-submit]')) {
        field.form?.submit();
    }
});
