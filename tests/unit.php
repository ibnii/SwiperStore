<?php
declare(strict_types=1);

// Tes fungsi murni, tanpa database: php tests/unit.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_MULAI', true);

require_once __DIR__ . '/../config/aplikasi.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/akun.php';
require_once __DIR__ . '/../includes/whatsapp.php';
require_once __DIR__ . '/../includes/hiasan.php';
require_once __DIR__ . '/../includes/batas_login.php';

$gagal = 0;

function cek(string $nama, mixed $harus, callable $jalankan): void
{
    global $gagal;

    try {
        $dapat = $jalankan();
    } catch (Throwable $e) {
        $dapat = $e::class . ': ' . $e->getMessage();
    }

    if ($dapat === $harus) {
        echo "LOLOS  {$nama}\n";
        return;
    }

    $gagal++;
    echo "GAGAL  {$nama}\n       harus " . var_export($harus, true) . "\n       dapat " . var_export($dapat, true) . "\n";
}

function isian(array $ubah = []): array
{
    return $ubah + [
        'judul' => 'M416 Glacier Conqueror',
        'deskripsi' => 'Skin lengkap, tier Conqueror.',
        'harga' => '1.500.000',
        'tautan_video' => 'https://youtu.be/dQw4w9WgXcQ',
    ];
}

/* Harga */
$harga = static fn (string $teks): callable => static fn () => validasi_akun(isian(['harga' => $teks]));
cek('harga dengan titik ribuan', 1500000, static fn () => $harga('1.500.000')()['data']['harga']);
cek('harga tanpa titik', 1500000, static fn () => $harga('1500000')()['data']['harga']);

foreach (['1.50', '1,5', '-5', '0', '1000000001', '', 'abc'] as $salah) {
    cek("harga '{$salah}' ditolak", true, static fn () => isset($harga($salah)()['errors']['harga']));
}

cek('filter harga menerima tulisan Rp', 1500000, static fn () => normalkan_harga_filter('Rp1.500.000'));
cek('filter harga nol berarti tanpa batas', null, static fn () => normalkan_harga_filter('0'));
cek('titik ribuan', '1.500.000', static fn () => titik_ribuan('1500000'));

/* Video */
$sematan = static fn (string $url): callable => static fn () => normalisasi_video($url)['sematan'] ?? null;
$youtube = 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?rel=0&playsinline=1';
cek('video youtu.be', $youtube, $sematan('https://youtu.be/dQw4w9WgXcQ?si=abc'));
cek('video YouTube Shorts', $youtube, $sematan('https://www.youtube.com/shorts/dQw4w9WgXcQ'));
cek('video TikTok', 'https://www.tiktok.com/player/v1/7123456789012345678?rel=0', $sematan('https://www.tiktok.com/@toko/video/7123456789012345678'));
cek('video Google Drive', 'https://drive.google.com/file/d/1AbCdEfGhIjKlMn/preview', $sematan('https://drive.google.com/file/d/1AbCdEfGhIjKlMn/view?usp=sharing'));

foreach (['http://youtu.be/dQw4w9WgXcQ', 'https://contoh.com/video', 'https://youtube.com.contoh.com/watch?v=dQw4w9WgXcQ', 'javascript:alert(1)'] as $asing) {
    cek("video {$asing} ditolak", null, $sematan($asing));
}

