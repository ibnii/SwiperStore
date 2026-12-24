<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Kode, status, harga, dan tombol beli. Butuh $akun; $kata berisi kata yang dicari, kalau ada.
?>
<p class="beli__meta">
    <span><?= sorot($akun['kode'], $kata ?? []) ?></span>
    <span class="beli__status<?= $akun['terjual'] ? ' beli__status--terjual' : '' ?>"><?= $akun['terjual'] ? 'Terjual' : 'Tersedia' ?></span>
</p>
<p class="beli__harga<?= $akun['terjual'] ? ' beli__harga--terjual' : '' ?>"><?= e(rupiah($akun['harga'])) ?></p>
<?php if ($akun['terjual']): ?>
    <button type="button" class="tombol tombol--mati tombol--lebar" disabled>Sudah terjual</button>
<?php else: ?>
    <a
        href="<?= e(url_wa(NOMOR_WHATSAPP, $akun['kode'])) ?>"
        target="_blank"
        rel="noopener noreferrer"
        class="tombol tombol--utama tombol--lebar"
        data-testid="whatsapp-cta"
    >Beli via WhatsApp</a>
<?php endif; ?>
