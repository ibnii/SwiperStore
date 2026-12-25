<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin_daftar.php';

$admin = wajib_admin();
$error = null;

if (is_post()) {
    if (!csrf_valid()) {
        http_response_code(400);
        $error = 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.';
    } else {
        $id = (int) input($_POST, 'id');

        try {
            $hasil_kembali = kembalikan_akun($pdo, $id);

            if ($hasil_kembali === null) {
                flash('gagal', 'Akun itu sudah dikembalikan atau sudah dihapus permanen.');
                redirect('/admin/terhapus.php');
            }

            flash(
                $hasil_kembali['ada_foto'] ? 'sukses' : 'info',
                'Akun ' . $hasil_kembali['kode'] . ' dikembalikan ke katalog.'
                    . ($hasil_kembali['ada_foto'] ? '' : ' Fotonya tidak ditemukan, jadi unggah ulang fotonya.'),
            );
            redirect('/admin/akun/' . $id . '/edit');
        } catch (Throwable $e) {
            error_log('Gagal mengembalikan akun: ' . $e->getMessage());
            $error = 'Akun gagal dikembalikan. Coba lagi.';
        }
    }
}

$judul_halaman = 'Baru Dihapus — Swiper Store';
$terhapus = daftar_terhapus();

require __DIR__ . '/_atas.php';
?>
<div class="konfirmasi">
    <h1>Baru dihapus</h1>
    <p>Akun yang dihapus bisa dikembalikan selama <?= TRASH_UMUR_HARI ?> hari, lengkap dengan foto dan statusnya.</p>

    <?php if ($error !== null): ?>
        <p class="pesan pesan--gagal" role="alert"><?= e($error) ?></p>
    <?php endif; ?>

    <?php if ($terhapus === []): ?>
        <p>Tidak ada akun yang baru dihapus.</p>
    <?php else: ?>
        <ul class="terhapus">
            <?php foreach ($terhapus as $item): ?>
                <li>
                    <div class="terhapus__teks">
                        <strong><?= e($item['judul']) ?></strong>
                        <p><?= e($item['kode']) ?> · <?= e(rupiah($item['harga'])) ?></p>
                        <p>Sampai <?= date('d/m/Y', $item['dihapus_pada'] + TRASH_UMUR_HARI * 86400) ?></p>
                    </div>
                    <form action="/admin/terhapus.php" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="tombol">Kembalikan<span class="sr-only"> <?= e($item['kode']) ?></span></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
