<?php
declare(strict_types=1);

require_once __DIR__ . '/media.php';
require_once __DIR__ . '/video.php';

const AKUN_PER_HALAMAN = 12;
const AKUN_ADMIN_PER_HALAMAN = 20;
const JUDUL_MIN = 3;
const JUDUL_MAKS = 100;
const DESKRIPSI_MIN = 10;
const DESKRIPSI_MAKS = 5000;
const HARGA_MAKS = 1000000000;
const CARI_MAKS = 80;

class AkunTidakDitemukan extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Akun tidak ditemukan.');
    }
}

function escape_like(string $nilai): string
{
    return addcslashes($nilai, '\\%_');
}

function normalkan_status(string $status): string
{
    return in_array($status, ['tersedia', 'terjual'], true) ? $status : 'semua';
}

/** Harga dari kolom filter, boleh ditulis "Rp1.500.000". Kosong atau nol berarti tanpa batas. */
function normalkan_harga_filter(string $harga): ?int
{
    $digit = ltrim(preg_replace('/\D+/', '', $harga) ?? '', '0');

    if ($digit === '') {
        return null;
    }

    return strlen($digit) > 10 ? HARGA_MAKS : min((int) $digit, HARGA_MAKS);
}

function normalkan_sort(string $sort): string
{
    return in_array($sort, ['termurah', 'termahal'], true) ? $sort : 'terbaru';
}

/** Admin punya satu urutan tambahan yang tidak ada di katalog publik. */
function normalkan_sort_admin(string $sort): string
{
    return $sort === 'terlama' ? $sort : normalkan_sort($sort);
}

function urutan_sql(string $sort): string
{
    return match ($sort) {
        'termurah' => 'harga ASC, id ASC',
        'termahal' => 'harga DESC, id DESC',
        'terlama' => 'dibuat_pada ASC, id ASC',
        default => 'dibuat_pada DESC, id DESC',
    };
}

function normalkan_halaman(int|string $halaman): int
{
    $angka = (int) $halaman;

    return $angka > 0 ? $angka : 1;
}

function baris_akun(array $baris): array
{
    $baris['id'] = (int) $baris['id'];
    $baris['harga'] = (int) $baris['harga'];
    $baris['terjual'] = $baris['terjual'] === true
        || $baris['terjual'] === 't'
        || $baris['terjual'] === '1'
        || $baris['terjual'] === 1;

    return $baris;
}

function daftar_akun_publik(PDO $pdo, array $filter): array
{
    $cari = mb_substr(trim((string) ($filter['q'] ?? '')), 0, CARI_MAKS, 'UTF-8');
    $status = normalkan_status((string) ($filter['status'] ?? 'semua'));
    $sort = normalkan_sort((string) ($filter['sort'] ?? 'terbaru'));
    $halaman_diminta = normalkan_halaman($filter['halaman'] ?? 1);

    $kondisi = [];
    $parameter = [];

    if ($cari !== '') {
        $kondisi[] = "judul ILIKE ? ESCAPE '\\'";
        $parameter[] = '%' . escape_like($cari) . '%';
    }

    if ($status === 'tersedia') {
        $kondisi[] = 'terjual = FALSE';
    } elseif ($status === 'terjual') {
        $kondisi[] = 'terjual = TRUE';
    }

    if (($filter['harga_min'] ?? null) !== null) {
        $kondisi[] = 'harga >= ?';
        $parameter[] = $filter['harga_min'];
    }

    if (($filter['harga_maks'] ?? null) !== null) {
        $kondisi[] = 'harga <= ?';
        $parameter[] = $filter['harga_maks'];
    }

    $where = $kondisi === [] ? 'TRUE' : implode(' AND ', $kondisi);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM akun WHERE {$where}");
    $stmt->execute($parameter);
    $total = (int) $stmt->fetchColumn();
    $total_halaman = max(1, (int) ceil($total / AKUN_PER_HALAMAN));
    $halaman = min($halaman_diminta, $total_halaman);

    $urut = urutan_sql($sort);

    $stmt = $pdo->prepare(
        "SELECT id, kode, judul, deskripsi, harga, terjual, jalur_gambar, penyedia_video, tautan_video, dibuat_pada
         FROM akun
         WHERE {$where}
         ORDER BY {$urut}
         LIMIT " . AKUN_PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * AKUN_PER_HALAMAN),
    );
    $stmt->execute($parameter);
    $items = array_map('baris_akun', $stmt->fetchAll());

    return [
        'items' => $items,
        'total' => $total,
        'halaman' => $halaman,
        'total_halaman' => $total_halaman,
    ];
}

function ambil_akun_publik(PDO $pdo, string $kode): ?array
{
    if (!kode_akun_valid($kode)) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM akun WHERE kode = ? LIMIT 1');
    $stmt->execute([$kode]);
    $baris = $stmt->fetch();

    return $baris ? baris_akun($baris) : null;
}

