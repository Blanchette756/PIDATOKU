<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/layanan.php';

const PANJANG_PASSWORD_MINIMAL = 8;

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

$token = is_string($input['token'] ?? null) ? trim($input['token']) : '';
$password = is_string($input['password'] ?? null) ? $input['password'] : '';
$konfirmasi = is_string($input['konfirmasi_password'] ?? null) ? $input['konfirmasi_password'] : '';
$errors = [];

if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
    kirimError(400, 'Tautan reset tidak valid atau sudah kedaluwarsa');
}

if (mb_strlen($password) < PANJANG_PASSWORD_MINIMAL || mb_strlen($password) > 255) {
    $errors['password'] = 'Wajib diisi, ' . PANJANG_PASSWORD_MINIMAL . ' sampai 255 karakter';
}
if ($konfirmasi !== $password) {
    $errors['konfirmasi_password'] = 'Harus sama dengan password baru';
}

if ($errors !== []) {
    kirimError(422, 'Data tidak valid', $errors);
}

try {
    $admin = dataAdmin()->gantiPasswordDenganToken(hash('sha256', $token), password_hash($password, PASSWORD_DEFAULT));
} catch (Throwable $e) {
    catatError($e, 'reset password');
    kirimError(500, 'Gagal mengganti password');
}

if ($admin === null) {
    kirimError(400, 'Tautan reset tidak valid atau sudah kedaluwarsa');
}

error_log(sprintf('[pidatoku] password admin %d diganti lewat tautan reset', $admin['id']));

kirimJson(200, [
    'status' => 'success',
    'pesan' => 'Password berhasil diganti. Silakan login dengan password baru.'
]);
