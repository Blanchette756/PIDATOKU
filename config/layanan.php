<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

function kirimErrorServer(): void
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode([
        'code' => 500,
        'status' => 'error',
        'pesan' => 'Terjadi kesalahan pada server'
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

set_exception_handler(function (Throwable $e): void {
    catatError($e, 'error tidak tertangani');
    kirimErrorServer();
});

register_shutdown_function(function (): void {
    $galat = error_get_last();
    if ($galat !== null && in_array($galat['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        error_log(sprintf('[pidatoku] error fatal: %s di %s:%d', $galat['message'], $galat['file'], $galat['line']));
        kirimErrorServer();
    }
});

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/data/DataPidato.php';
require_once dirname(__DIR__) . '/data/DataPasar.php';
require_once dirname(__DIR__) . '/data/SumberIhsg.php';
require_once dirname(__DIR__) . '/data/SumberYoutube.php';
require_once dirname(__DIR__) . '/data/SinkronPidato.php';
require_once dirname(__DIR__) . '/data/DataAdmin.php';

date_default_timezone_set('Asia/Jakarta');

function dataAdmin(): DataAdmin
{
    return new DataAdmin(db());
}

function dataPidato(): DataPidato
{
    return new DataPidato(db());
}

function sumberYoutube(): SumberYoutube
{
    return new SumberYoutube(
        trim((string) ($_ENV['API_KEY'] ?? '')),
        trim((string) ($_ENV['YOUTUBE_CHANNEL_ID'] ?? '')) ?: 'UC_m_NBgf7ieJBHzb6vvJC5A'
    );
}

function dataPasar(): DataPasar
{
    return new DataPasar(new SumberIhsg(trim((string) ($_ENV['GOOGLE_SHEET_IHSG_CSV'] ?? ''))));
}

function sinkronPidato(): SinkronPidato
{
    return new SinkronPidato(
        dataPidato(),
        sumberYoutube(),
        dataPasar(),
        sys_get_temp_dir() . '/pidatoku-sinkron-arsip.json'
    );
}

function kirimJson(int $kode, array $isi): never
{
    http_response_code($kode);
    echo json_encode(['code' => $kode] + $isi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function kirimError(int $kode, string $pesan, array $aturan = []): never
{
    $isi = ['status' => 'error', 'pesan' => $pesan];
    if ($aturan !== []) {
        $isi['aturan'] = $aturan;
    }
    kirimJson($kode, $isi);
}

function catatError(Throwable $e, string $konteks): void
{
    error_log(sprintf('[pidatoku] %s: %s di %s:%d', $konteks, $e->getMessage(), $e->getFile(), $e->getLine()));
}
