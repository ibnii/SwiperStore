<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Kerangka dua panel: daftar akun di kiri, isi halaman di kanan.
// Di ponsel hanya panel kanan yang tampil.
$filter = $filter ?? filter_admin();
$hasil = $hasil ?? daftar_akun_admin($pdo, $filter);
$filter['halaman'] = $hasil['halaman'];
$id_terpilih = $id_terpilih ?? null;
$area_admin = true;
$gaya = ['admin'];
$skrip = ['admin', 'notif'];

require __DIR__ . '/../includes/header.php';
?>
<main id="konten" class="dua-panel">
    <?php require __DIR__ . '/_panel_daftar.php'; ?>

    <section class="panel-isi" aria-label="Isi halaman">
        <a href="<?= e(tautan_admin($filter)) ?>" class="tautan-kembali">
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
            Kembali ke daftar
        </a>
