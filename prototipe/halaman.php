<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/whatsapp.php';

$semua = array_map(static function (array $a): array {
    $a['gambar'] = url_media($a['jalur_gambar']);
    $a['video'] = $a['penyedia_video'] === 'berkas'
        ? ['jenis' => 'berkas', 'src' => $a['tautan_video']]
        : ['jenis' => 'sematan', 'src' => video_tersemat($a['penyedia_video'], $a['tautan_video'])['sematan'] ?? ''];

    return $a;
}, p_semua());
$daftar_varian = ['A' => 'Panggung', 'B' => 'Daftar Harga', 'C' => 'Cari Budget'];
$varian = strtoupper(input($_GET, 'variant', 'A'));
$varian = isset($daftar_varian[$varian]) ? $varian : 'A';

$q = mb_substr(trim(input($_GET, 'q')), 0, 80);
$status = in_array(input($_GET, 'status'), ['tersedia', 'terjual'], true) ? input($_GET, 'status') : 'semua';
$sort = in_array(input($_GET, 'sort'), ['termurah', 'termahal'], true) ? input($_GET, 'sort') : 'terbaru';

$items = array_values(array_filter($semua, static fn (array $a): bool =>
    ($q === '' || mb_stripos($a['judul'] . ' ' . $a['kode'], $q) !== false)
    && ($status === 'semua' || $a['terjual'] === ($status === 'terjual'))));

if ($sort !== 'terbaru') {
    usort($items, static fn (array $a, array $b): int => $sort === 'termurah' ? $a['harga'] <=> $b['harga'] : $b['harga'] <=> $a['harga']);
}

$jumlah_tersedia = count(array_filter($semua, static fn (array $a): bool => !$a['terjual']));
$jumlah_terjual = count($semua) - $jumlah_tersedia;

$terpilih = null;
foreach ($semua as $a) {
    if ($a['kode'] === input($_GET, 'akun')) {
        $terpilih = $a;
    }
}

function wa(array $akun): string
{
    return e(url_wa(NOMOR_WHATSAPP, $akun['kode']));
}

/** Thumbnail dengan tombol yang menggantinya menjadi video demo. */
function media(array $a, bool $malas = true): string
{
    return '<div class="media"><img src="' . e($a['gambar']) . '" alt="Thumbnail ' . e($a['judul']) . '" width="1280" height="720"' . ($malas ? ' loading="lazy"' : '') . '>'
        . '<button type="button" class="putar" data-jenis="' . $a['video']['jenis'] . '" data-src="' . e($a['video']['src']) . '" data-judul="Video demo ' . e($a['kode']) . '">'
        . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>Putar video demo</button></div>';
}

function berkas(string $nama): string
{
    return '/prototipe/' . $nama . '?v=' . filemtime(__DIR__ . '/' . $nama);
}

$kecil = strtolower($varian);
$kunci = array_keys($daftar_varian);
$posisi = (int) array_search($varian, $kunci, true);
$sebelum = $kunci[($posisi + 2) % 3];
$sesudah = $kunci[($posisi + 1) % 3];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>Prototipe <?= $varian ?>: <?= e($daftar_varian[$varian]) ?> | Swiper Store</title>
    <link rel="icon" href="/assets/img/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="<?= berkas('css/dasar.css') ?>">
    <link rel="stylesheet" href="<?= berkas("css/varian-$kecil.css") ?>">
</head>
<body class="varian-<?= $kecil ?>">
<a class="lewati" href="#konten">Lewati ke konten</a>
<?php require __DIR__ . "/varian-$kecil.php"; ?>
<nav class="pengalih" aria-label="Pengalih varian prototipe">
    <a href="/?variant=<?= $sebelum ?>" data-arah="ArrowLeft" aria-label="Varian sebelumnya: <?= e($daftar_varian[$sebelum]) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg></a>
    <span><b><?= $varian ?></b> <?= e($daftar_varian[$varian]) ?></span>
    <a href="/?variant=<?= $sesudah ?>" data-arah="ArrowRight" aria-label="Varian berikutnya: <?= e($daftar_varian[$sesudah]) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg></a>
</nav>
<script src="<?= berkas('js/prototipe.js') ?>" defer></script>
</body>
</html>
