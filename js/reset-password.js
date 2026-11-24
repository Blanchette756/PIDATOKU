import { endpointResetPassword, panggilApi } from './arsip.js';

const panjangMinimal = 8;

const elemen = {
    form: document.getElementById('form-reset'),
    password: document.getElementById('password'),
    konfirmasi: document.getElementById('konfirmasi_password'),
    tombol: document.getElementById('tombol-simpan'),
    notifikasi: document.getElementById('notifikasi')
};

const token = new URLSearchParams(location.hash.slice(1)).get('token') ?? '';
history.replaceState(null, '', location.pathname);

const state = { sedangMenyimpan: false };

function tampilkanNotifikasi(pesan, jenis) {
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

function nonaktifkanForm() {
    elemen.password.disabled = true;
    elemen.konfirmasi.disabled = true;
    elemen.tombol.disabled = true;
}

function validasiForm() {
    const errors = {};

    if (elemen.password.value.length < panjangMinimal) {
        errors.password = `Password baru minimal ${panjangMinimal} karakter`;
    }
    if (elemen.konfirmasi.value !== elemen.password.value) {
        errors.konfirmasi_password = 'Harus sama dengan password baru';
    }

    return errors;
}

async function simpanPassword(peristiwa) {
    peristiwa.preventDefault();
    if (state.sedangMenyimpan) return;

    bersihkanError();

    const errors = validasiForm();
    if (Object.keys(errors).length > 0) {
        Object.entries(errors).forEach(([nama, pesan]) => tandaiError(nama, pesan));
        elemen.form.querySelector('[aria-invalid="true"]')?.focus();
        return;
    }

    state.sedangMenyimpan = true;
    elemen.tombol.disabled = true;
    elemen.tombol.textContent = 'Menyimpan...';

    try {
        const hasil = await panggilApi(endpointResetPassword, {
            method: 'POST',
            body: JSON.stringify({ token, password: elemen.password.value, konfirmasi_password: elemen.konfirmasi.value })
        });
        elemen.form.reset();
        nonaktifkanForm();
        tampilkanNotifikasi(`${hasil.pesan} Mengalihkan ke halaman login...`, 'sukses');
        setTimeout(() => location.replace('login.html'), 2500);
    } catch (error) {
        const sisa = Object.entries(error.aturan).filter(([nama, pesan]) => !tandaiError(nama, pesan));
        const tambahan = sisa.map(([, pesan]) => pesan).join(' ');
        tampilkanNotifikasi(`${error.message}${tambahan ? `. ${tambahan}` : ''}`, 'error');
        if (error.status === 400) nonaktifkanForm();
        else elemen.tombol.disabled = false;
    } finally {
        state.sedangMenyimpan = false;
        elemen.tombol.textContent = 'Simpan Password';
    }
}

elemen.form.addEventListener('submit', simpanPassword);
elemen.form.addEventListener('input', peristiwa => {
    if (peristiwa.target.getAttribute('aria-invalid') === 'true') {
        peristiwa.target.removeAttribute('aria-invalid');
        const wadahPesan = document.getElementById(`error-${peristiwa.target.id}`);
        if (wadahPesan) wadahPesan.textContent = '';
    }
});

if (!/^[a-f0-9]{64}$/.test(token)) {
    nonaktifkanForm();
    tampilkanNotifikasi('Tautan reset tidak valid. Minta tautan baru lewat halaman Lupa Password.', 'error');
}
