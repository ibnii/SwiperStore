<?php
declare(strict_types=1);

// Pencarian akun dan sorotan kata yang dicari, dipakai katalog dan panel admin.
const CARI_MAKS = 80;
const SOROT_MIN_HURUF = 2;
const CUPLIKAN_BATAS = 50;
const CUPLIKAN_SEBELUM = 30;

/** Setiap kata harus cocok, tetapi urutannya bebas: "conqueror glacier" menemukan "Glacier … Conqueror". */
function kata_cari(string $cari): array
{
    $kata = preg_split('/\s+/u', mb_strtolower($cari, 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return array_values(array_unique($kata));
}

/** "swp10", "swp-10", dan "10" sama-sama berarti SWP-0010. */
function kode_dari_kata(string $kata): ?string
{
    return preg_match('/^(?:swp-?)?0*(\d{1,9})$/Di', $kata, $cocok) === 1
        ? sprintf('SWP-%04d', (int) $cocok[1])
        : null;
}

/** Potongan WHERE dan parameternya. Nama kolom ditulis di kode, bukan dari pengunjung. */
function kondisi_cari(array $kata, array $kolom): array
{
    $kondisi = [];
    $parameter = [];

    foreach ($kata as $satu) {
        $pilihan = [];

        foreach ($kolom as $nama) {
            $pilihan[] = "{$nama} ILIKE ? ESCAPE '\\'";
            $parameter[] = '%' . addcslashes($satu, '\\%_') . '%';
        }

        $kode = kode_dari_kata($satu);

        if ($kode !== null) {
            $pilihan[] = 'kode = ?';
            $parameter[] = $kode;
        }

        $kondisi[] = '(' . implode(' OR ', $pilihan) . ')';
    }

    return [implode(' AND ', $kondisi), $parameter];
}

/** Kata yang berdampingan jadi satu sorotan. Satu huruf tidak disorot, karena hampir semua kata ikut menyala. */
function pola_sorot(array $kata): ?string
{
    $kata = array_filter($kata, static fn (string $satu): bool => mb_strlen($satu, 'UTF-8') >= SOROT_MIN_HURUF);

    foreach ($kata as $satu) {
        if (stripos($satu, 'swp') === 0 && kode_dari_kata($satu) !== null) {
            $kata[] = kode_dari_kata($satu);
        }
    }

    if ($kata === []) {
        return null;
    }

    usort($kata, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

    $pilihan = '(?:' . implode('|', array_map(static fn (string $satu): string => preg_quote($satu, '/'), $kata)) . ')';

    return "/({$pilihan}(?:\\s+{$pilihan})*)/iu";
}

/** HTML aman dari teks biasa, dengan kata yang dicari ditandai. */
function sorot(string $teks, array $kata): string
{
    $pola = pola_sorot($kata);
    $potongan = $pola === null ? false : preg_split($pola, $teks, -1, PREG_SPLIT_DELIM_CAPTURE);

    if ($potongan === false) {
        return e($teks);
    }

    // Potongan ganjil adalah kata yang cocok.
    foreach ($potongan as $urutan => $isi) {
        $potongan[$urutan] = $urutan % 2 === 1 ? '<mark class="sorot">' . e($isi) . '</mark>' : e($isi);
    }

    return implode('', $potongan);
}

/** Teks panjang dimulai di dekat kata yang cocok, supaya sorotannya tidak tersembunyi di baris yang terpotong. */
function cuplikan(string $teks, array $kata): string
{
    $pola = pola_sorot($kata);

    if ($pola === null || preg_match($pola, $teks, $cocok, PREG_OFFSET_CAPTURE) !== 1) {
        return $teks;
    }

    $sebelum = substr($teks, 0, $cocok[0][1]);

    if (mb_strlen($sebelum, 'UTF-8') <= CUPLIKAN_BATAS) {
        return $teks;
    }

    // Kata yang ikut terpotong di depan dibuang.
    $sebelum = preg_replace('/^\S*\s+/u', '', mb_substr($sebelum, -CUPLIKAN_SEBELUM, null, 'UTF-8'));

    return '…' . $sebelum . substr($teks, $cocok[0][1]);
}

/** Kata yang hanya ada di deskripsi, supaya kartu bisa menunjukkan kenapa akunnya ditemukan. */
function kata_di_deskripsi(array $akun, array $kata): array
{
    return array_values(array_filter(
        $kata,
        static fn (string $satu): bool => mb_stripos($akun['judul'] . ' ' . $akun['kode'], $satu) === false
            && mb_stripos($akun['deskripsi'], $satu) !== false,
    ));
}
