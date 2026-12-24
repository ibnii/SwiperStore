<?php
declare(strict_types=1);

// Melengkapi salinan kecil dan pratinjau link untuk foto yang diunggah sebelum fitur ini ada,
// atau setelah memulihkan backup. Aman dijalankan berulang: php cron/buat_turunan.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/aplikasi.php';
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/media.php';

$dibuat = 0;
$gagal = 0;

foreach ($pdo->query('SELECT kode, jalur_gambar FROM akun ORDER BY id') as ['kode' => $kode, 'jalur_gambar' => $jalur]) {
    if (path_gambar_absolut(jalur_kecil($jalur)) !== null && path_gambar_absolut(jalur_bagikan($jalur)) !== null) {
        continue;
    }

    $path = path_gambar_absolut($jalur);
    $gambar = $path === null ? false : imagecreatefromwebp($path);

    if ($gambar !== false && buat_turunan($gambar, $path)) {
        $dibuat++;
        continue;
    }

    $gagal++;
    fwrite(STDERR, "{$kode}: salinan gambar gagal dibuat.\n");
}

echo "dibuat={$dibuat} gagal={$gagal}\n";
exit($gagal === 0 ? 0 : 1);
