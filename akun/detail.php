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

$jalur_kanonik = '/akun/' . $akun['kode'];
$judul_halaman = $akun['judul'] . ' · Akun PUBG ' . $akun['kode'] . ' — Swiper Store';
$judul_bagikan = $akun['judul'];
$deskripsi_halaman = potong_teks(
    ($akun['terjual'] ? 'Sudah terjual' : rupiah($akun['harga'])) . ' · ' . $akun['kode'] . '. ' . $akun['deskripsi'],
    160,
);

// Tanpa salinan JPG dipakai foto aslinya, dan tanpa foto sama sekali dipakai gambar pratinjau toko.
foreach ([jalur_bagikan($akun['jalur_gambar']), $akun['jalur_gambar']] as $jalur_og) {
    $path_og = path_gambar_absolut($jalur_og);
    $ukuran_og = $path_og === null ? false : getimagesize($path_og);

    if ($ukuran_og !== false) {
        $og_gambar = [URL_APLIKASI . url_media($jalur_og), $ukuran_og[0], $ukuran_og[1], $akun['judul']];
        break;
    }
}

$data_terstruktur = [
    '@type' => 'Product',
    'name' => $akun['judul'],
    'description' => potong_teks($akun['deskripsi'], 500),
    'sku' => $akun['kode'],
    'image' => $og_gambar[0] ?? URL_APLIKASI . aset('img/bagikan.jpg'),
    'offers' => [
        '@type' => 'Offer',
        'url' => URL_APLIKASI . $jalur_kanonik,
        'price' => $akun['harga'],
        'priceCurrency' => 'IDR',
        'availability' => 'https://schema.org/' . ($akun['terjual'] ? 'SoldOut' : 'InStock'),
    ],
];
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
