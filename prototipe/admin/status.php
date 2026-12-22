<?php
declare(strict_types=1);

// PROTOTIPE. Turunan halaman admin asli dengan penyimpanan contoh (lihat simpan.php).

if (!is_post()) {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode tidak diizinkan.');
}

if (!csrf_valid()) {
    http_response_code(400);
    exit('Sesi formulir tidak valid.');
}

$akun = $id > 0 ? p_ambil($id) : null;

if ($akun === null) {
    flash('gagal', 'Akun tidak ditemukan.');
    redirect('/admin');
}

$terjual = input($_POST, 'terjual') === '1';
p_atur_terjual($id, $terjual);

flash(
    'sukses',
    'Akun ' . $akun['kode'] . ($terjual ? ' ditandai terjual.' : ' ditandai tersedia.'),
);
redirect('/admin');
