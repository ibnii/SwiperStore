<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_daftar.php';

$admin = wajib_admin();
$filter = filter_admin();
$judul_halaman = JUDUL_DAFTAR_ADMIN;
$area_admin = true;
$gaya = ['admin'];
$skrip = ['admin', 'notif'];

require __DIR__ . '/../includes/header.php';
tampil_halaman_daftar($pdo, $filter);
require __DIR__ . '/_simpanan.php';
require __DIR__ . '/../includes/footer.php';
