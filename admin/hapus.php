<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_daftar.php';

$admin = wajib_admin();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$akun = $id > 0 ? ambil_akun($pdo, $id) : null;

if ($akun === null) {
    require __DIR__ . '/../404.php';
    exit;
}

$error = null;

if (is_post()) {
    if (!csrf_valid()) {
        http_response_code(400);
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        try {
            hapus_akun($pdo, $id);
            flash('sukses', 'Akun ' . $akun['kode'] . ' dihapus. Selama ' . TRASH_UMUR_HARI . ' hari masih bisa dikembalikan dari Baru dihapus.');
            redirect(tautan_admin(filter_admin()));
        } catch (Throwable $e) {
            error_log('Gagal menghapus akun: ' . $e->getMessage());
            $error = 'Akun gagal dihapus. Coba lagi.';
        }
    }
}

$judul_halaman = 'Hapus ' . $akun['kode'] . ' — Swiper Store';
$id_terpilih = $id;

require __DIR__ . '/_atas.php';
?>
<div class="konfirmasi">
    <h1>Hapus <?= e($akun['kode']) ?>?</h1>
    <p>Akun ini langsung hilang dari katalog. Selama <?= TRASH_UMUR_HARI ?> hari kamu masih bisa mengembalikannya dari Baru dihapus.</p>

    <div class="konfirmasi__akun">
        <img src="<?= e(url_media_kecil($akun['jalur_gambar'])) ?>" alt="Thumbnail <?= e($akun['kode']) ?>">
        <div>
            <strong><?= e($akun['judul']) ?></strong>
            <p><?= e(rupiah($akun['harga'])) ?></p>
        </div>
    </div>

    <?php if ($error !== null): ?>
        <p class="pesan pesan--gagal" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <form action="<?= e(tautan_admin($filter, '/admin/akun/' . $id . '/hapus')) ?>" method="post" class="form-aksi">
        <?= csrf_field() ?>
        <button type="submit" class="tombol tombol--bahaya">Ya, hapus</button>
        <a href="<?= e(tautan_admin($filter, '/admin/akun/' . $id . '/edit')) ?>" class="tombol">Batal</a>
    </form>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
