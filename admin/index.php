<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_daftar.php';

$admin = wajib_admin();
$filter = filter_admin();
$hasil = daftar_akun_admin($pdo, $filter);
$panel_daftar = true;

// Di layar lebar, akun teratas langsung terbuka di panel kanan.
$akun = $hasil['items'][0] ?? null;
$id_terpilih = $akun['id'] ?? null;
$judul_halaman = 'Katalog Akun — Swiper Store';

require __DIR__ . '/_atas.php';

if ($akun !== null) {
    $nilai = $akun;
    $errors = [];
    require __DIR__ . '/_detail.php';
}

require __DIR__ . '/_bawah.php';
