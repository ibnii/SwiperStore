<?php
declare(strict_types=1);

// PROTOTIPE. Pengganti database: satu file JSON di prototipe/simpanan/.
// Validasi, konversi gambar, dan aturan video memakai fungsi asli project.
if (!defined('APP_MULAI')) {
    define('APP_MULAI', true);
}

require_once dirname(__DIR__) . '/config/aplikasi.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/akun.php';

date_default_timezone_set(ZONA_WAKTU);

const P_FOLDER = __DIR__ . '/simpanan';
const P_VIDEO_MAKS = 100 * 1024 * 1024;
const P_TOTAL_MAKS = 1024 * 1024 * 1024;

function p_sesi(): void
{
    if (!is_dir(P_FOLDER . '/sesi')) {
        mkdir(P_FOLDER . '/sesi', 0750, true);
    }

    session_save_path(P_FOLDER . '/sesi');
    session_name('PROTOTIPE');
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
}

function p_awal(): array
{
    $baris = [];

    foreach (require __DIR__ . '/contoh.php' as $i => $c) {
        $id = $i + 1;
        $baris[] = [
            'id' => $id,
            'kode' => sprintf('SWP-%04d', $id),
            'judul' => $c[0],
            'harga' => $c[1],
            'terjual' => $c[2],
            'deskripsi' => $c[3],
            'penyedia_video' => 'berkas',
            'tautan_video' => '/video/contoh.mp4',
            'jalur_gambar' => "listings/contoh/akun-$id.webp",
        ];
    }

    return ['berikut' => count($baris) + 1, 'akun' => $baris];
}

/** Menjalankan perubahan di bawah satu kunci berkas agar aman dari klik ganda. */
function p_ubah(callable $aksi): mixed
{
    $h = fopen(P_FOLDER . '/akun.json', 'c+');
    flock($h, LOCK_EX);

    try {
        $isi = (string) stream_get_contents($h);
        $data = $isi === '' ? p_awal() : json_decode($isi, true, 512, JSON_THROW_ON_ERROR);
        $hasil = $aksi($data);
        $baru = json_encode($data, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($baru !== $isi) {
            rewind($h);
            ftruncate($h, 0);
            fwrite($h, $baru);
        }

        return $hasil;
    } finally {
        fclose($h);
    }
}

function p_semua(): array
{
    return array_reverse(p_ubah(static fn (array &$d): array => $d['akun']));
}

function p_ambil(int $id): ?array
{
    foreach (p_semua() as $a) {
        if ($a['id'] === $id) {
            return $a;
        }
    }

    return null;
}

function p_daftar_admin(array $filter): array
{
    $status = normalkan_status((string) $filter['status']);
    $q = mb_substr(trim((string) $filter['q']), 0, CARI_MAKS);
    $semua = p_semua();
    $jual = static fn (array $l): int => count(array_filter($l, static fn (array $a): bool => $a['terjual']));
    $cocok = array_filter($semua, static fn (array $a): bool => $q === '' || mb_stripos($a['judul'] . ' ' . $a['kode'], $q) !== false);
    $items = array_values(array_filter($cocok, static fn (array $a): bool => $status === 'semua' || $a['terjual'] === ($status === 'terjual')));
    $halaman_total = max(1, (int) ceil(count($items) / AKUN_ADMIN_PER_HALAMAN));
    $halaman = min($filter['halaman'], $halaman_total);

    return [
        'items' => array_slice($items, ($halaman - 1) * AKUN_ADMIN_PER_HALAMAN, AKUN_ADMIN_PER_HALAMAN),
        'total' => count($items),
        'halaman' => $halaman,
        'total_halaman' => $halaman_total,
        'jumlah_tersedia' => count($cocok) - $jual($cocok),
        'jumlah_terjual' => $jual($cocok),
        'total_katalog' => count($semua),
        'jumlah_tersedia_katalog' => count($semua) - $jual($semua),
        'jumlah_terjual_katalog' => $jual($semua),
        'q' => $q,
    ];
}

function p_ada_berkas(string $nama): bool
{
    return is_array($_FILES[$nama] ?? null) && (int) $_FILES[$nama]['error'] !== UPLOAD_ERR_NO_FILE;
}

/** Admin prototipe bisa terbuka lewat tunnel tanpa login, jadi total unggahan dibatasi. */
function p_penuh(): bool
{
    $total = 0;

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(P_FOLDER, FilesystemIterator::SKIP_DOTS)) as $b) {
        $total += $b->getSize();
    }

    return $total + (int) ($_FILES['gambar']['size'] ?? 0) + (int) ($_FILES['video']['size'] ?? 0) > P_TOTAL_MAKS;
}