/* Rasio video */
$oembed = static fn (int $lebar, int $tinggi): string => json_encode(['width' => $lebar, 'height' => $tinggi]);
cek('rasio 4:3', 1.333, static fn () => rasio_dari_ukuran(1920, 1440));
cek('rasio ukuran nol atau terlalu pipih tidak terbaca', [null, null], static fn () => [rasio_dari_ukuran(0, 1080), rasio_dari_ukuran(4000, 100)]);
cek('YouTube mendatar 4:3', 1.333, static fn () => rasio_youtube($oembed(1920, 1440), ''));
cek('YouTube tegak 9:16', 0.562, static fn () => rasio_youtube($oembed(1080, 1920), $oembed(1920, 1080)));
cek('YouTube tegak 3:4 tidak terbaca 4:3', 0.75, static fn () => rasio_youtube($oembed(1080, 1920), $oembed(1920, 1440)));
cek('YouTube tegak tanpa jawaban kedua', 0.563, static fn () => rasio_youtube($oembed(1080, 1920), ''));
cek('YouTube menolak menjawab', null, static fn () => rasio_youtube('Not Found', ''));
cek('rasio TikTok dianggap tegak', 0.563, static fn () => baca_rasio_video('https://www.tiktok.com/@toko/video/7123456789012345678'));
cek('situs lain tidak pernah dibuka', null, static fn () => baca_rasio_video('https://contoh.com/video'));

/* Pencarian */
cek('kata dipisah, huruf kecil, tanpa ganda', ['glacier', 'm416'], static fn () => kata_cari("  Glacier   M416 glacier\n"));
cek('pencarian kosong', [], static fn () => kata_cari('   '));
cek('setiap kata harus cocok di salah satu kolom', [
    "(judul ILIKE ? ESCAPE '\\' OR kode ILIKE ? ESCAPE '\\') AND (judul ILIKE ? ESCAPE '\\' OR kode ILIKE ? ESCAPE '\\')",
    ['%glacier%', '%glacier%', '%50\\%%', '%50\\%%'],
], static fn () => kondisi_cari(['glacier', '50%'], ['judul', 'kode']));

foreach (['swp10', 'swp-10', '10', 'swp-0010'] as $kode) {
    cek("'{$kode}' dikenali sebagai kode", 'SWP-0010', static fn () => kode_dari_kata($kode));
}

cek('kata biasa bukan kode', null, static fn () => kode_dari_kata('m416'));

/* Sorotan */
cek('sorot mempertahankan huruf asli', 'Skin <mark class="sorot">Glacier</mark> Max', static fn () => sorot('Skin Glacier Max', ['glacier']));
cek('kata yang berdampingan menjadi satu sorotan', '<mark class="sorot">M416 Glacier</mark> Max <mark class="sorot">M416</mark>', static fn () => sorot('M416 Glacier Max M416', ['glacier', 'm416']));
cek('sorot tanpa kata sama dengan escape', 'A &amp; B', static fn () => sorot('A & B', []));
cek('sorot tidak membuka celah HTML', '&lt;b&gt;<mark class="sorot">amp</mark>&amp;&lt;/b&gt;', static fn () => sorot('<b>amp&</b>', ['amp']));
cek('kata berupa HTML ikut di-escape', '<mark class="sorot">&lt;b&gt;</mark>x', static fn () => sorot('<b>x', ['<b>']));
cek('kata terpanjang menang', '<mark class="sorot">Glacier</mark>', static fn () => sorot('Glacier', ['gla', 'glacier']));
cek('karakter regex dianggap biasa', '<mark class="sorot">50%+</mark> (x)', static fn () => sorot('50%+ (x)', ['50%+']));
cek('satu huruf tidak disorot', 'banana', static fn () => sorot('banana', ['a']));
cek('kode singkat menyorot kode penuh', '<mark class="sorot">SWP-0010</mark>', static fn () => sorot('SWP-0010', ['swp10']));

$panjang = 'Akun lama dengan banyak skin langka dan rank tinggi sejak musim pertama, bonus M416 Glacier level tujuh.';
cek('cuplikan dimulai di dekat kata yang cocok', true, static function () use ($panjang): bool {
    $hasil = cuplikan($panjang, ['glacier']);

    return str_starts_with($hasil, '…') && mb_stripos($hasil, 'Glacier') < 40 && str_ends_with($hasil, 'level tujuh.');
});
cek('cuplikan tidak memotong kata pertama', true, static fn () => preg_match('/^…(\S+)/u', cuplikan($panjang, ['glacier']), $c) === 1 && preg_match('/\b' . $c[1] . '\b/u', $panjang) === 1);
cek('kata di awal teks tidak dipotong', $panjang, static fn () => cuplikan($panjang, ['akun']));

