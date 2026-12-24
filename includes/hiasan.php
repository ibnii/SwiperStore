<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/hiasan.php';

/** Tema dianggap ada kalau foldernya lengkap, jadi menghapus foldernya cukup untuk mencopotnya. */
function ada_tema_hiasan(string $tema): bool
{
    $folder = __DIR__ . '/../assets/hiasan/' . $tema;

    return preg_match('/^[a-z0-9-]+$/D', $tema) === 1
        && is_file($folder . '/gaya.css')
        && is_file($folder . '/tema.js');
}

/** Nama tema untuk satu hari ('TTTT-BB-HH'), atau null kalau katalog tampil polos. */
function tema_hiasan(array $jadwal, string $hari, string $paksa = ''): ?string
{
    if ($paksa === 'mati') {
        return null;
    }

    if (ada_tema_hiasan($paksa)) {
        return $paksa;
    }

    foreach ($jadwal as ['tema' => $tema, 'dari' => $dari, 'sampai' => $sampai]) {
        // Tanggal tanpa tahun dibandingkan dengan bulan dan harinya saja.
        $kini = substr($hari, -strlen($dari));
        $cocok = $dari <= $sampai
            ? $kini >= $dari && $kini <= $sampai
            : $kini >= $dari || $kini <= $sampai;

        if ($cocok && ada_tema_hiasan($tema)) {
            return $tema;
        }
    }

    return null;
}

/** Tema hari ini. ?hiasan=<tema> untuk pratinjau di luar tanggalnya, ?hiasan=mati untuk melihat tanpa hiasan. */
function hiasan_aktif(): ?string
{
    return tema_hiasan(JADWAL_HIASAN, date('Y-m-d'), input($_GET, 'hiasan'));
}
