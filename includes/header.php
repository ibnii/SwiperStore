<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

$judul_halaman = $judul_halaman ?? NAMA_APLIKASI . ' — Akun premium, proses cepat.';
$deskripsi_halaman = $deskripsi_halaman ?? 'Swiper Store, katalog akun premium pilihan dengan proses pembelian cepat.';
$area_admin = $area_admin ?? false;
$gaya = $gaya ?? [];
$skrip = $skrip ?? [];
$kanonik = URL_APLIKASI . ($_SERVER['REQUEST_URI'] ?? '/');
?>
<!DOCTYPE html>
<html lang="id"<?= $area_admin ? atribut_tema() : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul_halaman) ?></title>
    <meta name="description" content="<?= e($deskripsi_halaman) ?>">
    <link rel="canonical" href="<?= e($kanonik) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e(NAMA_APLIKASI) ?>">
    <meta property="og:title" content="<?= e($judul_halaman) ?>">
    <meta property="og:description" content="<?= e($deskripsi_halaman) ?>">
    <meta property="og:url" content="<?= e($kanonik) ?>">
    <?php if (!empty($og_gambar)): ?>
        <meta property="og:image" content="<?= e($og_gambar) ?>">
        <meta property="og:image:alt" content="<?= e($og_gambar_alt ?? $judul_halaman) ?>">
    <?php endif; ?>
    <?php if ($area_admin): ?>
        <meta name="robots" content="noindex, nofollow">
    <?php endif; ?>
    <link rel="icon" href="<?= e(aset('img/favicon.png')) ?>" type="image/png">
    <link rel="apple-touch-icon" href="<?= e(aset('img/favicon.png')) ?>">
    <?php if (!$area_admin): ?>
        <link rel="preload" href="<?= e(aset('fonts/bebas-neue-400.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <?php endif; ?>
    <link rel="preload" href="<?= e(aset('fonts/plus-jakarta-sans-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <?php if (!$area_admin): ?>
        <link rel="stylesheet" href="<?= e(aset('css/base.css')) ?>">
        <link rel="stylesheet" href="<?= e(aset('css/layout.css')) ?>">
    <?php endif; ?>
    <?php foreach ($gaya as $nama_gaya): ?>
        <link rel="stylesheet" href="<?= e(aset('css/' . $nama_gaya . '.css')) ?>">
    <?php endforeach; ?>
</head>
<body class="<?= $area_admin ? 'area-admin' : 'area-publik' ?><?= !empty($kelas_badan) ? ' ' . e($kelas_badan) : '' ?>">
<a class="lewati-ke-konten" href="#konten">Lewati ke konten</a>

<?php if ($area_admin): ?>
    <?php require __DIR__ . '/admin_nav.php'; ?>
<?php else: ?>
    <header class="situs-header">
        <div class="wadah situs-header__isi">
            <a class="merek" href="/">
                <img class="merek__logo" src="<?= e(aset('img/logo.webp')) ?>" alt="" width="40" height="40">
                <span>Swiper Store</span>
            </a>
            <span class="situs-header__slogan">Jual akun PUBG</span>
            <?php if (!empty($bagian_header)): ?>
                <?php require $bagian_header; ?>
            <?php endif; ?>
        </div>
    </header>
<?php endif; ?>
