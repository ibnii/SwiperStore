<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/akun.php';
require_once __DIR__ . '/includes/whatsapp.php';

$filter = [
    'q' => mb_substr(trim(input($_GET, 'q')), 0, CARI_MAKS, 'UTF-8'),
    'harga_min' => normalkan_harga_filter(input($_GET, 'harga_min')),
    'harga_maks' => normalkan_harga_filter(input($_GET, 'harga_maks')),
    'sort' => normalkan_sort(input($_GET, 'sort', 'terbaru')),
    'halaman' => normalkan_halaman(input($_GET, 'page', '1')),
    'tampilan' => input($_GET, 'tampilan', input($_COOKIE, 'tampilan_katalog')) === 'kartu' ? 'kartu' : 'layar',
];
$mode_kartu = $filter['tampilan'] === 'kartu';

$ada_filter_harga = $filter['harga_min'] !== null || $filter['harga_maks'] !== null;

// Urutan dan harga dipakai bergantian; kalau tautan membawa keduanya, harga yang berlaku.
if ($ada_filter_harga) {
    $filter['sort'] = 'terbaru';
}

// Batas harga yang terbalik ditukar, bukan ditolak.
if ($filter['harga_min'] !== null && $filter['harga_maks'] !== null && $filter['harga_min'] > $filter['harga_maks']) {
    [$filter['harga_min'], $filter['harga_maks']] = [$filter['harga_maks'], $filter['harga_min']];
}

