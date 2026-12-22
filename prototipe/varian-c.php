<?php
// Varian C, Cari Budget: penggaris harga menentukan akun yang tampil.
$tersedia = array_values(array_filter($semua, static fn (array $a): bool => !$a['terjual']));
$terjual = array_values(array_filter($semua, static fn (array $a): bool => $a['terjual']));
usort($tersedia, static fn (array $a, array $b): int => $b['harga'] <=> $a['harga']);
$harga = array_column($tersedia, 'harga') ?: [150000, 8000000];
$bawah = max(25000, (int) floor(min($harga) * 0.85 / 25000) * 25000);
$atas = max($bawah * 2, (int) ceil(max($harga) * 1.05 / 500000) * 500000);
$letak = static fn (int $h): float => round(max(0, min(100, log($h / $bawah) / log($atas / $bawah) * 100)), 2);
$budget = (int) input($_GET, 'budget', '1500000');
$budget = max($bawah, min($atas, $budget));
?>
<header class="c-atas">
    <a href="/?variant=C">Swiper Store</a>
    <p>Jual akun PUBG</p>
</header>
<?php if ($terpilih !== null): $a = $terpilih;
    $lain = array_values(array_filter($tersedia, static fn (array $x): bool => $x['kode'] !== $a['kode']));
    usort($lain, static fn (array $x, array $y): int => abs($x['harga'] - $a['harga']) <=> abs($y['harga'] - $a['harga'])); ?>
    <main id="konten" class="c-detail">
        <a class="c-kembali" href="/?variant=C&amp;budget=<?= $budget ?>">Kembali ke pencarian</a>
        <div class="c-detail-grid">
            <?= media($a, false) ?>
            <div class="c-panel">
                <h1><?= e($a['judul']) ?></h1>
                <p class="c-harga"><?= e(rupiah($a['harga'])) ?></p>
                <?php if ($a['terjual']): ?>
                    <p class="c-beli mati">Sudah terjual</p>
                <?php else: ?>
                    <a class="c-beli" href="<?= wa($a) ?>" target="_blank" rel="noopener noreferrer">Beli via WhatsApp</a>
                <?php endif; ?>
                <p><?= e($a['deskripsi']) ?></p>
                <dl>
                    <div><dt>Kode akun</dt><dd><?= e($a['kode']) ?></dd></div>
                    <div><dt>Status</dt><dd><?= $a['terjual'] ? 'Terjual' : 'Tersedia' ?></dd></div>
                    <div><dt>Pembayaran</dt><dd>Transfer / e-wallet</dd></div>
                </dl>
            </div>
        </div>
        <section class="c-lain">
            <h2>Harga terdekat</h2>
            <ul>
                <?php foreach (array_slice($lain, 0, 3) as $x): ?>
                    <li><a href="/?variant=C&amp;akun=<?= e($x['kode']) ?>&amp;budget=<?= $budget ?>"><img src="<?= e($x['gambar']) ?>" alt="" width="1280" height="720" loading="lazy"><span><?= e($x['judul']) ?></span><b><?= e(rupiah($x['harga'])) ?></b></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>
<?php else: ?>
    <main id="konten" data-budget data-bawah="<?= $bawah ?>" data-atas="<?= $atas ?>">
        <section class="c-cari">
            <h1><label for="budget">Budget kamu berapa?</label></h1>
            <output for="budget" class="c-angka"><?= e(rupiah($budget)) ?></output>
            <div class="c-garis">
                <div class="c-titik" aria-hidden="true">
                    <?php foreach (array_reverse($tersedia) as $i => $a): ?>
                        <img src="<?= e($a['gambar']) ?>" alt="" data-harga="<?= $a['harga'] ?>" style="left:<?= $letak($a['harga']) ?>%" class="t<?= $i % 2 ?><?= $a['harga'] <= $budget ? ' masuk' : '' ?>">
                    <?php endforeach; ?>
                </div>
                <input id="budget" type="range" min="0" max="100" step="0.5" value="<?= $letak($budget) ?>" aria-valuetext="<?= e(rupiah($budget)) ?>">
                <p class="c-ujung"><span><?= e(rupiah($bawah)) ?></span><span><?= e(rupiah($atas)) ?></span></p>
            </div>
        </section>
        <section class="c-hasil">
            <p class="c-hitung" role="status"></p>
            <ul class="c-kartu">
                <?php foreach ($tersedia as $a): ?>
                    <li data-harga="<?= $a['harga'] ?>"<?= $a['harga'] > $budget ? ' hidden' : '' ?>>
                        <a href="/?variant=C&amp;akun=<?= e($a['kode']) ?>">
                            <img src="<?= e($a['gambar']) ?>" alt="" width="1280" height="720">
                            <span class="c-teks">
                                <strong><?= e($a['judul']) ?></strong>
                                <span class="c-ringkas"><?= e($a['deskripsi']) ?></span>
                                <span class="c-bawah"><b><?= e(rupiah($a['harga'])) ?></b> <span><?= e($a['kode']) ?></span></span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="c-nihil" hidden>Belum ada akun di budget ini. Geser sedikit ke kanan untuk melihat yang termurah.</p>
        </section>
        <section class="c-terjual">
            <h2>Sudah terjual</h2>
            <ul>
                <?php foreach ($terjual as $a): ?>
                    <li><a href="/?variant=C&amp;akun=<?= e($a['kode']) ?>"><span><?= e($a['judul']) ?></span> <s><?= e(rupiah($a['harga'])) ?></s></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>
<?php endif; ?>