/* Media */
cek('jalur gambar normal', true, static fn () => jalur_media_aman('listings/2026/12/ab12.webp'));
cek('jalur gambar pratinjau link', true, static fn () => jalur_media_aman('listings/2026/12/ab12-bagikan.jpg'));

foreach (['listings/../config/x.webp', '../x.webp', 'listings/x.php', 'listings/.x.webp', 'lain/x.webp', 'listings/x.jpg'] as $bahaya) {
    cek("jalur {$bahaya} ditolak", false, static fn () => jalur_media_aman($bahaya));
}

cek('nama gambar kecil', 'listings/2026/12/ab12-kecil.webp', static fn () => jalur_kecil('listings/2026/12/ab12.webp'));
cek('nama gambar pratinjau', 'listings/2026/12/ab12-bagikan.jpg', static fn () => jalur_bagikan('listings/2026/12/ab12.webp'));

// Piksel 1 2 / 3 4 yang disimpan kamera, dan hasil yang benar untuk tiap nilai Orientation EXIF.
foreach ([1 => '1234', 2 => '2143', 3 => '4321', 4 => '3412', 5 => '1324', 6 => '3142', 7 => '4231', 8 => '2413'] as $orientasi => $benar) {
    cek("orientasi foto {$orientasi}", $benar, static function () use ($orientasi): string {
        $gambar = imagecreatetruecolor(2, 2);

        foreach ([[0, 0, 1], [1, 0, 2], [0, 1, 3], [1, 1, 4]] as [$x, $y, $warna]) {
            imagesetpixel($gambar, $x, $y, $warna);
        }

        $hasil = putar_orientasi($gambar, $orientasi);

        return imagecolorat($hasil, 0, 0) . imagecolorat($hasil, 1, 0) . imagecolorat($hasil, 0, 1) . imagecolorat($hasil, 1, 1);
    });
}

/* Data terstruktur */
cek('JSON-LD tidak bisa menutup tag script', false, static fn () => str_contains(json_ld(['name' => '</script><b>']), '</script><b>'));

/* WhatsApp */
cek('nomor 08 menjadi 628', '6281234567890', static fn () => normalisasi_nomor_wa('0812-3456-7890'));

$dibeli = ['kode' => 'SWP-0012', 'judul' => 'M416 Glacier & AWM 100% #1', 'harga' => 1500000];
$pesan_beli = "Halo min, saya ingin membeli akun ini:\nM416 Glacier & AWM 100% #1 (SWP-0012)\nHarga: Rp1.500.000\n" . URL_APLIKASI . '/akun/SWP-0012';
cek('pesan beli berisi judul, kode, harga, dan link', $pesan_beli, static fn () => pesan_wa($dibeli));
cek('pesan sampai utuh walau judulnya berisi & % #', $pesan_beli, static function () use ($dibeli): string {
    parse_str((string) parse_url(url_wa('0812-3456-7890', $dibeli), PHP_URL_QUERY), $kueri);

    return $kueri['text'];
});

/* Perangkat yang pernah masuk */
$tanda = static fn (): string => tanda_perangkat('Pemilik@Toko.id', 'hash-sekarang', str_repeat('a', 32));
cek('tanda perangkat dikenali, huruf besar email diabaikan', true, static fn () => perangkat_dikenal($tanda(), 'pemilik@toko.id', 'hash-sekarang'));
cek('tanda hangus setelah kata sandi diganti', false, static fn () => perangkat_dikenal($tanda(), 'pemilik@toko.id', 'hash-baru'));
cek('tanda tidak berlaku untuk email lain', false, static fn () => perangkat_dikenal($tanda(), 'lain@toko.id', 'hash-sekarang'));
cek('tanda untuk email tanpa akun ditolak', false, static fn () => perangkat_dikenal(tanda_perangkat('x@toko.id', '', str_repeat('a', 32)), 'x@toko.id', ''));

