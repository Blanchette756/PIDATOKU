<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/../config/sesi.php';
require_once __DIR__ . '/../data/DataMasukan.php';

const DAFTAR_KATEGORI_MASUKAN = ['fitur', 'bug', 'kerjasama'];

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

function ambilAngkaMasukan(string $nama, int $bawaan, int $minimal, int $maksimal): int
{
    if (!isset($_GET[$nama]) || $_GET[$nama] === '') {
        return $bawaan;
    }

    $nilai = filter_var($_GET[$nama], FILTER_VALIDATE_INT, ['options' => ['min_range' => $minimal, 'max_range' => $maksimal]]);
    if ($nilai === false) {
        kirimError(400, 'Parameter tidak valid', [$nama => "Harus bilangan bulat {$minimal} sampai {$maksimal}"]);
    }
    return $nilai;
}

if ($method === 'GET') {
    header('Cache-Control: no-store');
    wajibAdmin();

    $kategori = trim((string) ($_GET['kategori'] ?? ''));
    if ($kategori !== '' && !in_array($kategori, DAFTAR_KATEGORI_MASUKAN, true)) {
        kirimError(400, 'Parameter tidak valid', ['kategori' => 'Pilih salah satu: ' . implode(', ', DAFTAR_KATEGORI_MASUKAN)]);
    }

    $halaman = ambilAngkaMasukan('halaman', 1, 1, 100000);
    $perHalaman = ambilAngkaMasukan('per_halaman', 10, 1, 50);

    try {
        $hasil = (new DataMasukan(db()))->daftar($halaman, $perHalaman, $kategori === '' ? null : $kategori);
    } catch (Throwable $e) {
        catatError($e, 'daftar masukan');
        kirimError(500, 'Gagal mengambil data masukan');
    }

    kirimJson(200, [
        'status' => 'success',
        'pesan' => 'Data masukan berhasil diambil',
        'halaman' => [
            'sekarang' => $halaman,
            'per_halaman' => $perHalaman,
            'total_data' => $hasil['total'],
            'total_halaman' => (int) ceil($hasil['total'] / $perHalaman)
        ],
        'data' => $hasil['data']
    ]);
}

if ($method !== 'POST') {
    header('Allow: GET, POST, OPTIONS');
    kirimError(405, 'Method tidak diizinkan. Gunakan GET atau POST.');
}

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    kirimError(400, 'Format JSON tidak valid');
}

if (!is_array($input)) {
    kirimError(400, 'Body JSON harus berupa object');
}

$namaLengkap = trim((string) ($input['nama_lengkap'] ?? ''));
$email = strtolower(trim((string) ($input['email'] ?? '')));
$kategori = trim((string) ($input['kategori'] ?? ''));
$detailPesan = trim((string) ($input['detail_pesan'] ?? ''));

$errors = [];

if (mb_strlen($namaLengkap) < 3 || mb_strlen($namaLengkap) > 100) {
    $errors['nama_lengkap'] = 'Wajib diisi, 3 sampai 100 karakter';
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
    $errors['email'] = 'Wajib diisi dengan format email yang valid';
}
if (!in_array($kategori, DAFTAR_KATEGORI_MASUKAN, true)) {
    $errors['kategori'] = 'Pilih salah satu: ' . implode(', ', DAFTAR_KATEGORI_MASUKAN);
}
if (mb_strlen($detailPesan) < 10) {
    $errors['detail_pesan'] = 'Wajib diisi, minimal 10 karakter';
}

if ($errors !== []) {
    kirimError(422, 'Data tidak valid', $errors);
}

try {
    $dataMasukan = new DataMasukan(db());
    $idBaru = $dataMasukan->simpan($namaLengkap, $email, $kategori, $detailPesan);
} catch (Throwable $e) {
    catatError($e, 'simpan masukan');
    kirimError(500, 'Gagal menyimpan masukan');
}

kirimJson(201, [
    'status' => 'success',
    'pesan' => 'Masukan berhasil disimpan',
    'data' => [
        'id' => $idBaru,
        'nama_lengkap' => $namaLengkap,
        'email' => $email,
        'kategori' => $kategori,
        'detail_pesan' => $detailPesan
    ]
]);
