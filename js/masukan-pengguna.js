import {
    formatTanggal,
    buatElemen,
    tampilkanPagination,
    panggilApi,
    ambilAdmin,
    endpointLogout
} from './arsip.js';

const endpointMasukan = './api/masukan.php';
const jumlahPerHalaman = 10;
const labelKategoriMasukan = {
    fitur: 'Permintaan Integrasi Data Baru',
    bug: 'Laporan Masalah Tampilan',
    kerjasama: 'Analisis Sentimen Data'
};

const elemen = {
    utama: document.getElementById('main'),
    namaAdmin: document.getElementById('nama-admin'),
    tombolKeluar: document.getElementById('tombol-keluar'),
    formFilter: document.getElementById('form-filter-masukan'),
    filterKategori: document.getElementById('filter-kategori-masukan'),
    isiTabel: document.getElementById('isi-tabel-masukan'),
    infoJumlah: document.getElementById('info-jumlah-masukan'),
    pagination: document.getElementById('pagination-masukan')
};

const state = {
    halaman: 1,
    kategori: ''
};

function barisMasukan(masukan) {
    return buatElemen('tr', { 'data-id': masukan.id }, [
        buatElemen('td', { 'data-label': 'Tanggal' },
            buatElemen('time', { datetime: masukan.created_at.replace(' ', 'T'), teks: formatTanggal(masukan.created_at, true) })),
        buatElemen('td', { 'data-label': 'Pengirim' }, [
            buatElemen('span', { kelas: 'masukan-nama', teks: masukan.nama_lengkap }),
            buatElemen('span', { kelas: 'masukan-email', teks: masukan.email })
        ]),
        buatElemen('td', { 'data-label': 'Kategori' },
            buatElemen('span', { kelas: 'speech-badge', teks: labelKategoriMasukan[masukan.kategori] ?? masukan.kategori })),
        buatElemen('td', { 'data-label': 'Pesan', kelas: 'kolom-pesan', teks: masukan.detail_pesan })
    ]);
}

async function muatMasukan() {
    const parameter = new URLSearchParams({ halaman: state.halaman, per_halaman: jumlahPerHalaman });
    if (state.kategori) parameter.set('kategori', state.kategori);

    elemen.isiTabel.setAttribute('aria-busy', 'true');

    try {
        const hasil = await panggilApi(`${endpointMasukan}?${parameter}`);
        const { total_data: totalData, total_halaman: totalHalaman } = hasil.halaman;

        const awal = totalData === 0 ? 0 : (state.halaman - 1) * jumlahPerHalaman + 1;
        const akhir = Math.min(state.halaman * jumlahPerHalaman, totalData);
        elemen.infoJumlah.textContent = `Menampilkan ${awal}–${akhir} dari ${totalData} masukan`;

        elemen.isiTabel.replaceChildren(...(hasil.data.length > 0
            ? hasil.data.map(barisMasukan)
            : [buatElemen('tr', {}, buatElemen('td', { colspan: 4, kelas: 'tabel-kosong', teks: 'Belum ada masukan pengguna.' }))]));

        tampilkanPagination(elemen.pagination, state.halaman, totalHalaman, halaman => {
            state.halaman = halaman;
            muatMasukan();
        });
    } catch (error) {
        if (error.status === 401) {
            location.replace('login.html');
            return;
        }
        elemen.isiTabel.replaceChildren(buatElemen('tr', {},
            buatElemen('td', { colspan: 4, kelas: 'tabel-kosong', teks: `Gagal memuat masukan: ${error.message}` })));
        elemen.infoJumlah.textContent = '';
    } finally {
        elemen.isiTabel.removeAttribute('aria-busy');
    }
}

elemen.formFilter.addEventListener('submit', peristiwa => peristiwa.preventDefault());
elemen.filterKategori.addEventListener('change', () => {
    state.kategori = elemen.filterKategori.value;
    state.halaman = 1;
    muatMasukan();
});

elemen.tombolKeluar.addEventListener('click', async () => {
    elemen.tombolKeluar.disabled = true;
    try {
        await panggilApi(endpointLogout, { method: 'POST' });
    } finally {
        location.replace('login.html');
    }
});

const admin = await ambilAdmin();

if (admin === null) {
    location.replace('login.html');
} else {
    elemen.namaAdmin.textContent = admin.nama;
    elemen.utama.hidden = false;
    await muatMasukan();
}
