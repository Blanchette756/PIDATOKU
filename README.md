# PIDATOKU 🇮🇩

Platform pemantauan sentimen pasar finansial (IHSG dan kurs IDR/USD) terhadap pidato kenegaraan Presiden RI. Proyek semester individu Pemrograman Web, Teknik Komputer, Universitas Borneo Tarakan.

* **Deployment Production:** [https://pidatoku.my.id](https://pidatoku.my.id)
* **Fallback Lokal:** `http://localhost/pidatoku/` (Laragon 5 + PHP 8.4)

## 1. Masalah & Pengguna Sasaran
* **Masalah:** Sulitnya membandingkan momen pidato kenegaraan dengan pergerakan IHSG dan nilai tukar IDR/USD secara ringkas dalam satu tempat.
* **Pengguna Sasaran:**
  * **Publik / Pengamat Pasar:** Menonton siaran/rekaman pidato, memantau grafik IHSG & kurs, menelusuri arsip berdasarkan kategori/tahun, serta mengirim masukan.
  * **Admin:** Mengelola data arsip pidato (CRUD & sinkronisasi YouTube) melalui halaman kelola terproteksi sesi.

## 2. Fitur Utama & Arsitektur
* **Frontend:** HTML5 semantik, CSS3 responsif, JavaScript ES6 modular (`js/*.js`) dengan proteksi DOM (`textContent`).
* **Backend:** REST API PHP (`declare(strict_types=1);`, PHP 8.4 / 8.3), PDO MySQL, dan `vlucas/phpdotenv`.
* **Integrasi Eksternal:** YouTube Data API v3 (Channel Sekretariat Presiden), Google Sheets CSV (IHSG), dan Frankfurter ECB (Kurs IDR/USD).
* **Halaman:** `index.html` (Beranda), `arsip.html` (Arsip & Filter Kategori), `login.html`, `lupa-password.html`, `reset-password.html`, `kelola-arsip.html` (Admin).

## 3. Instalasi & Konfigurasi Lokal (Laragon 5 + PHP 8.4)
1. Pastikan proyek berada di `C:\laragon\www\pidatoku` dan nyalakan **Apache** + **MySQL** di Laragon 5 (PHP 8.4).
2. Pasang dependensi Composer:
   ```bash
   composer install
   ```
3. Salin `.env.example` menjadi `.env`:
   ```bash
   copy .env.example .env
   ```
4. Lengkapi variabel di `.env`: `APP_URL`, `API_KEY` (YouTube Data API v3), `YOUTUBE_CHANNEL_ID`, `GOOGLE_SHEET_IHSG_CSV`, serta `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`.
5. Buat database `pidatoku`, lalu import file SQL secara berurutan:
   ```bash
   mysql -u root pidatoku < database/schema.sql
   mysql -u root pidatoku < database/data.sql
   mysql -u root pidatoku < database/kategori.sql
   ```
6. Buat akun admin melalui CLI (tidak menyimpan kredensial mentah di repo):
   ```bash
   php database/seed-admin.php "Admin Pidatoku" admin@pidatoku.my.id PasswordKuat123
   ```
7. Akses `http://localhost/pidatoku/` dan cek kesehatan API di `http://localhost/pidatoku/api/health.php`.

## 4. Dokumentasi REST API

| Method | Endpoint | Tujuan | Auth / Role | Request | Response | Status Code |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| `GET` | `/api/index.php` | Info dasar & daftar endpoint API | Publik | - | JSON info aplikasi | `200`, `405` |
| `GET` | `/api/health.php` | Cek status server & koneksi MySQL | Publik | - | JSON status PHP & DB | `200`, `405`, `503` |
| `GET` | `/api/live-stream.php` | Ambil siaran langsung / rekaman terbaru | Publik | - | JSON metadata video | `200`, `405` |
| `POST` | `/api/live-stream.php` | Simpan catatan sentimen publik | Publik | JSON catatan | JSON konfirmasi | `201`, `400`, `422`, `405` |
| `GET` | `/api/ihsg.php` | Riwayat grafik IHSG (120 hari) | Publik | - | JSON titik riwayat IHSG | `200`, `405`, `502` |
| `GET` | `/api/pasar.php` | Data IHSG & kurs di sekitar tanggal pidato | Publik | Query `?tanggal=YYYY-MM-DD` | JSON pasar & sumber | `200`, `400`, `405`, `500` |
| `GET` | `/api/pidato.php` | Daftar arsip (cari, filter, pagination) / detail | Publik | Query `q`, `tahun`, `kategori`, `urutan`, `halaman`, `id` | JSON daftar/detail pidato | `200`, `400`, `404`, `500` |
| `POST` | `/api/pidato.php` | Tambah arsip pidato baru | Admin (Sesi) | JSON `tautan_video`, `kategori` | JSON data tersimpan | `201`, `400`, `401`, `409`, `422` |
| `PATCH` | `/api/pidato.php?id={id}` | Perbarui data pidato | Admin (Sesi) | JSON field yang diubah | JSON data terbaru | `200`, `400`, `401`, `404`, `422` |
| `DELETE` | `/api/pidato.php?id={id}` | Hapus arsip pidato | Admin (Sesi) | Query `?id={id}` | JSON pesan sukses | `200`, `400`, `401`, `404` |
| `POST` | `/api/sinkron.php` | Sinkronisasi arsip terbaru dari YouTube | Admin (Sesi) | - | JSON ringkasan sinkron | `200`, `401`, `405`, `502`, `503` |
| `POST` | `/api/masukan.php` | Kirim masukan pengguna | Publik | JSON `nama`, `email`, `pesan` | JSON status tersimpan | `201`, `400`, `422`, `405` |
| `POST` | `/api/login.php` | Autentikasi admin + rate limit | Publik | JSON `email`, `password` | JSON profil admin & cookie sesi | `200`, `400`, `401`, `422`, `429` |
| `GET` | `/api/saya.php` | Cek sesi admin aktif | Admin (Sesi) | - | JSON profil admin | `200`, `401`, `405` |
| `POST` | `/api/logout.php` | Akhiri sesi admin | Admin (Sesi) | - | JSON pesan logout | `200`, `405` |
| `POST` | `/api/lupa-password.php` | Kirim tautan reset password (anti-enumerasi) | Publik | JSON `email` | JSON pesan generik | `200`, `400`, `422`, `502`, `503` |
| `POST` | `/api/reset-password.php` | Ganti password dengan token sekali pakai | Publik | JSON `token`, `password`, `konfirmasi_password` | JSON konfirmasi | `200`, `400`, `422`, `500` |

## 5. User Guide Singkat
* **Pengguna Publik:**
  1. Buka `https://pidatoku.my.id` (atau `http://localhost/pidatoku/`) untuk menonton siaran/rekaman pidato dan memantau grafik IHSG & kurs IDR/USD.
  2. Buka `arsip.html` untuk mencari pidato, memfilter berdasarkan tahun/kategori, dan melihat data pasar di sekitar tanggal pidato.
  3. Gunakan form masukan di beranda untuk mengirim umpan balik.
* **Admin:**
  1. Masuk melalui `login.html` (jika lupa kata sandi, gunakan `lupa-password.html` untuk menerima tautan reset ke `reset-password.html`).
  2. Kelola data arsip pidato (tambah, ubah, hapus, dan sinkronisasi YouTube) di `kelola-arsip.html`.

## 6. Keamanan, Pengujian (Before–After) & Deployment
* **Keamanan:** Prepared statements PDO di seluruh query, `password_hash`/`password_verify`, session cookie `HttpOnly` + `SameSite=Lax` + idle timeout 30 menit, rate-limit login (`percobaan_login`), token reset SHA-256 sekali pakai (kedaluwarsa 30 menit) dengan respons anti-enumerasi, `display_errors = 0`, serta blokir folder sensitif & file `.sql` di `.htaccess`.
* **Security & Testing Evidence (Before–After):**

| Aspek | Before | After |
| :--- | :--- | :--- |
| Proteksi `.sql` | `.htaccess` hanya memblokir folder `database/` | Ditambah `RewriteRule \.sql$ - [F,L]` agar seluruh file `.sql` diblokir eksplisit (`403 Forbidden`) |
| Dokumentasi API | `README.md` baru mencatat 4 endpoint awal | 13 endpoint aktual terdokumentasi lengkap dengan method, auth, request/response, & status code |
| Keamanan Auth & Reset | Diperiksa saat *code review* | Terverifikasi anti-enumerasi (`lupa-password.php`), token SHA-256 sekali pakai, & `wajibAdmin()` di endpoint tulis |
| Uji Regresi & Audit | Uji parsial per modul | Endpoint mengembalikan JSON terstruktur (`200`/`400`/`401`/`405`/`422`), aktif di `https://pidatoku.my.id` & Laragon lokal |

* **Fallback Demo Lokal:** Jika koneksi eksternal/production terganggu saat demo, jalankan Laragon 5 + import `database/schema.sql`, `database/data.sql`, dan `database/kategori.sql` lalu akses `http://localhost/pidatoku/`.

## 7. Kontributor & AI Usage Disclosure
* **Kontributor:** Rizky Rahmad Dani (NPM: `2440304001`) — Program Studi Teknik Komputer, Universitas Borneo Tarakan.
* **AI Usage Disclosure:** Seluruh kode aplikasi ditulis dan dikelola oleh mahasiswa. AI hanya digunakan sebagai alat bantu validasi dan perapihan dokumentasi; rincian tercatat di [AI_USAGE_LOG.md](AI_USAGE_LOG.md).
* **Sumber Aset & Data:** YouTube Sekretariat Presiden, Google Finance (IHSG), dan Frankfurter ECB (Kurs IDR/USD).
