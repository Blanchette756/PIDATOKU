<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/data/DataAdmin.php';

[, $nama, $email, $password] = array_pad($argv, 4, '');
$email = strtolower(trim($email));

if ($nama === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($password) < 4) {
    fwrite(STDERR, "Pemakaian: php database/seed-admin.php \"Nama Admin\" email@contoh.com PasswordMinimal4\n");
    exit(1);
}

(new DataAdmin(db()))->simpan($nama, $email, password_hash($password, PASSWORD_DEFAULT));

echo "Admin {$email} tersimpan dengan password ter-hash.\n";
