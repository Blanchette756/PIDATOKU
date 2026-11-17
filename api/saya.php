<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/sesi.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($method !== 'GET') {
    header('Allow: GET, OPTIONS');
    kirimError(405, 'Method tidak diizinkan. Gunakan GET.');
}

$admin = adminSaatIni();

if ($admin === null) {
    kirimError(401, 'Silakan login sebagai admin');
}

kirimJson(200, [
    'status' => 'success',
    'pesan' => 'Admin sedang login',
    'data' => $admin
]);
