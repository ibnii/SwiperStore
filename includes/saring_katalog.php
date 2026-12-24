<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Pencarian, filter, dan pilihan mode katalog di header. Butuh $filter, $hasil, dan $jumlah_filter.
$rentang_harga = [
    'Di bawah 1 juta' => [null, 1000000],
    '1–5 juta' => [1000000, 5000000],
    '5–10 juta' => [5000000, 10000000],
    'Di atas 10 juta' => [10000000, null],
];
$angka_harga = static fn (?int $harga): string => $harga === null ? '' : number_format($harga, 0, ',', '.');
?>
<form action="/" method="get" role="search" class="saring">
    <?php if ($filter['tampilan'] === 'kartu'): ?>
        <input type="hidden" name="tampilan" value="kartu">
    <?php endif; ?>
    <input
        name="q"
        type="search"
        value="<?= e($filter['q']) ?>"
        maxlength="80"
        placeholder="Cari akun"
        aria-label="Cari akun"
    >
    <details class="filter">
        <summary class="filter__tombol">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
            Filter<?php if ($jumlah_filter > 0): ?> <span class="filter__jumlah"><?= $jumlah_filter ?><span class="sr-only"> aktif</span></span><?php endif; ?>
        </summary>
        <div class="filter__panel">
            <fieldset class="filter__bagian-urutan">
                <legend>Urutkan</legend>
                <div class="filter__urutan">
                    <?php foreach (['terbaru' => 'Terbaru', 'termurah' => 'Termurah', 'termahal' => 'Termahal'] as $nilai => $label): ?>
                        <label><input type="radio" name="sort" value="<?= $nilai ?>"<?= $filter['sort'] === $nilai ? ' checked' : '' ?>><span><?= $label ?></span></label>
                    <?php endforeach; ?>
                </div>
                <p class="filter__catatan" hidden>Kosongkan harga dulu untuk memakai urutan.</p>
            </fieldset>
            <fieldset class="filter__bagian-harga">
                <legend>Harga</legend>
                <div class="filter__rentang">
                    <?php foreach ($rentang_harga as $label => [$min, $maks]): ?>
                        <a
                            href="<?= e(tautan_katalog(['sort' => 'terbaru', 'harga_min' => $min, 'harga_maks' => $maks] + $filter, 1)) ?>"
                            data-min="<?= e($angka_harga($min)) ?>"
                            data-maks="<?= e($angka_harga($maks)) ?>"
                            <?= $filter['harga_min'] === $min && $filter['harga_maks'] === $maks ? 'aria-current="true"' : '' ?>
                        ><?= e($label) ?></a>
                    <?php endforeach; ?>
                </div>
                <div class="filter__harga">
                    <label>Dari (Rp)<input type="text" name="harga_min" inputmode="numeric" autocomplete="off" maxlength="16" placeholder="0" value="<?= e($angka_harga($filter['harga_min'])) ?>"></label>
                    <label>Sampai (Rp)<input type="text" name="harga_maks" inputmode="numeric" autocomplete="off" maxlength="16" placeholder="Tanpa batas" value="<?= e($angka_harga($filter['harga_maks'])) ?>"></label>
                </div>
                <p class="filter__catatan" hidden>Pilih Terbaru dulu untuk memakai harga.</p>
            </fieldset>
            <div class="filter__aksi">
                <?php if ($jumlah_filter > 0): ?>
                    <a class="tombol tombol--garis" href="<?= e(tautan_katalog(['sort' => 'terbaru', 'harga_min' => null, 'harga_maks' => null] + $filter, 1)) ?>">Hapus filter</a>
                <?php endif; ?>
                <button type="submit" class="tombol tombol--utama">Terapkan</button>
            </div>
        </div>
    </details>
</form>
<nav class="mode" aria-label="Mode tampilan">
    <a href="<?= e(tautan_katalog($filter, $hasil['halaman'], 'layar')) ?>" title="Mode layar"<?= $filter['tampilan'] === 'layar' ? ' aria-current="true"' : '' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16v11H4zM4 19.5h16"/></svg>
        <span class="sr-only">Mode layar</span>
    </a>
    <a href="<?= e(tautan_katalog($filter, $hasil['halaman'], 'kartu')) ?>" title="Mode kartu"<?= $filter['tampilan'] === 'kartu' ? ' aria-current="true"' : '' ?>>
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h6.5v6.5H4zM13.5 4H20v6.5h-6.5zM4 13.5h6.5V20H4zM13.5 13.5H20V20h-6.5z"/></svg>
        <span class="sr-only">Mode kartu</span>
    </a>
</nav>