/** Konversi asli project, lalu hasilnya dipindah keluar dari storage/ asli. */
function p_simpan_gambar(array $berkas): string
{
    $g = simpan_gambar_akun($berkas);
    $tujuan = P_FOLDER . '/' . $g['jalur'];

    if (!is_dir(dirname($tujuan))) {
        mkdir(dirname($tujuan), 0750, true);
    }

    rename($g['path'], $tujuan);

    // rmdir hanya berhasil pada folder kosong, jadi unggahan asli tidak terpengaruh.
    @rmdir(dirname($g['path']));
    @rmdir(dirname($g['path'], 2));
    @rmdir(dirname($g['path'], 3));

    return $g['jalur'];
}

function p_galat_video(array $berkas): ?string
{
    $kode = (int) $berkas['error'];

    if ($kode === UPLOAD_ERR_INI_SIZE || $kode === UPLOAD_ERR_FORM_SIZE || (int) $berkas['size'] > P_VIDEO_MAKS) {
        return 'Ukuran video melebihi batas 100 MB.';
    }

    if ($kode !== UPLOAD_ERR_OK || !is_uploaded_file($berkas['tmp_name'])) {
        return 'Video gagal diunggah. Coba lagi.';
    }

    return p_ekstensi_video($berkas['tmp_name']) === null ? 'Format video harus MP4 atau WebM.' : null;
}

function p_ekstensi_video(string $path): ?string
{
    return match ((new finfo(FILEINFO_MIME_TYPE))->file($path)) {
        'video/mp4', 'video/x-m4v' => 'mp4',
        'video/webm' => 'webm',
        default => null,
    };
}

/**
 * Validasi dan simpan untuk tambah (lama = null) maupun edit.
 * Mengembalikan [errors, kode].
 */
function p_simpan(?array $lama): array
{
    ['data' => $data, 'errors' => $errors] = validasi_akun($_POST);
    $ada_gambar = p_ada_berkas('gambar');
    $ada_video = p_ada_berkas('video');
    $tautan_kosong = trim(input($_POST, 'tautan_video')) === '';

    if ($ada_video) {
        unset($errors['tautan_video']);
        $galat = p_galat_video($_FILES['video']);

        if ($galat !== null) {
            $errors['video'] = $galat;
        }
    } elseif ($tautan_kosong && ($lama['penyedia_video'] ?? '') === 'berkas') {
        unset($errors['tautan_video']);
        $data['penyedia_video'] = 'berkas';
        $data['tautan_video'] = $lama['tautan_video'];
    } elseif ($tautan_kosong) {
        $errors['tautan_video'] = 'Tempel URL video atau unggah file videonya.';
    }

    if ($ada_gambar && (int) $_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
        $errors['gambar'] = galat_upload($_FILES['gambar']);
    } elseif (!$ada_gambar && $lama === null) {
        $errors['gambar'] = 'Thumbnail wajib diunggah.';
    }

    if (($ada_gambar || $ada_video) && p_penuh()) {
        $errors[$ada_video ? 'video' : 'gambar'] = 'Ruang unggahan prototipe sudah penuh. Hapus isi folder simpanan dulu.';
    }

    if ($errors !== []) {
        return [$errors, null];
    }

    try {
        $data['jalur_gambar'] = $ada_gambar ? p_simpan_gambar($_FILES['gambar']) : $lama['jalur_gambar'];
    } catch (RuntimeException $e) {
        return [['gambar' => $e->getMessage()], null];
    }

    if ($ada_video) {
        if (!is_dir(P_FOLDER . '/video')) {
            mkdir(P_FOLDER . '/video', 0750, true);
        }

        $nama = bin2hex(random_bytes(16)) . '.' . p_ekstensi_video($_FILES['video']['tmp_name']);

        if (!move_uploaded_file($_FILES['video']['tmp_name'], P_FOLDER . '/video/' . $nama)) {
            return [['video' => 'Video gagal disimpan. Coba lagi.'], null];
        }

        $data['penyedia_video'] = 'berkas';
        $data['tautan_video'] = '/video/' . $nama;
    }

    $kode = p_ubah(static function (array &$d) use ($data, $lama): ?string {
        if ($lama === null) {
            $id = $d['berikut']++;
            $kode = sprintf('SWP-%04d', $id);
            $d['akun'][] = ['id' => $id, 'kode' => $kode] + $data;

            return $kode;
        }

        foreach ($d['akun'] as &$a) {
            if ($a['id'] === $lama['id']) {
                $a = array_merge($a, $data);

                return $a['kode'];
            }
        }

        return null;
    });

    return [[], $kode];
}

function p_atur_terjual(int $id, bool $terjual): void
{
    p_ubah(static function (array &$d) use ($id, $terjual): void {
        foreach ($d['akun'] as &$a) {
            if ($a['id'] === $id) {
                $a['terjual'] = $terjual;
            }
        }
    });
}

function p_hapus(int $id): void
{
    p_ubah(static function (array &$d) use ($id): void {
        $d['akun'] = array_values(array_filter($d['akun'], static fn (array $a): bool => $a['id'] !== $id));
    });
}