foreach (['', '.', 'abc', str_repeat('a', 32), str_repeat('a', 32) . '.' . str_repeat('0', 64)] as $palsu) {
    cek("tanda palsu '" . substr($palsu, 0, 40) . "' ditolak", false, static fn () => perangkat_dikenal($palsu, 'pemilik@toko.id', 'hash-sekarang'));
}

/* Hiasan hari besar */
$jadwal = [
    ['tema' => 'natal', 'dari' => '12-18', 'sampai' => '12-26'],
];
$hiasan = static fn (string $hari, array $daftar, string $paksa = ''): callable => static fn () => tema_hiasan($daftar, $hari, $paksa);
cek('hiasan tampil sejak hari pertama', 'natal', $hiasan('2026-12-18', $jadwal));
cek('hiasan masih tampil di hari terakhir', 'natal', $hiasan('2026-12-26', $jadwal));
cek('hiasan belum tampil sehari sebelumnya', null, $hiasan('2026-12-17', $jadwal));
cek('hiasan hilang sehari sesudahnya', null, $hiasan('2026-12-27', $jadwal));
cek('tanggal tanpa tahun berulang tiap tahun', 'natal', $hiasan('2031-12-20', $jadwal));

$sekali = [['tema' => 'natal', 'dari' => '2027-02-01', 'sampai' => '2027-02-08']];
cek('tanggal dengan tahun tampil di tahun itu', 'natal', $hiasan('2027-02-06', $sekali));
cek('tanggal dengan tahun tidak berulang', null, $hiasan('2028-02-06', $sekali));

$lintas = [['tema' => 'natal', 'dari' => '12-30', 'sampai' => '01-02']];
cek('rentang melewati tahun baru, sisi Desember', 'natal', $hiasan('2026-12-31', $lintas));
cek('rentang melewati tahun baru, sisi Januari', 'natal', $hiasan('2027-01-02', $lintas));
cek('rentang melewati tahun baru, di luarnya', null, $hiasan('2027-01-03', $lintas));

cek('jadwal kosong berarti tanpa hiasan', null, $hiasan('2026-12-24', []));
cek('tema yang foldernya sudah dihapus dilewati', 'natal', $hiasan('2026-12-24', [['tema' => 'sudah-dihapus', 'dari' => '12-01', 'sampai' => '12-31'], ...$jadwal]));
cek('pratinjau di luar tanggal', 'natal', $hiasan('2026-07-01', $jadwal, 'natal'));
cek('pratinjau tanpa hiasan', null, $hiasan('2026-12-24', $jadwal, 'mati'));
cek('pratinjau tema yang tidak ada diabaikan', 'natal', $hiasan('2026-12-24', $jadwal, 'tidak-ada'));
cek('pratinjau tidak bisa keluar dari folder hiasan', null, $hiasan('2026-07-01', $jadwal, '../css'));

foreach (JADWAL_HIASAN as ['tema' => $tema, 'dari' => $dari, 'sampai' => $sampai]) {
    cek("jadwal {$tema} punya tema dan tanggal yang benar", true, static fn () => ada_tema_hiasan($tema)
        && strlen($dari) === strlen($sampai)
        && preg_match('/^(?:\d{4}-)?(?:0[1-9]|1[0-2])-(?:0[1-9]|[12]\d|3[01])$/D', $dari) === 1
        && preg_match('/^(?:\d{4}-)?(?:0[1-9]|1[0-2])-(?:0[1-9]|[12]\d|3[01])$/D', $sampai) === 1);
}

echo $gagal === 0 ? "Semua lolos.\n" : "{$gagal} gagal.\n";
exit($gagal === 0 ? 0 : 1);