function daftar_akun_admin(PDO $pdo, array $filter): array
{
    $status = normalkan_status((string) ($filter['status'] ?? 'semua'));
    $cari = mb_substr(trim((string) ($filter['q'] ?? '')), 0, CARI_MAKS, 'UTF-8');
    $halaman_diminta = normalkan_halaman($filter['halaman'] ?? 1);

    $urut = urutan_sql(normalkan_sort_admin((string) ($filter['sort'] ?? 'terbaru')));

    $hitung_katalog = $pdo->query(
        'SELECT COUNT(*) AS total, COUNT(*) FILTER (WHERE terjual) AS terjual FROM akun',
    )->fetch();

    $total_katalog = (int) ($hitung_katalog['total'] ?? 0);
    $terjual_katalog = (int) ($hitung_katalog['terjual'] ?? 0);

    $kondisi_cari = [];
    $parameter_cari = [];

    if ($cari !== '') {
        $pola = '%' . escape_like($cari) . '%';

        if (ctype_digit($cari)) {
            $kondisi_cari[] = "(judul ILIKE ? ESCAPE '\\' OR id = ? OR kode = ?)";
            $parameter_cari = [$pola, (int) $cari, sprintf('SWP-%04d', (int) $cari)];
        } else {
            $sql_cari = "(judul ILIKE ? ESCAPE '\\' OR kode ILIKE ? ESCAPE '\\'";
            $parameter_cari = [$pola, $pola];

            if (preg_match('/^swp-?0*(\d+)$/i', $cari, $cocok) === 1) {
                $sql_cari .= ' OR kode = ?';
                $parameter_cari[] = sprintf('SWP-%04d', (int) $cocok[1]);
            }

            $kondisi_cari[] = $sql_cari . ')';
        }
    }

    $where_cari = $kondisi_cari === [] ? 'TRUE' : implode(' AND ', $kondisi_cari);

    $stmt_hitung = $pdo->prepare(
        "SELECT COUNT(*) AS total, COUNT(*) FILTER (WHERE terjual) AS terjual
         FROM akun
         WHERE {$where_cari}",
    );
    $stmt_hitung->execute($parameter_cari);
    $hitung = $stmt_hitung->fetch();

    $total_hasil = (int) ($hitung['total'] ?? 0);
    $terjual_hasil = (int) ($hitung['terjual'] ?? 0);
    $tersedia_hasil = $total_hasil - $terjual_hasil;

    $kondisi = $kondisi_cari;
    $parameter = $parameter_cari;

    if ($status === 'tersedia') {
        $kondisi[] = 'terjual = FALSE';
    } elseif ($status === 'terjual') {
        $kondisi[] = 'terjual = TRUE';
    }

    $where = $kondisi === [] ? 'TRUE' : implode(' AND ', $kondisi);

    $total = match ($status) {
        'tersedia' => $tersedia_hasil,
        'terjual' => $terjual_hasil,
        default => $total_hasil,
    };

    $total_halaman = max(1, (int) ceil($total / AKUN_ADMIN_PER_HALAMAN));
    $halaman = min($halaman_diminta, $total_halaman);

    $stmt = $pdo->prepare(
        "SELECT * FROM akun
         WHERE {$where}
         ORDER BY {$urut}
         LIMIT " . AKUN_ADMIN_PER_HALAMAN . ' OFFSET ' . (($halaman - 1) * AKUN_ADMIN_PER_HALAMAN),
    );
    $stmt->execute($parameter);
    $items = array_map('baris_akun', $stmt->fetchAll());

    return [
        'items' => $items,
        'total' => $total,
        'halaman' => $halaman,
        'total_halaman' => $total_halaman,
        'jumlah_tersedia' => $tersedia_hasil,
        'jumlah_terjual' => $terjual_hasil,
        'total_katalog' => $total_katalog,
        'jumlah_tersedia_katalog' => $total_katalog - $terjual_katalog,
        'jumlah_terjual_katalog' => $terjual_katalog,
        'q' => $cari,
    ];
}

function ambil_akun(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM akun WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $baris = $stmt->fetch();

    return $baris ? baris_akun($baris) : null;
}

