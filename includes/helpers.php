<?php
declare(strict_types=1);

function e(mixed $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function rupiah(int|float|string $angka): string
{
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

/** 1500000 menjadi 1.500.000 untuk isian harga; teks selain angka dibiarkan supaya bisa diperbaiki. */
function titik_ribuan(string $angka): string
{
    return preg_match('/^\d+$/D', $angka) === 1
        ? (string) preg_replace('/\B(?=(?:\d{3})+$)/D', '.', $angka)
        : $angka;
}

function aset(string $jalur): string
{
    $bersih = ltrim($jalur, '/');
    $berkas = __DIR__ . '/../assets/' . $bersih;
    $versi = is_file($berkas) ? (string) filemtime($berkas) : '';

    return '/assets/' . $bersih . ($versi !== '' ? '?v=' . $versi : '');
}

function url_media(string $jalur): string
{
    $segmen = array_map('rawurlencode', explode('/', ltrim($jalur, '/')));

    return PREFIX_MEDIA . implode('/', $segmen);
}

/** Tema admin dari cookie; tanpa cookie, CSS mengikuti pengaturan perangkat. */
function atribut_tema(): string
{
    $tema = input($_COOKIE, 'tema_admin');

    return in_array($tema, ['terang', 'gelap'], true) ? ' data-tema="' . $tema . '"' : '';
}

function redirect(string $tujuan): never
{
    header('Location: ' . $tujuan, true, 303);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(array $sumber, string $kunci, string $bawaan = ''): string
{
    $nilai = $sumber[$kunci] ?? $bawaan;

    return is_string($nilai) ? $nilai : $bawaan;
}

function potong_teks(string $teks, int $maks): string
{
    $teks = trim(preg_replace('/\s+/u', ' ', $teks) ?? $teks);

    return mb_strlen($teks, 'UTF-8') > $maks
        ? rtrim(mb_substr($teks, 0, $maks - 1, 'UTF-8')) . '…'
        : $teks;
}

function kode_akun_valid(string $kode): bool
{
    return preg_match('/^SWP-\d{4,}$/D', $kode) === 1;
}

function flash(string $jenis, string $pesan): void
{
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

/** Pop-up di pojok kanan atas; notif.js menutupnya otomatis. */
function tampil_flash(): void
{
    // Halaman yang diambil admin.js di latar belakang tidak terlihat, jadi pesannya disimpan untuk halaman berikutnya.
    if (isset($_SERVER['HTTP_X_LATAR'])) {
        return;
    }

    $daftar = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    if ($daftar === []) {
        return;
    }

    $ikon = [
        'sukses' => '<circle cx="12" cy="12" r="9"/><path d="m8 12.5 2.75 2.75L16 9.5"/>',
        'gagal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5M12 16v.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8v.01"/>',
    ];

    echo '<div class="notif-wadah">';

    foreach ($daftar as $item) {
        $jenis = isset($ikon[$item['jenis']]) ? $item['jenis'] : 'info';

        echo '<div class="notif notif--' . $jenis . '" role="' . ($jenis === 'gagal' ? 'alert' : 'status') . '">'
            . '<svg class="ikon notif__ikon" viewBox="0 0 24 24" aria-hidden="true">' . $ikon[$jenis] . '</svg>'
            . '<p>' . e($item['pesan']) . '</p>'
            . '<button type="button" class="notif__tutup" aria-label="Tutup notifikasi" hidden>'
            . '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="m7 7 10 10M17 7 7 17"/></svg>'
            . '</button></div>';
    }

    echo '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $token = input($_POST, 'csrf');
    $sesi = $_SESSION['csrf'] ?? '';

    return $sesi !== '' && $token !== '' && hash_equals($sesi, $token);
}

/**
 * Saat POST melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES
 * sehingga token CSRF ikut hilang. Deteksi lewat CONTENT_LENGTH agar
 * pengguna melihat pesan ukuran, bukan pesan sesi kedaluwarsa.
 */
function post_terlalu_besar(): bool
{
    $panjang = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    $nilai = trim((string) ini_get('post_max_size'));

    if ($panjang <= 0 || $nilai === '' || $nilai === '-1' || $nilai === '0') {
        return false;
    }

    $satuan = strtolower(substr($nilai, -1));
    $angka = (int) $nilai;
    $batas = match ($satuan) {
        'g' => $angka * 1024 * 1024 * 1024,
        'm' => $angka * 1024 * 1024,
        'k' => $angka * 1024,
        default => $angka,
    };

    return $batas > 0 && $panjang > $batas;
}

/** Data terstruktur untuk mesin pencari. Tanda < di-escape supaya isinya tidak bisa menutup tag script. */
function json_ld(array $data): string
{
    return '<script type="application/ld+json">'
        . json_encode(
            ['@context' => 'https://schema.org'] + $data,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        )
        . '</script>';
}
