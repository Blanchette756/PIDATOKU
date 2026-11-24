<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/layanan.php';

const MASA_BERLAKU_RESET_DETIK = 1800;
const JEDA_KIRIM_RESET_DETIK = 60;
const PESAN_LUPA_PASSWORD = 'Jika email terdaftar sebagai admin, tautan reset password sudah dikirim. Periksa kotak masuk email Anda.';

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

if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190) {
    kirimError(422, 'Data tidak valid', ['email' => 'Wajib diisi dengan format email yang valid']);
}

$alamatAplikasi = rtrim(trim((string) ($_ENV['APP_URL'] ?? '')), '/');
if (filter_var($alamatAplikasi, FILTER_VALIDATE_URL) === false) {
    kirimError(503, 'APP_URL belum diatur di file .env');
}

$alamatIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'tidak-diketahui');

try {
    $dataAdmin = dataAdmin();
    $admin = $dataAdmin->cariDariEmail($email);

    if ($admin === null) {
        error_log(sprintf('[pidatoku] lupa password untuk email tidak terdaftar: ip %s, email %s', $alamatIp, $email));
        kirimJson(200, ['status' => 'success', 'pesan' => PESAN_LUPA_PASSWORD]);
    }

    if ($dataAdmin->resetBaruDiminta((int) $admin['id'], JEDA_KIRIM_RESET_DETIK)) {
        kirimJson(200, ['status' => 'success', 'pesan' => PESAN_LUPA_PASSWORD]);
    }

    $token = bin2hex(random_bytes(32));
    $dataAdmin->simpanTokenReset((int) $admin['id'], hash('sha256', $token), MASA_BERLAKU_RESET_DETIK);
} catch (Throwable $e) {
    catatError($e, 'buat token reset password');
    kirimError(500, 'Gagal memproses permintaan reset password');
}

$tautan = $alamatAplikasi . '/reset-password.html#token=' . $token;
$menit = intdiv(MASA_BERLAKU_RESET_DETIK, 60);
$isiEmail = "Halo {$admin['nama']},\r\n\r\n"
    . "Ada permintaan untuk mengatur ulang password admin Pidatoku.\r\n"
    . "Buka tautan berikut untuk membuat password baru (berlaku {$menit} menit dan hanya bisa dipakai sekali):\r\n\r\n"
    . "{$tautan}\r\n\r\n"
    . "Jika Anda tidak meminta reset password, abaikan email ini. Password Anda tidak akan berubah.\r\n\r\n"
    . "Pidatoku";

$terkirim = mail(
    $admin['email'],
    'Reset Password Admin Pidatoku',
    $isiEmail,
    [
        'From' => 'Pidatoku <no-reply@pidatoku.local>',
        'Content-Type' => 'text/plain; charset=utf-8'
    ]
);

if (!$terkirim) {
    error_log(sprintf('[pidatoku] email reset password gagal dikirim ke %s', $admin['email']));
    kirimError(502, 'Email reset password gagal dikirim, coba lagi nanti');
}

error_log(sprintf('[pidatoku] tautan reset password dikirim: ip %s, admin %d', $alamatIp, (int) $admin['id']));

kirimJson(200, ['status' => 'success', 'pesan' => PESAN_LUPA_PASSWORD]);