function validasi_akun(array $masukan): array
{
    $judul = trim((string) ($masukan['judul'] ?? ''));
    $deskripsi = trim((string) ($masukan['deskripsi'] ?? ''));
    $harga_mentah = trim((string) ($masukan['harga'] ?? ''));

    // Titik hanya diterima sebagai pemisah ribuan, jadi 1.50 tidak terbaca sebagai 150.
    if (preg_match('/^\d{1,3}(?:\.\d{3})+$/D', $harga_mentah) === 1) {
        $harga_mentah = str_replace('.', '', $harga_mentah);
    }

    $tautan = trim((string) ($masukan['tautan_video'] ?? ''));
    $terjual = isset($masukan['terjual']);
    $errors = [];

    $panjang_judul = mb_strlen($judul, 'UTF-8');

    if ($panjang_judul < JUDUL_MIN || $panjang_judul > JUDUL_MAKS) {
        $errors['judul'] = 'Judul harus 3–100 karakter.';
    }

    $panjang_deskripsi = mb_strlen($deskripsi, 'UTF-8');

    if ($panjang_deskripsi < DESKRIPSI_MIN || $panjang_deskripsi > DESKRIPSI_MAKS) {
        $errors['deskripsi'] = 'Deskripsi harus 10–5.000 karakter.';
    }

    $harga = 0;

    if ($harga_mentah === '' || preg_match('/^\d+$/D', $harga_mentah) !== 1) {
        $errors['harga'] = 'Harga wajib berupa angka bulat, contoh 1.500.000.';
    } else {
        $harga = (int) $harga_mentah;

        if ($harga < 1 || $harga > HARGA_MAKS) {
            $errors['harga'] = 'Harga harus antara Rp1 dan Rp1.000.000.000.';
        }
    }

    $video = null;

    if ($tautan === '' || strlen($tautan) > VIDEO_MAKS_PANJANG) {
        $errors['tautan_video'] = 'URL video wajib diisi, maksimal 2.048 karakter.';
    } else {
        $video = normalisasi_video(urai_tautan_video($tautan));

        if ($video === null) {
            $errors['tautan_video'] = galat_tautan_video($tautan);
        }
    }

    return [
        'data' => [
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'harga' => $harga,
            'tautan_video' => $video['tautan'] ?? $tautan,
            'penyedia_video' => $video['penyedia'] ?? '',
            'terjual' => $terjual,
        ],
        'errors' => $errors,
    ];
}

function simpan_akun(PDO $pdo, array $data, array $berkas): string
{
    $gambar = simpan_gambar_akun($berkas);

    try {
        $terjual = $data['terjual'] ? 'TRUE' : 'FALSE';
        $stmt = $pdo->prepare(
            "INSERT INTO akun (judul, deskripsi, harga, penyedia_video, tautan_video, jalur_gambar, terjual, terjual_pada)
             VALUES (?, ?, ?, ?, ?, ?, {$terjual}, CASE WHEN {$terjual} THEN CURRENT_TIMESTAMP ELSE NULL END)
             RETURNING kode",
        );
        $stmt->execute([
            $data['judul'],
            $data['deskripsi'],
            $data['harga'],
            $data['penyedia_video'],
            $data['tautan_video'],
            $gambar['jalur'],
        ]);

        return (string) $stmt->fetchColumn();
    } catch (Throwable $e) {
        hapus_gambar_akun($gambar['jalur']);
        throw $e;
    }
}

function ubah_akun(PDO $pdo, int $id, array $data, ?array $berkas): string
{
    $lama = ambil_akun($pdo, $id);

    if ($lama === null) {
        throw new AkunTidakDitemukan();
    }

    $gambar = null;

    if ($berkas !== null && (int) ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $gambar = simpan_gambar_akun($berkas);
    }

    try {
        $terjual = $data['terjual'] ? 'TRUE' : 'FALSE';
        $stmt = $pdo->prepare(
            "UPDATE akun SET
                judul = ?,
                deskripsi = ?,
                harga = ?,
                penyedia_video = ?,
                tautan_video = ?,
                jalur_gambar = ?,
                terjual = {$terjual},
                terjual_pada = CASE WHEN {$terjual} THEN COALESCE(terjual_pada, CURRENT_TIMESTAMP) ELSE NULL END,
                diperbarui_pada = CURRENT_TIMESTAMP
             WHERE id = ?
             RETURNING kode",
        );
        $stmt->execute([
            $data['judul'],
            $data['deskripsi'],
            $data['harga'],
            $data['penyedia_video'],
            $data['tautan_video'],
            $gambar['jalur'] ?? $lama['jalur_gambar'],
            $id,
        ]);

        $kode = (string) $stmt->fetchColumn();

        if ($gambar !== null && $lama['jalur_gambar'] !== $gambar['jalur']) {
            hapus_gambar_akun($lama['jalur_gambar']);
        }

        return $kode;
    } catch (Throwable $e) {
        if ($gambar !== null) {
            hapus_gambar_akun($gambar['jalur']);
        }

        throw $e;
    }
}

function atur_terjual(PDO $pdo, int $id, bool $terjual): void
{
    $nilai = $terjual ? 'TRUE' : 'FALSE';
    $stmt = $pdo->prepare(
        "UPDATE akun SET
            terjual = {$nilai},
            terjual_pada = CASE WHEN {$nilai} THEN COALESCE(terjual_pada, CURRENT_TIMESTAMP) ELSE NULL END,
            diperbarui_pada = CURRENT_TIMESTAMP
         WHERE id = ?",
    );
    $stmt->execute([$id]);
}

function hapus_akun(PDO $pdo, int $id): void
{
    $stmt = $pdo->prepare('DELETE FROM akun WHERE id = ? RETURNING jalur_gambar');
    $stmt->execute([$id]);
    $jalur = $stmt->fetchColumn();

    if (is_string($jalur) && $jalur !== '') {
        hapus_gambar_akun($jalur);
    }
}
