<?php
// Varian B, Daftar Harga: papan harga konter, baris membuka detail di tempat.
$kisaran = [
    ['Di bawah 500 ribu', 0, 500000],
    ['500 ribu sampai 1,5 juta', 500000, 1500000],
    ['Di atas 1,5 juta', 1500000, PHP_INT_MAX],
];
$grup = [];
foreach ($kisaran as $n => [$nama, $min, $maks]) {
    $isi = array_values(array_filter($items, static fn (array $a): bool => $a['harga'] >= $min && $a['harga'] < $maks));
    usort($isi, static fn (array $a, array $b): int => $a['harga'] <=> $b['harga']);
    if ($isi !== []) {
        $grup[] = ['id' => "kisaran-$n", 'nama' => $nama, 'isi' => $isi];
    }
}
?>
<header class="b-atas">
    <div class="b-baris-atas">
        <a class="b-merek" href="/?variant=B">Swiper Store</a>
        <p><?= $jumlah_tersedia ?> tersedia, <?= $jumlah_terjual ?> terjual</p>
    </div>
    <h1>Daftar harga akun PUBG</h1>
    <p class="b-cara">Pilih akun, buka barisnya, lalu chat admin lewat WhatsApp.</p>
</header>
<div class="b-alat">
    <nav aria-label="Kisaran harga">
        <?php foreach ($grup as $g): ?><a href="#<?= $g['id'] ?>"><?= e($g['nama']) ?></a><?php endforeach; ?>
    </nav>
    <form action="/" method="get" role="search" data-otomatis>
        <input type="hidden" name="variant" value="B">
        <input name="q" type="search" value="<?= e($q) ?>" maxlength="80" placeholder="Cari judul atau kode" aria-label="Cari akun">
        <label><input type="checkbox" name="status" value="tersedia"<?= $status === 'tersedia' ? ' checked' : '' ?>> Hanya tersedia</label>
    </form>
</div>
<main id="konten" class="b-papan">
    <?php if ($grup === []): ?>
        <div class="b-kosong">
            <h2>Tidak ada akun yang cocok</h2>
            <p>Coba kata kunci lain atau <a href="/?variant=B">lihat semua harga</a>.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($grup as $g): ?>
        <section id="<?= $g['id'] ?>">
            <h2><?= e($g['nama']) ?></h2>
            <div class="b-daftar">
                <?php foreach ($g['isi'] as $a): ?>
                    <details name="akun" id="<?= e($a['kode']) ?>" class="<?= $a['terjual'] ? 'terjual' : '' ?>"<?= $terpilih !== null && $terpilih['kode'] === $a['kode'] ? ' open' : '' ?>>
                        <summary>
                            <span class="b-kode"><?= e($a['kode']) ?></span>
                            <span class="b-judul"><?= e($a['judul']) ?></span>
                            <span class="b-status"><?= $a['terjual'] ? 'Terjual' : 'Tersedia' ?></span>
                            <span class="b-harga"><?= e(rupiah($a['harga'])) ?></span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        </summary>
                        <div class="b-isi">
                            <?= media($a) ?>
                            <div>
                                <p><?= e($a['deskripsi']) ?></p>
                                <p class="b-bayar">Pembayaran lewat transfer atau e-wallet.</p>
                                <?php if ($a['terjual']): ?>
                                    <p class="b-habis">Akun ini sudah terjual.</p>
                                <?php else: ?>
                                    <a class="b-beli" href="<?= wa($a) ?>" target="_blank" rel="noopener noreferrer">Beli via WhatsApp</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
</main>
<footer class="b-kaki">Swiper Store. Akun premium pilihan, transaksi langsung via WhatsApp.</footer>
