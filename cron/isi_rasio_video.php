<?php
declare(strict_types=1);

// Mengisi rasio video yang masih kosong, untuk akun lama atau yang dulu gagal terbaca.
// Aman dijalankan berulang: php cron/isi_rasio_video.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/aplikasi.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/video.php';

$diisi = 0;
$gagal = 0;
$simpan = $pdo->prepare('UPDATE akun SET rasio_video = ? WHERE id = ?');

foreach ($pdo->query('SELECT id, kode, tautan_video FROM akun WHERE rasio_video IS NULL ORDER BY id')->fetchAll() as $akun) {
    $rasio = baca_rasio_video($akun['tautan_video']);

    if ($rasio === null) {
        $gagal++;
        fwrite(STDERR, "{$akun['kode']}: rasio video tidak terbaca.\n");
        continue;
    }

    $simpan->execute([$rasio, $akun['id']]);
    $diisi++;
}

echo "diisi={$diisi} gagal={$gagal}\n";
exit($gagal === 0 ? 0 : 1);
