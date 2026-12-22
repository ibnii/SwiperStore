<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/batas_login.php';

const KATA_SANDI_MIN = 12;

$admin = wajib_admin();
$errors = [];
$error_umum = null;

if (is_post()) {
    $lama = input($_POST, 'sandi_lama');
    $baru = input($_POST, 'sandi_baru');
    $ulang = input($_POST, 'sandi_ulang');
    $ip = batas_login_ip();

    if (!csrf_valid()) {
        $error_umum = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (($sisa = batas_login_tersisa($pdo, $admin['email'], $ip)) > 0) {
        http_response_code(429);
        $error_umum = pesan_batas_login($sisa);
    } else {
        $stmt = $pdo->prepare('SELECT hash_kata_sandi FROM admin WHERE id = ?');
        $stmt->execute([$admin['id']]);

        // Tebakan yang salah ikut dihitung pembatas login.
        if (!password_verify($lama, (string) $stmt->fetchColumn())) {
            catat_login_gagal($pdo, $admin['email'], $ip);
            $errors['sandi_lama'] = 'Kata sandi sekarang salah.';
        }

        if (mb_strlen($baru) < KATA_SANDI_MIN) {
            $errors['sandi_baru'] = 'Kata sandi baru minimal ' . KATA_SANDI_MIN . ' karakter.';
        } elseif ($baru === $lama) {
            $errors['sandi_baru'] = 'Kata sandi baru harus berbeda dari yang sekarang.';
        } elseif ($ulang !== $baru) {
            $errors['sandi_ulang'] = 'Ulangi kata sandi baru dengan sama persis.';
        }

        if ($errors === []) {
            // Semua perangkat dikeluarkan, lalu perangkat ini dibuatkan sesi baru.
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE admin SET hash_kata_sandi = ? WHERE id = ?')
                ->execute([password_hash($baru, PASSWORD_ARGON2ID), $admin['id']]);
            $pdo->prepare('DELETE FROM sesi_admin WHERE id_admin = ?')
                ->execute([$admin['id']]);
            $pdo->commit();

            bersihkan_login_gagal($pdo, $admin['email'], $ip);
            sesi_mulai($pdo, $admin['id']);
            flash('sukses', 'Kata sandi berhasil diubah. Perangkat lain sudah dikeluarkan.');
            redirect('/admin');
        }
    }
}

$bidang = [
    'sandi_lama' => ['Kata sandi sekarang', 'current-password', null],
    'sandi_baru' => ['Kata sandi baru', 'new-password', 'Minimal ' . KATA_SANDI_MIN . ' karakter.'],
    'sandi_ulang' => ['Ulangi kata sandi baru', 'new-password', null],
];

$judul_halaman = 'Ubah Kata Sandi — Swiper Store';
$area_admin = true;
$gaya = ['admin', 'form'];

require __DIR__ . '/../includes/header.php';
?>
<main id="konten" class="wadah admin-utama">
    <a href="/admin" class="tautan-kembali">Kembali ke daftar</a>
    <h1 class="judul-halaman">Ubah kata sandi</h1>
    <p class="subjudul-halaman">Untuk <?= e($admin['email']) ?>. Perangkat lain akan otomatis keluar.</p>

    <?php if ($error_umum !== null): ?>
        <p class="pesan pesan--gagal" role="alert"><?= e($error_umum) ?></p>
    <?php endif; ?>

    <div class="panel-form">
        <form action="/admin/kata-sandi" method="post" class="form-akun">
            <?= csrf_field() ?>
            <input type="text" name="email" value="<?= e($admin['email']) ?>" autocomplete="username" readonly hidden>

            <?php foreach ($bidang as $nama => [$label, $isi_otomatis, $petunjuk]): ?>
                <?php
                $penjelas = array_filter([
                    $petunjuk !== null ? $nama . '-petunjuk' : null,
                    isset($errors[$nama]) ? $nama . '-error' : null,
                ]);
                ?>
                <div class="bidang">
                    <label for="<?= $nama ?>"><?= $label ?></label>
                    <input
                        id="<?= $nama ?>"
                        name="<?= $nama ?>"
                        type="password"
                        required
                        autocomplete="<?= $isi_otomatis ?>"
                        <?= $isi_otomatis === 'new-password' ? 'minlength="' . KATA_SANDI_MIN . '"' : '' ?>
                        <?= isset($errors[$nama]) ? 'aria-invalid="true"' : '' ?>
                        <?= $penjelas !== [] ? 'aria-describedby="' . implode(' ', $penjelas) . '"' : '' ?>
                    >
                    <?php if ($petunjuk !== null): ?>
                        <p class="petunjuk" id="<?= $nama ?>-petunjuk"><?= $petunjuk ?></p>
                    <?php endif; ?>
                    <?php if (isset($errors[$nama])): ?>
                        <p class="galat-bidang" id="<?= $nama ?>-error" role="alert"><?= e($errors[$nama]) ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

            <div class="form-aksi">
                <button type="submit" class="tombol tombol--emas">Simpan kata sandi</button>
                <a href="/admin" class="tombol tombol--garis">Batal</a>
            </div>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
