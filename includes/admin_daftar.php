<?php
declare(strict_types=1);

require_once __DIR__ . '/akun.php';

/** Filter daftar dari URL, ikut dibawa ke semua halaman admin supaya daftar tidak kembali ke awal. */
function filter_admin(): array
{
    return [
        'status' => normalkan_status(input($_GET, 'status', 'semua')),
        'q' => mb_substr(trim(input($_GET, 'q', '')), 0, CARI_MAKS, 'UTF-8'),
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

    if ($filter['halaman'] > 1) {
        $kueri['page'] = (string) $filter['halaman'];
    }

    return $jalur . ($kueri === [] ? '' : '?' . http_build_query($kueri));
}