// Mode yang dipilih diingat untuk kunjungan berikutnya.
if (isset($_GET['tampilan'])) {
    setcookie('tampilan_katalog', $filter['tampilan'], [
        'expires' => time() + 31536000,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

$hasil = daftar_akun_publik($pdo, $filter);
$kata = kata_cari($filter['q']);
$jumlah_filter = (int) $ada_filter_harga + (int) ($filter['sort'] !== 'terbaru');
$ada_filter = $filter['q'] !== '' || $jumlah_filter > 0;

$judul_halaman = 'Jual Akun PUBG — Swiper Store';
$deskripsi_halaman = 'Jelajahi akun PUBG premium pilihan Swiper Store. Cari berdasarkan judul, filter harga, lalu urutkan sesuai kebutuhanmu.';

// Hasil pencarian dan filter tidak diindeks, karena isinya hanya potongan katalog yang sama.
if (!$ada_filter) {
    $jalur_kanonik = $hasil['halaman'] > 1 ? '/?page=' . $hasil['halaman'] : '/';
}

if (!$ada_filter && $hasil['halaman'] === 1) {
    $data_terstruktur = [
        '@type' => 'OnlineStore',
        'name' => NAMA_APLIKASI,
        'url' => URL_APLIKASI . '/',
        'logo' => URL_APLIKASI . aset('img/logo.webp'),
        'description' => $deskripsi_halaman,
    ];
}

$gaya = ['katalog', 'media'];
$skrip = ['katalog'];
$kelas_badan = 'halaman-katalog ' . ($mode_kartu ? 'halaman-kartu' : 'halaman-feed');
$bagian_header = __DIR__ . '/includes/saring_katalog.php';
$tanpa_footer = !$mode_kartu;

function tautan_katalog(array $filter, int $halaman, ?string $tampilan = null): string
{
    $kueri = [];

    if ($filter['q'] !== '') {
        $kueri['q'] = $filter['q'];
    }

    foreach (['harga_min', 'harga_maks'] as $batas) {
        if ($filter[$batas] !== null) {
            $kueri[$batas] = (string) $filter[$batas];
        }
    }

    if ($filter['sort'] !== 'terbaru') {
        $kueri['sort'] = $filter['sort'];
    }

    if ($halaman > 1) {
        $kueri['page'] = (string) $halaman;
    }

    // Mode layar hanya ditulis saat pengunjung memilihnya, supaya tautan biasa tetap bersih.
    if ($tampilan !== null || $filter['tampilan'] === 'kartu') {
        $kueri['tampilan'] = $tampilan ?? $filter['tampilan'];
    }

    return '/' . ($kueri === [] ? '' : '?' . http_build_query($kueri));
}

require __DIR__ . '/includes/header.php';
?>
<main id="konten" class="<?= $mode_kartu ? 'kartu-ruang' : 'feed-ruang' ?>">
    <h1 class="sr-only">Katalog akun PUBG Swiper Store</h1>

    <?php if ($hasil['items'] === []): ?>
        <div class="feed-kosong">
            <?php if ($ada_filter): ?>
                <h2>Tidak ada akun yang cocok</h2>
                <p>Ubah filter atau kata kuncinya, atau tampilkan lagi semua akun.</p>
                <a href="/" class="tombol tombol--utama">Lihat semua akun</a>
            <?php else: ?>
                <h2>Belum ada akun yang dijual</h2>
                <p>Akun baru akan muncul di sini begitu tersedia.</p>
            <?php endif; ?>
        </div>
    <?php elseif ($mode_kartu): ?>
        <p class="kartu-hitungan"><?php require __DIR__ . '/includes/hitungan_katalog.php'; ?></p>
        <ul class="kartu-kisi">
            <?php foreach ($hasil['items'] as $urutan => $akun): ?>
                <li class="kartu<?= $akun['terjual'] ? ' kartu--terjual' : '' ?>">
                    <?php $malas = $urutan > 3; ?>
                    <?php $gambar_kecil = true; ?>
                    <?php require __DIR__ . '/includes/media_akun.php'; ?>
                    <div class="kartu__isi">
                        <h2 class="kartu__judul"><a href="/akun/<?= e(rawurlencode($akun['kode'])) ?>"><?= sorot($akun['judul'], $kata) ?></a></h2>
                        <?php $kata_deskripsi = kata_di_deskripsi($akun, $kata); ?>
                        <?php if ($kata_deskripsi !== []): ?>
                            <p class="kartu__cocok"><?= sorot(cuplikan($akun['deskripsi'], $kata_deskripsi), $kata) ?></p>
                        <?php endif; ?>
                        <?php require __DIR__ . '/includes/beli_akun.php'; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php require __DIR__ . '/includes/halaman_katalog.php'; ?>
    <?php else: ?>
        <div class="feed" tabindex="0" role="region" aria-label="Akun yang dijual">
            <?php foreach ($hasil['items'] as $urutan => $akun): ?>
                <article class="slide<?= $akun['terjual'] ? ' slide--terjual' : '' ?>" id="<?= e($akun['kode']) ?>">
                    <?php $malas = $urutan > 0; ?>
                    <img class="slide__latar" src="<?= e(url_media_kecil($akun['jalur_gambar'])) ?>" alt="" loading="lazy">
                    <?php require __DIR__ . '/includes/media_akun.php'; ?>
                    <div class="slide__info">
                        <div class="slide__teks">
                            <h2 class="slide__judul"><a href="/akun/<?= e(rawurlencode($akun['kode'])) ?>"><?= sorot($akun['judul'], $kata) ?></a></h2>
                            <p class="slide__deskripsi"><?= sorot(cuplikan($akun['deskripsi'], kata_di_deskripsi($akun, $kata)), $kata) ?></p>
                            <a class="slide__detail" href="/akun/<?= e(rawurlencode($akun['kode'])) ?>">Lihat detail<span class="sr-only"> <?= e($akun['kode']) ?></span></a>
                        </div>
                        <div class="slide__aksi">
                            <?php require __DIR__ . '/includes/beli_akun.php'; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <div class="feed__akhir">
                <?php if ($hasil['halaman'] === $hasil['total_halaman']): ?>
                    <div class="feed__tamat">
                        <p>Itu semua akunnya</p>
                        <a href="<?= e($hasil['halaman'] === 1 ? '#' . $hasil['items'][0]['kode'] : tautan_katalog($filter, 1)) ?>" class="tombol tombol--garis">Kembali ke awal</a>
                    </div>
                <?php endif; ?>
                <?php require __DIR__ . '/includes/halaman_katalog.php'; ?>
                <?php require __DIR__ . '/includes/kredit.php'; ?>
            </div>
        </div>

        <nav class="rel" aria-label="Daftar akun">
            <p class="rel__hitungan"><?php require __DIR__ . '/includes/hitungan_katalog.php'; ?></p>
            <ul>
                <?php foreach ($hasil['items'] as $urutan => $akun): ?>
                    <li>
                        <a href="#<?= e($akun['kode']) ?>" class="rel__akun<?= $akun['terjual'] ? ' rel__akun--terjual' : '' ?>"<?= $urutan === 0 ? ' aria-current="true"' : '' ?>>
                            <img src="<?= e(url_media_kecil($akun['jalur_gambar'])) ?>" alt="" width="96" height="54" loading="lazy">
                            <span class="rel__judul"><?= sorot($akun['judul'], $kata) ?></span>
                            <span class="rel__harga"><?= $akun['terjual'] ? 'Terjual' : e(rupiah($akun['harga'])) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php require __DIR__ . '/includes/kredit.php'; ?>
        </nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
