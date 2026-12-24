<?php
declare(strict_types=1);

require_once __DIR__ . '/akun.php';

const JUDUL_DAFTAR_ADMIN = 'Katalog Akun — Swiper Store';

/** Filter daftar dari URL, ikut dibawa ke semua halaman admin supaya daftar tidak kembali ke awal. */
function filter_admin(): array
{
    return [
        'status' => normalkan_status(input($_GET, 'status', 'semua')),
        'q' => mb_substr(trim(input($_GET, 'q', '')), 0, CARI_MAKS, 'UTF-8'),
        'sort' => normalkan_sort_admin(input($_GET, 'sort', 'terbaru')),
        'halaman' => normalkan_halaman(input($_GET, 'page', '1')),
    ];
}

function tautan_admin(array $filter, string $jalur = '/admin'): string
{
    $kueri = [];

    if ($filter['status'] !== 'semua') {
        $kueri['status'] = $filter['status'];
    }

    if ($filter['q'] !== '') {
        $kueri['q'] = $filter['q'];
    }

    if ($filter['sort'] !== 'terbaru') {
        $kueri['sort'] = $filter['sort'];
    }

    if ($filter['halaman'] > 1) {
        $kueri['page'] = (string) $filter['halaman'];
    }

    return $jalur . ($kueri === [] ? '' : '?' . http_build_query($kueri));
}

/** Dibungkus fungsi supaya variabel tiap tab tidak saling menimpa. */
function tampil_halaman_daftar(PDO $pdo, array $filter): void
{
    $hasil = daftar_akun_admin($pdo, $filter);
    $filter['halaman'] = $hasil['halaman'];

    require __DIR__ . '/../admin/_halaman_daftar.php';
}
