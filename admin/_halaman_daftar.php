<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Halaman daftar utuh untuk satu filter. Butuh $filter dan $hasil.
// Di layar lebar, akun teratas langsung terbuka di panel kanan.
$akun = $hasil['items'][0] ?? null;
$id_terpilih = $akun['id'] ?? null;
?>
<main id="konten" class="dua-panel dua-panel--daftar">
    <?php require __DIR__ . '/_panel_daftar.php'; ?>

    <section class="panel-isi" aria-label="Isi halaman">
        <?php
        if ($akun !== null) {
            $nilai = $akun;
            $errors = [];
            require __DIR__ . '/_detail.php';
        }
        ?>
    </section>
</main>
