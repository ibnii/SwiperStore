<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Panel kiri. Butuh $filter, $hasil, dan $id_terpilih.
$cari_aktif = $filter['q'] !== '';
$kata = kata_cari($filter['q']);
$mulai = $hasil['total'] > 0 ? (($hasil['halaman'] - 1) * AKUN_ADMIN_PER_HALAMAN) + 1 : 0;
$selesai = min($hasil['halaman'] * AKUN_ADMIN_PER_HALAMAN, $hasil['total']);
$tab = [
    'semua' => ['Semua', $hasil['jumlah_tersedia'] + $hasil['jumlah_terjual']],
    'tersedia' => ['Tersedia', $hasil['jumlah_tersedia']],
    'terjual' => ['Terjual', $hasil['jumlah_terjual']],
];
?>
    <section class="panel-daftar" aria-label="Daftar akun">
        <div class="alat">
            <form id="cari-admin" action="/admin" method="get" role="search" class="cari">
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
        </nav>

        <div class="urutan">
            <label for="admin-sort">Urutkan</label>
            <select id="admin-sort" name="sort" form="cari-admin" autocomplete="off" data-urutan>
                <?php foreach (['terbaru' => 'Terbaru', 'terlama' => 'Terlama', 'termahal' => 'Harga tertinggi', 'termurah' => 'Harga terendah'] as $nilai_sort => $label_sort): ?>
                    <option value="<?= $nilai_sort ?>"<?= $filter['sort'] === $nilai_sort ? ' selected' : '' ?>><?= $label_sort ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($cari_aktif): ?>
                <a href="<?= e(tautan_admin(['q' => '', 'halaman' => 1] + $filter)) ?>">Hapus pencarian</a>
            <?php endif; ?>
        </div>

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
                                <img src="<?= e(url_media_kecil($item['jalur_gambar'])) ?>" alt="" width="56" height="44" loading="lazy">
                                <span class="baris__teks">
                                    <span class="baris__judul"><?= sorot($item['judul'], $kata) ?></span>
                                    <span class="baris__kode"><?= sorot($item['kode'], $kata) ?></span>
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

        <?php $jumlah_terhapus = jumlah_terhapus(); ?>
        <?php if ($jumlah_terhapus > 0): ?>
            <a class="tautan-terhapus" href="/admin/terhapus.php">Baru dihapus (<?= $jumlah_terhapus ?>)</a>
        <?php endif; ?>
    </section>
