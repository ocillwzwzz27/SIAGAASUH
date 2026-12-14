import { initPasswordToggles } from '../../components/password-toggle';

/** Halaman register: toggle form mitra pengasuh & tampil/sembunyikan kata sandi. */
const roleRadios = document.querySelectorAll('input[name="role"]');
const mitraBox = document.getElementById('mitra-onboarding');
const mitraFields = mitraBox?.querySelectorAll('[data-mitra-required]') ?? [];

function syncMitraFields() {
    if (!mitraBox) return;
    const selected = document.querySelector('input[name="role"]:checked')?.value;
    const isMitra = selected === 'pengasuh';

    mitraBox.classList.toggle('is-hidden', !isMitra);

    mitraFields.forEach((el) => {
        el.required = isMitra;
        el.disabled = !isMitra;
    });
}

roleRadios.forEach((radio) => radio.addEventListener('change', syncMitraFields));
syncMitraFields();
initPasswordToggles();
