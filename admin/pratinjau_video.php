<?php
declare(strict_types=1);

// Dipanggil admin.js: mengubah URL video menjadi alamat pemutar dengan aturan yang sama seperti saat menyimpan.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/video.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (sesi_admin_saat_ini($pdo) === null) {
    http_response_code(401);
    exit(json_encode(['galat' => 'Sesi admin sudah berakhir. Masuk lagi untuk melihat video.']));
}

$tautan = input($_GET, 'tautan');
$video = normalisasi_video(urai_tautan_video($tautan));

if ($video === null) {
    http_response_code(422);
    exit(json_encode(['galat' => galat_tautan_video($tautan)]));
}

echo json_encode([
    'penyedia' => $video['penyedia'],
    'label' => label_penyedia($video['penyedia']),
    'sematan' => $video['sematan'],
    'rasio' => baca_rasio_video($video['tautan']),
]);
