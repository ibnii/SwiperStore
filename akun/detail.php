<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/akun.php';
require_once __DIR__ . '/../includes/whatsapp.php';

$kode = input($_GET, 'kode');
$akun = $kode !== '' ? ambil_akun_publik($pdo, $kode) : null;

if ($akun === null) {
    require __DIR__ . '/../404.php';
    exit;
}

$deskripsi_meta = potong_teks($akun['deskripsi'], 160);

$judul_halaman = $akun['kode'] . ' · ' . $akun['judul'] . ' — Swiper Store';
$deskripsi_halaman = $deskripsi_meta;
$og_gambar = URL_APLIKASI . url_media($akun['jalur_gambar']);
$og_gambar_alt = $akun['judul'];
$gaya = ['media', 'detail'];
$skrip = ['katalog'];
$malas = false;

require __DIR__ . '/../includes/header.php';
?>
<main id="konten" class="detail<?= $akun['terjual'] ? ' detail--terjual' : '' ?>">
    <div class="wadah">
        <a href="/" class="tautan-kembali">Kembali ke katalog</a>
    </div>
    <div class="wadah detail__media">
        <?php require __DIR__ . '/../includes/media_akun.php'; ?>
    </div>
    <div class="wadah detail__isi">
        <h1 class="detail__judul"><?= e($akun['judul']) ?></h1>
        <aside class="detail__aksi" aria-label="Pembelian">
            <?php require __DIR__ . '/../includes/beli_akun.php'; ?>
            <p class="detail__bantuan">
                <?= $akun['terjual']
                    ? 'Akun ini sudah terjual. Lihat katalog untuk akun lain yang masih tersedia.'
                    : 'Chat admin untuk menyelesaikan pembelian. Pembayaran lewat transfer atau e-wallet.' ?>
            </p>
        </aside>
        <section class="detail__deskripsi">
            <h2>Deskripsi akun</h2>
            <p><?= e($akun['deskripsi']) ?></p>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
