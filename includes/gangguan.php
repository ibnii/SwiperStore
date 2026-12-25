<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

/** Halaman mandiri: tidak memakai database, sesi, atau kepala halaman, karena salah satunya mungkin yang rusak. */
function tampil_gangguan(int $kode): never
{
    // Halaman yang sudah separuh terkirim tidak bisa diganti lagi.
    if (headers_sent()) {
        exit;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code($kode);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');

    if ($kode === 503) {
        header('Retry-After: 300');
    }

    $kembali = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin') ? '/admin' : '/';
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sedang ada gangguan — Swiper Store</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="<?= e(aset('img/favicon.png')) ?>" type="image/png">
    <link rel="stylesheet" href="<?= e(aset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(aset('css/katalog.css')) ?>">
</head>
<body class="area-publik">
<main class="wadah halaman-kosong">
    <h1 class="halaman-kosong__judul">Sedang ada gangguan.</h1>
    <p class="halaman-kosong__teks">Swiper Store belum bisa dibuka saat ini. Silakan coba beberapa menit lagi.</p>
    <a href="<?= $kembali ?>" class="tombol tombol--utama">Coba lagi</a>
</main>
</body>
</html>
    <?php
    exit;
}

/** Galat yang tidak ditangkap halaman: rinciannya hanya masuk log. */
function tangani_galat(Throwable $e): never
{
    error_log(sprintf('Galat tidak tertangani: %s di %s:%d', $e->getMessage(), $e->getFile(), $e->getLine()));
    tampil_gangguan(500);
}
