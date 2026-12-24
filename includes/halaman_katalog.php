<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Pindah halaman katalog, dipakai mode layar dan mode kartu. Butuh $hasil dan $filter.
?>
<?php if ($hasil['total_halaman'] > 1): ?>
    <nav aria-label="Halaman katalog" class="feed__halaman">
        <?php if ($hasil['halaman'] > 1): ?>
            <a href="<?= e(tautan_katalog($filter, $hasil['halaman'] - 1)) ?>" class="tombol tombol--garis">Sebelumnya</a>
        <?php endif; ?>
        <p>Halaman <?= $hasil['halaman'] ?> dari <?= $hasil['total_halaman'] ?></p>
        <?php if ($hasil['halaman'] < $hasil['total_halaman']): ?>
            <a href="<?= e(tautan_katalog($filter, $hasil['halaman'] + 1)) ?>" class="tombol tombol--utama">Akun berikutnya</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
