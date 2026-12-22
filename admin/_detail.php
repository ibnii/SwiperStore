<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Isi panel kanan untuk satu akun. Dipakai halaman edit dan halaman daftar.
$mode = 'edit';
$aksi = tautan_admin($filter, '/admin/akun/' . $akun['id'] . '/edit');
$gambar_wajib = false;
$jalur_gambar = $akun['jalur_gambar'];
?>
<div class="kop">
    <div class="kop__teks">
        <h1><?= e($akun['judul']) ?></h1>
        <p><?= e($akun['kode']) ?> <span class="status <?= $akun['terjual'] ? 'status--terjual' : 'status--tersedia' ?>"><?= $akun['terjual'] ? 'Terjual' : 'Tersedia' ?></span></p>
    </div>
    <form action="<?= e(tautan_admin($filter, '/admin/akun/' . $akun['id'] . '/status')) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="terjual" value="<?= $akun['terjual'] ? '0' : '1' ?>">
        <button type="submit" class="tombol<?= $akun['terjual'] ? '' : ' tombol--stabilo' ?>">
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="<?= $akun['terjual'] ? 'M8 5 4 9l4 4M4 9h10a5 5 0 0 1 0 10h-3' : 'm5 12.5 4.5 4.5L19 7.5' ?>"/></svg>
            <?= $akun['terjual'] ? 'Tandai tersedia' : 'Tandai terjual' ?>
        </button>
    </form>
</div>

<?php if (($error_umum ?? null) !== null): ?>
    <p class="pesan pesan--gagal" role="alert"><?= e($error_umum) ?></p>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>
