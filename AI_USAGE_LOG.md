# AI Usage Log — PIDATOKU

* **Nama Mahasiswa:** Rizky Rahmad Dani
* **NPM:** 2440304001
* **Proyek:** Pidatoku (`https://pidatoku.my.id`)
* **Peran AI:** Alat bantu validasi teknis dan perapihan dokumentasi. Seluruh kode aplikasi, arsitektur, basis data, dan pengujian dikerjakan serta diverifikasi oleh mahasiswa.

| No | Tujuan Penggunaan AI | Prompt Ringkas | Hasil dari AI | Verifikasi Mahasiswa | Keputusan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| 1 | Memahami rincian luaran Tugas OBE Modul 15 | Meminta rangkuman syarat Modul 15 dan kesesuaiannya dengan proyek `pidatoku` | Daftar checklist luaran (RC, README, API docs, User Guide, Evidence, AI Log, Commit History) | Dicocokkan langsung dengan dokumen Modul 15 OBE | Diterima sebagai acuan pengerjaan |
| 2 | Validasi catatan *peer code review* | Memeriksa apakah temuan review teman sesuai dengan kondisi kode di `.htaccess`, `api/`, dan `js/` | Konfirmasi bagian yang sudah aman (anti-enumerasi, token SHA-256, `textContent`) dan saran blokir `\.sql$` | Dicek ulang langsung pada isi file `.htaccess`, `api/lupa-password.php`, `api/reset-password.php`, dan `js/` | Saran blokir `\.sql$` diterapkan; kode inti tetap milik mahasiswa |
| 3 | Perapihan struktur `README.md` & tabel API | Menyusun ulang dokumentasi 13 endpoint aktual ke format tabel Modul 15 | Draf tabel `Method \| Endpoint \| Tujuan \| Auth/Role \| Request \| Response \| Status Code`, User Guide, dan tabel Before–After | Dicocokkan satu per satu dengan seluruh file `api/*.php` dan diuji di Laragon / Postman | Diterima dan disimpan di `README.md` |
| 4 | Penyusunan panduan uji & verifikasi akhir | Meminta langkah verifikasi endpoint di Postman dan pengecekan *commit history* | Daftar endpoint uji (`health.php`, `pidato.php`, `login.php`) dan perintah `git log` / `git shortlog` | Dijalankan langsung oleh mahasiswa pada Laragon lokal, Postman, dan terminal Git | Diterima sebagai bukti pengujian & *commit history* |
