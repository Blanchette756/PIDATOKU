<?php
declare(strict_types=1);

require_once __DIR__ . '/layanan.php';

const BATAS_DIAM_SESI_DETIK = 1800;

function mulaiSesi(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    session_name('pidatoku_sesi');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function masukkanAdmin(array $admin): void
{
    mulaiSesi();
    session_regenerate_id(true);

    $_SESSION = [
        'admin_id' => (int) $admin['id'],
        'nama' => $admin['nama'],
        'email' => $admin['email'],
        'aktif_terakhir' => time()
    ];
}

function adminSaatIni(): ?array
{
    mulaiSesi();

    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    if (time() - (int) ($_SESSION['aktif_terakhir'] ?? 0) > BATAS_DIAM_SESI_DETIK) {
        akhiriSesi();
        return null;
    }

    $_SESSION['aktif_terakhir'] = time();

    return [
        'id' => (int) $_SESSION['admin_id'],
        'nama' => $_SESSION['nama'],
        'email' => $_SESSION['email']
    ];
}

function wajibAdmin(): void
{
    if (adminSaatIni() === null) {
        kirimError(401, 'Silakan login sebagai admin');
    }

    session_write_close();
}

function akhiriSesi(): void
{
    mulaiSesi();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $parameter = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $parameter['path'],
            'domain' => $parameter['domain'],
            'secure' => (bool) $parameter['secure'],
            'httponly' => (bool) $parameter['httponly'],
            'samesite' => $parameter['samesite'] ?? 'Lax'
        ]);
    }

    session_destroy();
}
