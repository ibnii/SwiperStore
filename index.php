<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/akun.php';
require_once __DIR__ . '/includes/whatsapp.php';

$filter = [
    'q' => input($_GET, 'q'),
    'status' => normalkan_status(input($_GET, 'status', 'semua')),
    'sort' => normalkan_sort(input($_GET, 'sort', 'terbaru')),
    'halaman' => normalkan_halaman(input($_GET, 'page', '1')),
];
$hasil = daftar_akun_publik($pdo, $filter);
$ada_filter = $filter['q'] !== '' || $filter['status'] !== 'semua' || $filter['sort'] !== 'terbaru';

$judul_halaman = 'Katalog Akun — Swiper Store';
$deskripsi_halaman = 'Jelajahi akun PUBG premium pilihan Swiper Store. Cari berdasarkan judul, filter status, dan urutkan sesuai kebutuhanmu.';
$gaya = ['katalog', 'media'];
$skrip = ['katalog'];
$kelas_badan = 'halaman-feed';
$bagian_header = __DIR__ . '/includes/saring_katalog.php';
$tanpa_footer = true;

function tautan_katalog(array $filter, int $halaman): string
{
    $kueri = [];

    if ($filter['q'] !== '') {
        $kueri['q'] = $filter['q'];
    }

    if ($filter['status'] !== 'semua') {
        $kueri['status'] = $filter['status'];
    }

    if ($filter['sort'] !== 'terbaru') {
        $kueri['sort'] = $filter['sort'];
    }

    if ($halaman > 1) {
        $kueri['page'] = (string) $halaman;
    }

    return '/' . ($kueri === [] ? '' : '?' . http_build_query($kueri));
}

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="feed-ruang">
    <h1 class="sr-only">Katalog akun PUBG Swiper Store</h1>
    <?php tampil_flash(); ?>

    <?php if ($hasil['items'] === []): ?>
        <div class="feed-kosong">
            <?php if ($ada_filter): ?>
                <h2>Tidak ada akun yang cocok</h2>
                <p>Coba kata kunci lain, atau tampilkan lagi semua akun.</p>
                <a href="/" class="tombol tombol--emas">Lihat semua akun</a>
            <?php else: ?>
                <h2>Belum ada akun yang dijual</h2>
                <p>Akun baru akan muncul di sini begitu tersedia.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="feed" tabindex="0" role="region" aria-label="Akun yang dijual">
            <?php foreach ($hasil['items'] as $urutan => $akun): ?>
                <article class="slide<?= $akun['terjual'] ? ' slide--terjual' : '' ?>" id="<?= e($akun['kode']) ?>">
                    <?php $malas = $urutan > 0; ?>
                    <?php require __DIR__ . '/includes/media_akun.php'; ?>
                    <div class="slide__info">
                        <div class="slide__teks">
                            <h2 class="slide__judul"><a href="/akun/<?= e(rawurlencode($akun['kode'])) ?>"><?= e($akun['judul']) ?></a></h2>
                            <p class="slide__deskripsi"><?= e($akun['deskripsi']) ?></p>
                            <a class="slide__detail" href="/akun/<?= e(rawurlencode($akun['kode'])) ?>">Lihat detail<span class="sr-only"> <?= e($akun['kode']) ?></span></a>
                        </div>
                        <div class="slide__aksi">
                            <?php require __DIR__ . '/includes/beli_akun.php'; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <?php if ($hasil['total_halaman'] > 1): ?>
                <nav aria-label="Halaman katalog" class="feed__halaman">
                    <?php if ($hasil['halaman'] > 1): ?>
                        <a href="<?= e(tautan_katalog($filter, $hasil['halaman'] - 1)) ?>" class="tombol tombol--garis">Sebelumnya</a>
                    <?php endif; ?>
                    <p>Halaman <?= $hasil['halaman'] ?> dari <?= $hasil['total_halaman'] ?></p>
                    <?php if ($hasil['halaman'] < $hasil['total_halaman']): ?>
                        <a href="<?= e(tautan_katalog($filter, $hasil['halaman'] + 1)) ?>" class="tombol tombol--emas">Akun berikutnya</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>

        <nav class="rel" aria-label="Daftar akun">
            <p class="rel__hitungan"><?= count($hasil['items']) ?> dari <?= $hasil['total'] ?> akun</p>
            <ul>
                <?php foreach ($hasil['items'] as $urutan => $akun): ?>
                    <li>
                        <a href="#<?= e($akun['kode']) ?>" class="rel__akun<?= $akun['terjual'] ? ' rel__akun--terjual' : '' ?>"<?= $urutan === 0 ? ' aria-current="true"' : '' ?>>
                            <img src="<?= e(url_media($akun['jalur_gambar'])) ?>" alt="" width="96" height="54" loading="lazy">
                            <span class="rel__judul"><?= e($akun['judul']) ?></span>
                            <span class="rel__harga"><?= $akun['terjual'] ? 'Terjual' : e(rupiah($akun['harga'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
