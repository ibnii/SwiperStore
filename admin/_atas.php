<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Kerangka dua panel: daftar akun di kiri, isi halaman di kanan.
// Di ponsel hanya satu panel yang tampil; $panel_daftar menandai halaman daftar.
$filter = $filter ?? filter_admin();
$hasil = $hasil ?? daftar_akun_admin($pdo, $filter);
$filter['halaman'] = $hasil['halaman'];
$panel_daftar = $panel_daftar ?? false;
$id_terpilih = $id_terpilih ?? null;
$area_admin = true;
$gaya = ['admin'];
$skrip = ['admin'];

$cari_aktif = $filter['q'] !== '';
$mulai = $hasil['total'] > 0 ? (($hasil['halaman'] - 1) * AKUN_ADMIN_PER_HALAMAN) + 1 : 0;
$selesai = min($hasil['halaman'] * AKUN_ADMIN_PER_HALAMAN, $hasil['total']);
$tab = [
    'semua' => ['Semua', $hasil['jumlah_tersedia'] + $hasil['jumlah_terjual']],
    'tersedia' => ['Tersedia', $hasil['jumlah_tersedia']],
    'terjual' => ['Terjual', $hasil['jumlah_terjual']],
];

require __DIR__ . '/../includes/header.php';
?>
<main id="konten" class="dua-panel<?= $panel_daftar ? ' dua-panel--daftar' : '' ?>">
    <section class="panel-daftar" aria-label="Daftar akun">
        <div class="alat">
            <form action="/admin" method="get" role="search" class="cari">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg>
                <label for="admin-q" class="sr-only">Cari akun</label>
                <input id="admin-q" name="q" type="search" value="<?= e($filter['q']) ?>" maxlength="80" placeholder="Cari kode atau nama" enterkeyhint="search">
                <?php if ($filter['status'] !== 'semua'): ?>
                    <input type="hidden" name="status" value="<?= e($filter['status']) ?>">
                <?php endif; ?>
            </form>
            <a href="<?= e(tautan_admin($filter, '/admin/akun/baru')) ?>" class="tombol tombol--utama">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                <span>Tambah</span>
            </a>
        </div>

        <nav class="filter" aria-label="<?= $cari_aktif ? 'Filter status hasil pencarian' : 'Filter status' ?>">
            <?php foreach ($tab as $nilai_tab => [$label_tab, $jumlah_tab]): ?>
                <a
                    href="<?= e(tautan_admin(['status' => $nilai_tab, 'halaman' => 1] + $filter)) ?>"
                    <?= $filter['status'] === $nilai_tab ? 'aria-current="true"' : '' ?>
                ><?= $label_tab ?> <span><?= $jumlah_tab ?></span></a>
            <?php endforeach; ?>
            <?php if ($cari_aktif): ?>
                <a class="filter__reset" href="<?= e(tautan_admin(['q' => '', 'halaman' => 1] + $filter)) ?>">Hapus pencarian</a>
            <?php endif; ?>
        </nav>

        <div class="daftar" data-daftar>
            <?php if ($hasil['items'] === []): ?>
                <div class="kosong">
                    <?php if ($cari_aktif): ?>
                        <h2>Akun tidak ditemukan</h2>
                        <p>Tidak ada kode atau nama yang cocok dengan “<?= e($filter['q']) ?>”.</p>
                        <a href="/admin" class="tombol">Lihat semua akun</a>
                    <?php elseif ($hasil['total_katalog'] === 0): ?>
                        <h2>Katalog masih kosong</h2>
                        <p>Tambahkan akun pertama supaya pembeli bisa melihat stok yang tersedia.</p>
                        <a href="/admin/akun/baru" class="tombol">Tambah akun</a>
                    <?php else: ?>
                        <h2>Tidak ada akun di filter ini</h2>
                        <p>Pilih filter lain atau lihat semua akun.</p>
                        <a href="/admin" class="tombol">Lihat semua akun</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <ul>
                    <?php foreach ($hasil['items'] as $item): ?>
                        <li>
                            <a
                                class="baris<?= $item['terjual'] ? ' baris--terjual' : '' ?>"
                                href="<?= e(tautan_admin($filter, '/admin/akun/' . $item['id'] . '/edit')) ?>"
                                <?= $item['id'] === $id_terpilih ? 'aria-current="true"' : '' ?>
                            >
                                <img src="<?= e(url_media($item['jalur_gambar'])) ?>" alt="" width="56" height="44" loading="lazy">
                                <span class="baris__teks">
                                    <span class="baris__judul"><?= e($item['judul']) ?></span>
                                    <span class="baris__kode"><?= e($item['kode']) ?></span>
                                </span>
                                <span class="baris__angka">
                                    <span class="baris__harga"><?= e(rupiah($item['harga'])) ?></span>
                                    <span class="baris__status"><?= $item['terjual'] ? 'Terjual' : 'Tersedia' ?></span>
                                </span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <?php if ($hasil['total'] > 0): ?>
            <nav class="paginasi" aria-label="Paginasi katalog">
                <p><?= $mulai ?>–<?= $selesai ?> dari <?= $hasil['total'] ?> akun</p>
                <?php foreach (['Sebelumnya' => $hasil['halaman'] - 1, 'Berikutnya' => $hasil['halaman'] + 1] as $label_hal => $nomor): ?>
                    <?php if ($nomor >= 1 && $nomor <= $hasil['total_halaman']): ?>
                        <a href="<?= e(tautan_admin(['halaman' => $nomor] + $filter)) ?>" class="tombol"><?= $label_hal ?></a>
                    <?php else: ?>
                        <span class="tombol tombol--nonaktif"><?= $label_hal ?></span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </section>

    <section class="panel-isi" aria-label="Isi halaman">
        <?php if (!$panel_daftar): ?>
            <a href="<?= e(tautan_admin($filter)) ?>" class="tautan-kembali">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                Kembali ke daftar
            </a>
        <?php endif; ?>
