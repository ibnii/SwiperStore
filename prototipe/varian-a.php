<?php // Varian A, Panggung: satu akun satu layar, digulir seperti feed video. ?>
<header class="a-atas">
    <a class="a-merek" href="/?variant=A">Swiper Store</a>
    <p class="a-slogan">Jual akun PUBG</p>
    <form class="a-saring" action="/" method="get" role="search" data-otomatis>
        <input type="hidden" name="variant" value="A">
        <input name="q" type="search" value="<?= e($q) ?>" maxlength="80" placeholder="Cari akun" aria-label="Cari akun">
        <select name="status" aria-label="Status">
            <option value="semua">Semua</option>
            <option value="tersedia"<?= $status === 'tersedia' ? ' selected' : '' ?>>Tersedia</option>
            <option value="terjual"<?= $status === 'terjual' ? ' selected' : '' ?>>Terjual</option>
        </select>
        <select name="sort" aria-label="Urutkan">
            <option value="terbaru">Terbaru</option>
            <option value="termurah"<?= $sort === 'termurah' ? ' selected' : '' ?>>Termurah</option>
            <option value="termahal"<?= $sort === 'termahal' ? ' selected' : '' ?>>Termahal</option>
        </select>
    </form>
</header>
<main id="konten" class="a-ruang">
    <h1 class="sr">Katalog akun PUBG Swiper Store</h1>
    <?php if ($items === []): ?>
        <div class="a-kosong">
            <h2>Tidak ada akun yang cocok</h2>
            <p>Coba kata kunci lain, atau tampilkan lagi semua akun.</p>
            <a class="a-beli" href="/?variant=A">Lihat semua akun</a>
        </div>
    <?php else: ?>
        <div class="a-feed" tabindex="0" aria-label="Feed akun">
            <?php foreach ($items as $i => $a): ?>
                <article class="a-slide<?= $a['terjual'] ? ' terjual' : '' ?>" id="<?= e($a['kode']) ?>">
                    <?= media($a, $i > 1) ?>
                    <div class="a-info">
                        <div class="a-nama">
                            <h2><?= e($a['judul']) ?></h2>
                            <p class="a-desk"><?= e($a['deskripsi']) ?></p>
                        </div>
                        <div class="a-aksi">
                            <p class="a-meta"><span><?= e($a['kode']) ?></span> <span class="a-status"><?= $a['terjual'] ? 'Terjual' : 'Tersedia' ?></span></p>
                            <p class="a-harga"><?= e(rupiah($a['harga'])) ?></p>
                            <?php if ($a['terjual']): ?>
                                <span class="a-beli mati">Sudah terjual</span>
                            <?php else: ?>
                                <a class="a-beli" href="<?= wa($a) ?>" target="_blank" rel="noopener noreferrer">Beli via WhatsApp</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
        <nav class="a-rel" aria-label="Daftar akun">
            <p><?= count($items) ?> akun</p>
            <ul>
                <?php foreach ($items as $i => $a): ?>
                    <li><a href="#<?= e($a['kode']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?> class="<?= $a['terjual'] ? 'terjual' : '' ?>">
                        <img src="<?= e($a['gambar']) ?>" alt="" width="96" height="60" loading="lazy">
                        <span class="a-rel-judul"><?= e($a['judul']) ?></span>
                        <span class="a-rel-harga"><?= $a['terjual'] ? 'Terjual' : e(rupiah($a['harga'])) ?></span>
                    </a></li>
                <?php endforeach; ?>
            </ul>
        </nav>
    <?php endif; ?>
</main>
