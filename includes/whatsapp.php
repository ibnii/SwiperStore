<?php
declare(strict_types=1);

function normalisasi_nomor_wa(string $mentah): string
{
    $angka = preg_replace('/[\s\-()+]/', '', $mentah) ?? '';

    if ($angka === '' || preg_match('/^\d+$/D', $angka) !== 1) {
        throw new InvalidArgumentException('Nomor WhatsApp tidak valid');
    }

    $normal = str_starts_with($angka, '0') ? '62' . substr($angka, 1) : $angka;

    if (!str_starts_with($normal, '62') || strlen($normal) < 10 || strlen($normal) > 15) {
        throw new InvalidArgumentException('Nomor WhatsApp tidak valid');
    }

    return $normal;
}

/** Link ditulis terakhir, supaya WhatsApp menampilkan pratinjau foto akunnya. */
function pesan_wa(array $akun): string
{
    return "Halo min, saya ingin membeli akun ini:\n"
        . $akun['judul'] . ' (' . $akun['kode'] . ")\n"
        . 'Harga: ' . rupiah($akun['harga']) . "\n"
        . URL_APLIKASI . '/akun/' . $akun['kode'];
}

function url_wa(string $nomor, array $akun): string
{
    return 'https://wa.me/' . normalisasi_nomor_wa($nomor)
        . '?text=' . rawurlencode(pesan_wa($akun));
}
