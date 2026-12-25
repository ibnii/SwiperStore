<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../config/koneksi.php';

$email = strtolower(trim((string) ($argv[1] ?? '')));
$sandi = (string) ($argv[2] ?? '');

if ($sandi === '') {
    fwrite(STDOUT, 'Kata sandi admin: ');
    $sembunyikan = stream_isatty(STDIN);

    if ($sembunyikan) {
        shell_exec('stty -echo');
    }

    $sandi = trim((string) fgets(STDIN));

    if ($sembunyikan) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Email tidak valid.\n");
    exit(1);
}

if (mb_strlen($sandi) < 12) {
    fwrite(STDERR, "Kata sandi minimal 12 karakter.\n");
    exit(1);
}

$hash = password_hash($sandi, PASSWORD_ARGON2ID);

// Sesi lama ikut dihapus, supaya kata sandi yang bocor tidak bisa terus dipakai setelah diganti.
$pdo->beginTransaction();
$stmt = $pdo->prepare(
    'INSERT INTO admin (email, hash_kata_sandi)
     VALUES (?, ?)
     ON CONFLICT (email) DO UPDATE SET hash_kata_sandi = EXCLUDED.hash_kata_sandi
     RETURNING id',
);
$stmt->execute([$email, $hash]);
$pdo->prepare('DELETE FROM sesi_admin WHERE id_admin = ?')->execute([$stmt->fetchColumn()]);
// Kunci login ikut dibuka, supaya kata sandi baru langsung bisa dipakai.
$pdo->prepare('DELETE FROM percobaan_login WHERE email = ?')->execute([$email]);
$pdo->commit();

fwrite(STDOUT, "Admin {$email} siap dipakai.\n");
