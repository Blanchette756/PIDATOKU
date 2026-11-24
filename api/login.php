<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/sesi.php';

const HASH_PALSU = '$2y$12$LgszvZTpbzWap7xwe5040OmYZp5R/ESKSiJf4qfL02aeT2hRM/FFO';
const BATAS_LOGIN_GAGAL = 5;
const JENDELA_LOGIN_GAGAL_DETIK = 900;

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($method !== 'POST') {
    header('Allow: POST, OPTIONS');
    kirimError(405, 'Method tidak diizinkan. Gunakan POST.');
}

try {
    $input = json_decode((string) file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    kirimError(400, 'Format JSON tidak valid');
}

if (!is_array($input)) {
    kirimError(400, 'Body JSON harus berupa object');
}

$email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
$password = is_string($input['password'] ?? null) ? $input['password'] : '';
$errors = [];

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
    $errors['email'] = 'Wajib diisi dengan format email yang valid';
}
if ($password === '' || mb_strlen($password) > 255) {
    $errors['password'] = 'Wajib diisi, maksimal 255 karakter';
}

if ($errors !== []) {
    kirimError(422, 'Data tidak valid', $errors);
}

$alamatIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'tidak-diketahui');

try {
    $dataAdmin = dataAdmin();
    $sisaBlokir = $dataAdmin->sisaBlokirLogin($alamatIp, $email, BATAS_LOGIN_GAGAL, JENDELA_LOGIN_GAGAL_DETIK);
} catch (Throwable $e) {
    catatError($e, 'cek percobaan login');
    kirimError(500, 'Gagal memproses login');
}

if ($sisaBlokir > 0) {
    error_log(sprintf('[pidatoku] login diblokir: ip %s, email %s, sisa %d detik', $alamatIp, $email, $sisaBlokir));
    header('Retry-After: ' . $sisaBlokir);
    kirimError(429, 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . (int) ceil($sisaBlokir / 60) . ' menit');
}

try {
    $admin = $dataAdmin->cariDariEmail($email);
} catch (Throwable $e) {
    catatError($e, 'cari admin');
    kirimError(500, 'Gagal memproses login');
}

$passwordCocok = password_verify($password, $admin['password_hash'] ?? HASH_PALSU);

if ($admin === null || !$passwordCocok) {
    try {
        $dataAdmin->catatLoginGagal($alamatIp, $email);
    } catch (Throwable $e) {
        catatError($e, 'catat login gagal');
    }
    error_log(sprintf('[pidatoku] login gagal: ip %s, email %s', $alamatIp, $email));
    kirimError(401, 'Email atau password salah');
}

try {
    $dataAdmin->hapusLoginGagal($alamatIp, $email);
} catch (Throwable $e) {
    catatError($e, 'hapus catatan login gagal');
}

masukkanAdmin($admin);

kirimJson(200, [
    'status' => 'success',
    'pesan' => 'Login berhasil',
    'data' => [
        'id' => (int) $admin['id'],
        'nama' => $admin['nama'],
        'email' => $admin['email']
    ]
]);
