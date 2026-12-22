<?php
declare(strict_types=1);

// PROTOTIPE. Katalog tiga varian di / dan panel admin di /admin, khusus server lokal.
// Perintah menjalankan ada di README.md.
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$jalur = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'));

function kirim_berkas(string $berkas): never
{
    $jenis = ['css' => 'text/css', 'js' => 'text/javascript', 'webp' => 'image/webp', 'woff2' => 'font/woff2', 'svg' => 'image/svg+xml', 'mp4' => 'video/mp4', 'webm' => 'video/webm'];

    if (!is_file($berkas)) {
        http_response_code(404);
        exit;
    }

    $ukuran = (int) filesize($berkas);
    [$dari, $sampai] = [0, $ukuran - 1];
    header('Content-Type: ' . $jenis[pathinfo($berkas, PATHINFO_EXTENSION)]);
    header('X-Content-Type-Options: nosniff');
    header('Accept-Ranges: bytes');

    // Range dibutuhkan pemutar video untuk menggeser posisi (wajib di Safari).
    if (preg_match('/^bytes=(\d*)-(\d*)$/D', $_SERVER['HTTP_RANGE'] ?? '', $r) === 1 && $r[1] . $r[2] !== '') {
        $dari = $r[1] === '' ? max(0, $ukuran - (int) $r[2]) : (int) $r[1];
        $sampai = $r[1] === '' || $r[2] === '' ? $ukuran - 1 : min((int) $r[2], $ukuran - 1);

        if ($dari > $sampai) {
            http_response_code(416);
            header("Content-Range: bytes */$ukuran");
            exit;
        }

        http_response_code(206);
        header("Content-Range: bytes $dari-$sampai/$ukuran");
    }

    header('Content-Length: ' . ($sampai - $dari + 1));
    $h = fopen($berkas, 'rb');
    fseek($h, $dari);

    for ($sisa = $sampai - $dari + 1; $sisa > 0 && !feof($h) && !connection_aborted();) {
        $potong = (string) fread($h, min(262144, $sisa));
        $sisa -= strlen($potong);
        echo $potong;
        flush();
    }

    exit;
}

// Hanya aset publik yang dilayani; storage/ dan config/ asli tidak pernah terbuka.
if (preg_match('#^/(assets|prototipe)/(css|js|fonts|img)/[a-z0-9.-]+\.(css|js|woff2|svg)$#D', $jalur) === 1) {
    kirim_berkas(dirname(__DIR__) . $jalur);
}

if (preg_match('#^/media/listings/contoh/(akun-\d+\.webp)$#D', $jalur, $c) === 1) {
    kirim_berkas(__DIR__ . '/gambar/' . $c[1]);
}

if (preg_match('#^/media/(listings/\d{4}/\d{2}/[a-f0-9]{32}\.webp)$#D', $jalur, $c) === 1) {
    kirim_berkas(__DIR__ . '/simpanan/' . $c[1]);
}

if ($jalur === '/video/contoh.mp4') {
    kirim_berkas(__DIR__ . '/gambar/contoh.mp4');
}

if (preg_match('#^/video/([a-f0-9]{32}\.(mp4|webm))$#D', $jalur, $c) === 1) {
    kirim_berkas(__DIR__ . '/simpanan/video/' . $c[1]);
}

require __DIR__ . '/simpan.php';

if ($jalur === '/') {
    require __DIR__ . '/halaman.php';
    exit;
}

// Server publik (tunnel) hanya menampilkan katalog: admin prototipe tidak memakai login.
if (getenv('PROTOTIPE_PUBLIK') === '1') {
    http_response_code(404);
    exit('Tidak ditemukan.');
}

p_sesi();

$rute = [
    '#^/admin/?$#D' => 'index',
    '#^/admin/akun/baru$#D' => 'tambah',
    '#^/admin/akun/(\d+)/(edit|hapus|status)$#D' => null,
];

foreach ($rute as $pola => $nama) {
    if (preg_match($pola, $jalur, $c) === 1) {
        $id = (int) ($c[1] ?? 0);
        require __DIR__ . '/admin/' . ($nama ?? $c[2]) . '.php';
        exit;
    }
}

if ($jalur === '/admin/login' || $jalur === '/admin/logout') {
    flash('info', 'Prototipe ini tidak memakai login. Di website asli, tombol Keluar tetap berfungsi seperti biasa.');
    redirect('/admin');
}

http_response_code(404);
exit('Tidak ditemukan.');
