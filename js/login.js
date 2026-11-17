import { endpointLogin, panggilApi, ambilAdmin } from './arsip.js';

const elemen = {
    form: document.getElementById('form-login'),
    email: document.getElementById('email'),
    password: document.getElementById('password'),
    tombol: document.getElementById('tombol-masuk'),
    notifikasi: document.getElementById('notifikasi')
};

const state = { sedangMasuk: false };

function tampilkanNotifikasi(pesan, jenis = 'error') {
    elemen.notifikasi.textContent = pesan;
    elemen.notifikasi.className = `notice notice-${jenis}`;
    elemen.notifikasi.hidden = false;
}

function tandaiError(namaField, pesan) {
    const input = document.getElementById(namaField);
    const wadahPesan = document.getElementById(`error-${namaField}`);
    if (!input || !wadahPesan) return false;

    input.setAttribute('aria-invalid', 'true');
    wadahPesan.textContent = pesan;
    return true;
}

function bersihkanError() {
    elemen.form.querySelectorAll('[aria-invalid="true"]').forEach(input => input.removeAttribute('aria-invalid'));
    elemen.form.querySelectorAll('.field-error').forEach(wadah => { wadah.textContent = ''; });
    elemen.notifikasi.hidden = true;
}

function validasiForm() {
    const errors = {};

    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(elemen.email.value.trim())) {
        errors.email = 'Email wajib diisi dengan format yang valid';
    }
    if (elemen.password.value === '') {
        errors.password = 'Password wajib diisi';
    }

    return errors;
}

async function kirimLogin(peristiwa) {
    peristiwa.preventDefault();
    if (state.sedangMasuk) return;

    bersihkanError();

    const errors = validasiForm();
    if (Object.keys(errors).length > 0) {
        Object.entries(errors).forEach(([nama, pesan]) => tandaiError(nama, pesan));
        elemen.form.querySelector('[aria-invalid="true"]')?.focus();
        return;
    }

    state.sedangMasuk = true;
    elemen.tombol.disabled = true;
    elemen.tombol.textContent = 'Memeriksa...';

    try {
        await panggilApi(endpointLogin, {
            method: 'POST',
            body: JSON.stringify({ email: elemen.email.value.trim(), password: elemen.password.value })
        });
        location.replace('kelola-arsip.html');
    } catch (error) {
        const sisa = Object.entries(error.aturan).filter(([nama, pesan]) => !tandaiError(nama, pesan));
        const tambahan = sisa.map(([, pesan]) => pesan).join(' ');
        tampilkanNotifikasi(`${error.message}${tambahan ? `. ${tambahan}` : ''}`);
        elemen.password.value = '';
        elemen.password.focus();
        state.sedangMasuk = false;
        elemen.tombol.disabled = false;
        elemen.tombol.textContent = 'Masuk';
    }
}

elemen.form.addEventListener('submit', kirimLogin);
elemen.form.addEventListener('input', peristiwa => {
    if (peristiwa.target.getAttribute('aria-invalid') === 'true') {
        peristiwa.target.removeAttribute('aria-invalid');
        const wadahPesan = document.getElementById(`error-${peristiwa.target.id}`);
        if (wadahPesan) wadahPesan.textContent = '';
    }
});

if (await ambilAdmin()) {
    location.replace('kelola-arsip.html');
}
