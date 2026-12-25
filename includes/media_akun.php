<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Thumbnail akun dengan tombol video demo. Butuh $akun dan $malas; $gambar_kecil untuk mode kartu.
// Tanpa JavaScript, tombolnya tetap membuka video di situs penyedianya.
$video = video_tersemat($akun['penyedia_video'], $akun['tautan_video']);
?>
<div class="media">
    <img
        src="<?= e(empty($gambar_kecil) ? url_media($akun['jalur_gambar']) : url_media_kecil($akun['jalur_gambar'])) ?>"
        alt="Thumbnail <?= e($akun['judul']) ?>"
        <?= $malas ? 'loading="lazy"' : 'fetchpriority="high"' ?>
    >
    <?php if ($video !== null): ?>
        <a
            class="media__putar"
            href="<?= e($video['tautan']) ?>"
            target="_blank"
            rel="noopener noreferrer"
            data-sematan="<?= e($video['sematan']) ?>"
            data-rasio="<?= e((string) ($akun['rasio_video'] ?? '')) ?>"
            data-judul="Video demo <?= e($akun['kode']) ?>"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
            <span>Putar video demo</span>
        </a>
    <?php endif; ?>
</div>
