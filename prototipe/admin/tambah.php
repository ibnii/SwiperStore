<?php
declare(strict_types=1);

// PROTOTIPE. Turunan halaman admin asli dengan penyimpanan contoh (lihat simpan.php).

$nilai = [
    'judul' => '',
    'deskripsi' => '',
    'harga' => '',
    'tautan_video' => '',
    'terjual' => false,
];
$errors = [];
$error_umum = null;

if (is_post()) {
    if (post_terlalu_besar()) {
        $error_umum = 'Ukuran unggahan terlalu besar. Batas foto 8 MB dan video 100 MB.';
    } else {
        $nilai = [
            'judul' => input($_POST, 'judul'),
            'deskripsi' => input($_POST, 'deskripsi'),
            'harga' => input($_POST, 'harga'),
            'tautan_video' => input($_POST, 'tautan_video'),
            'terjual' => isset($_POST['terjual']),
        ];

        if (!csrf_valid()) {
            $error_umum = 'Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        } else {
            [$errors, $kode] = p_simpan(null);

            if ($errors === []) {
                flash('sukses', 'Akun ' . $kode . ' berhasil dibuat.');
                redirect('/admin');
            }
        }
    }
}

$judul_halaman = 'Tambah Akun — Swiper Store';
$area_admin = true;
$gaya = ['admin', 'form'];
$skrip = ['admin'];
$mode = 'tambah';
$aksi = '/admin/akun/baru';
$gambar_wajib = true;
$kode = null;
$jalur_gambar = null;
$berkas_video = null;

require dirname(__DIR__, 2) . '/includes/header.php';
?>
<main id="konten" class="wadah admin-utama">
    <a href="/admin" class="tautan-kembali">Kembali ke daftar</a>
    <h1 class="judul-halaman">Tambah akun</h1>
    <p class="subjudul-halaman">Lengkapi detail akun, lalu unggah thumbnail dan video demonya.</p>

    <?php if ($error_umum !== null): ?>
        <p class="pesan pesan--gagal" role="alert"><?= e($error_umum) ?></p>
    <?php endif; ?>

    <link rel="stylesheet" href="/prototipe/css/admin.css">
    <div class="panel-form">
        <?php require __DIR__ . '/_form.php'; ?>
    </div>
</main>
<?php require dirname(__DIR__, 2) . '/includes/footer.php'; ?>
<script src="/prototipe/js/admin.js" defer></script>
