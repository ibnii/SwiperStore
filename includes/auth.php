<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

// Sesi hanya untuk area admin; pengunjung katalog tidak membutuhkannya.
mulai_sesi();

function wajib_admin(): array
{
    global $pdo;

    $admin = sesi_admin_saat_ini($pdo);

    if ($admin === null) {
        $tujuan = $_SERVER['REQUEST_URI'] ?? '/admin';

        if (is_post()) {
            // Alamat status hanya menerima POST, jadi setelah masuk yang dibuka halaman akunnya.
            $tujuan = preg_replace('#^(/admin/akun/\d+)/status(?=\?|$)#', '$1/edit', $tujuan) ?? '/admin';
            flash('gagal', 'Sesi sudah berakhir, jadi perubahan terakhir belum tersimpan. Masuk lalu ulangi.');
        }

        $_SESSION['tujuan_setelah_masuk'] = $tujuan;
        redirect('/admin/login');
    }

    return $admin;
}
