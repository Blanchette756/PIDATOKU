import { endpointLupaPassword, panggilApi } from './arsip.js';

const elemen = {
    form: document.getElementById('form-lupa'),
    email: document.getElementById('email'),
    pesanError: document.getElementById('error-email'),
    tombol: document.getElementById('tombol-kirim'),
    notifikasi: document.getElementById('notifikasi')
};

const state = { sedangMengirim: false };

function tampilkanNotifikasi(pesan, jenis) {
    elemen.notifikasi.textContent = pesan;
    elemen.notifikasi.className = `notice notice-${jenis}`;
    elemen.notifikasi.hidden = false;
}

function tandaiErrorEmail(pesan) {
    elemen.email.setAttribute('aria-invalid', 'true');
    elemen.pesanError.textContent = pesan;
    elemen.email.focus();
}

function bersihkanError() {
    elemen.email.removeAttribute('aria-invalid');
    elemen.pesanError.textContent = '';
    elemen.notifikasi.hidden = true;
}

async function kirimPermintaan(peristiwa) {
    peristiwa.preventDefault();
    if (state.sedangMengirim) return;

    bersihkanError();

    const email = elemen.email.value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        tandaiErrorEmail('Email wajib diisi dengan format yang valid');
        return;
    }

    state.sedangMengirim = true;
    elemen.tombol.disabled = true;
    elemen.tombol.textContent = 'Mengirim...';

    try {
        const hasil = await panggilApi(endpointLupaPassword, { method: 'POST', body: JSON.stringify({ email }) });
        elemen.form.reset();
        tampilkanNotifikasi(hasil.pesan, 'sukses');
    } catch (error) {
        if (error.aturan.email) {
            tandaiErrorEmail(error.aturan.email);
        } else {
            tampilkanNotifikasi(error.message, 'error');
        }
    } finally {
        state.sedangMengirim = false;
        elemen.tombol.disabled = false;
        elemen.tombol.textContent = 'Kirim Tautan Reset';
    }
}

elemen.form.addEventListener('submit', kirimPermintaan);
elemen.email.addEventListener('input', () => {
    elemen.email.removeAttribute('aria-invalid');
    elemen.pesanError.textContent = '';
});
