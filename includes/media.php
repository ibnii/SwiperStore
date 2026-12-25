<?php
declare(strict_types=1);

const MEDIA_MAKS_BYTE = 8 * 1024 * 1024;
const MEDIA_MAKS_PIKSEL = 40000000;
const MEDIA_MAKS_SISI = 1600;
const MEDIA_KUALITAS_WEBP = 80;
const MEDIA_SISI_KECIL = 640;
const MEDIA_SISI_BAGIKAN = 1200;
const MEDIA_MAKS_BAGIKAN = 300 * 1024;

/** Pesannya aman ditampilkan ke admin; galat lain, termasuk dari database, tidak. */
class GalatGambar extends RuntimeException
{
}

function folder_unggahan(): string
{
    return __DIR__ . '/../storage/uploads';
}

function folder_trash(): string
{
    return __DIR__ . '/../storage/trash';
}

function siapkan_folder_trash(): bool
{
    return is_dir(folder_trash()) || mkdir(folder_trash(), 0750, true) || is_dir(folder_trash());
}

function jalur_media_aman(string $relatif): bool
{
    if (!str_starts_with($relatif, 'listings/') || strlen($relatif) > 255) {
        return false;
    }

    if (str_contains($relatif, '\\') || str_contains($relatif, "\0")) {
        return false;
    }

    $segmen = explode('/', $relatif);

    foreach ($segmen as $bagian) {
        if ($bagian === '' || str_starts_with($bagian, '.') || preg_match('/^[A-Za-z0-9._-]+$/D', $bagian) !== 1) {
            return false;
        }
    }

    return preg_match('/(?:\.webp|-bagikan\.jpg)$/D', $relatif) === 1;
}

/** Salinan kecil untuk kartu, daftar, dan latar buram. */
function jalur_kecil(string $jalur): string
{
    return substr($jalur, 0, -strlen('.webp')) . '-kecil.webp';
}

/** Salinan JPG untuk pratinjau link: tidak semua aplikasi chat membaca WebP. */
function jalur_bagikan(string $jalur): string
{
    return substr($jalur, 0, -strlen('.webp')) . '-bagikan.jpg';
}

/** Foto lama yang belum punya salinan kecil memakai foto aslinya. */
function url_media_kecil(string $jalur): string
{
    return url_media(path_gambar_absolut(jalur_kecil($jalur)) !== null ? jalur_kecil($jalur) : $jalur);
}

function path_gambar_absolut(string $relatif): ?string
{
    if (!jalur_media_aman($relatif)) {
        return null;
    }

    $akar = realpath(folder_unggahan());

    if ($akar === false) {
        return null;
    }

    $path = realpath($akar . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relatif));

    if ($path === false || !str_starts_with($path, $akar . DIRECTORY_SEPARATOR) || !is_file($path)) {
        return null;
    }

    return $path;
}

function galat_upload(array $berkas): string
{
    return match ((int) ($berkas['error'] ?? UPLOAD_ERR_NO_FILE)) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas 8 MB.',
        UPLOAD_ERR_PARTIAL => 'Gambar gagal diunggah. Coba lagi.',
        UPLOAD_ERR_NO_FILE => 'Thumbnail wajib diunggah.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION => 'Server tidak dapat menyimpan gambar. Coba lagi.',
        default => 'Gambar tidak valid.',
    };
}

function buka_gambar(string $path, int $tipe): GdImage|false
{
    return match ($tipe) {
        IMAGETYPE_JPEG => imagecreatefromjpeg($path),
        IMAGETYPE_PNG => imagecreatefrompng($path),
        IMAGETYPE_WEBP => imagecreatefromwebp($path),
        default => false,
    };
}

function memory_limit_bytes(): int
{
    $nilai = trim((string) ini_get('memory_limit'));

    if ($nilai === '' || $nilai === '-1') {
        return PHP_INT_MAX;
    }

    $satuan = strtolower(substr($nilai, -1));
    $angka = (int) $nilai;

    return match ($satuan) {
        'g' => $angka * 1024 * 1024 * 1024,
        'm' => $angka * 1024 * 1024,
        'k' => $angka * 1024,
        default => $angka,
    };
}

function perbaiki_orientasi(GdImage $gambar, string $path, int $tipe): GdImage
{
    if ($tipe !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
        return $gambar;
    }

    $exif = @exif_read_data($path);
    $orientasi = (int) ($exif['Orientation'] ?? 1);

    return putar_orientasi($gambar, $orientasi);
}

/** Orientation EXIF: 2, 4, 5, dan 7 tercermin; sisanya hanya terputar. */
function putar_orientasi(GdImage $gambar, int $orientasi): GdImage
{
    if (in_array($orientasi, [2, 4, 5, 7], true)) {
        imageflip($gambar, in_array($orientasi, [2, 5], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
    }

    $sudut = match ($orientasi) {
        3 => 180,
        6 => -90,
        5, 7, 8 => 90,
        default => 0,
    };
    $diputar = $sudut === 0 ? false : imagerotate($gambar, $sudut, 0);

    return $diputar === false ? $gambar : $diputar;
}

/** Diperkecil sampai sisi terpanjangnya pas; gambar yang sudah lebih kecil tidak diperbesar. */
function perkecil_gambar(GdImage $gambar, int $sisi): GdImage
{
    $lebar = imagesx($gambar);
    $tinggi = imagesy($gambar);
    $skala = $sisi / max($lebar, $tinggi);

    if ($skala >= 1) {
        return $gambar;
    }

    $hasil = imagescale($gambar, max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala)), IMG_BILINEAR_FIXED);

    if ($hasil === false) {
        throw new GalatGambar('Gambar gagal diperkecil.');
    }

    imagealphablending($hasil, false);
    imagesavealpha($hasil, true);

    return $hasil;
}

/** Ditulis ke .tmp dulu supaya berkas setengah jadi tidak pernah terbaca pengunjung. */
function tulis_gambar(string $tujuan, callable $tulis): bool
{
    $sementara = $tujuan . '.tmp';

    if ($tulis($sementara) && chmod($sementara, 0640) && rename($sementara, $tujuan)) {
        return true;
    }

    @unlink($sementara);

    return false;
}

/** Membuat salinan kecil dan salinan pratinjau link di samping foto utama. */
function buat_turunan(GdImage $gambar, string $path): bool
{
    try {
        $kecil = perkecil_gambar($gambar, MEDIA_SISI_KECIL);
        $sumber = perkecil_gambar($gambar, MEDIA_SISI_BAGIKAN);
    } catch (GalatGambar) {
        return false;
    }

    $berhasil = tulis_gambar(jalur_kecil($path), static fn (string $berkas): bool => imagewebp($kecil, $berkas, MEDIA_KUALITAS_WEBP));

    // JPG tidak punya transparansi, jadi bagian tembus pandang diisi hitam.
    $bagikan = imagecreatetruecolor(imagesx($sumber), imagesy($sumber));
    imagecopy($bagikan, $sumber, 0, 0, 0, 0, imagesx($sumber), imagesy($sumber));

    // WhatsApp sering melewati gambar pratinjau di atas 300 KB.
    $tulis = static function (string $berkas) use ($bagikan): bool {
        foreach ([82, 70, 55, 40] as $kualitas) {
            if (!imagejpeg($bagikan, $berkas, $kualitas)) {
                return false;
            }

            clearstatcache(true, $berkas);

            if (filesize($berkas) <= MEDIA_MAKS_BAGIKAN) {
                break;
            }
        }

        return true;
    };

    return tulis_gambar(jalur_bagikan($path), $tulis) && $berhasil;
}

function simpan_gambar_akun(array $berkas): array
{
    if (memory_limit_bytes() < 512 * 1024 * 1024) {
        ini_set('memory_limit', '512M');
    }

    $galat = galat_upload($berkas);

    if ((int) ($berkas['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new GalatGambar($galat);
    }

    if ((int) ($berkas['size'] ?? 0) <= 0 || (int) $berkas['size'] > MEDIA_MAKS_BYTE) {
        throw new GalatGambar('Ukuran gambar melebihi batas 8 MB.');
    }

    $tmp = (string) ($berkas['tmp_name'] ?? '');

    if ($tmp === '' || !is_uploaded_file($tmp)) {
        throw new GalatGambar('Gambar tidak valid.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);

    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        throw new GalatGambar('Format gambar harus JPG, PNG, atau WebP.');
    }

    $info = @getimagesize($tmp);

    if ($info === false) {
        throw new GalatGambar('Gambar tidak dapat dibaca.');
    }

    [$lebar, $tinggi, $tipe] = $info;

    if (!in_array($tipe, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        throw new GalatGambar('Format gambar harus JPG, PNG, atau WebP.');
    }

    if ($lebar < 1 || $tinggi < 1 || $lebar * $tinggi > MEDIA_MAKS_PIKSEL) {
        throw new GalatGambar('Resolusi gambar terlalu besar (maksimal 40 megapiksel).');
    }

    $gambar = buka_gambar($tmp, $tipe);

    if ($gambar === false) {
        throw new GalatGambar('Gambar tidak dapat diproses.');
    }

    try {
        $gambar = perbaiki_orientasi($gambar, $tmp, $tipe);

        if ($tipe === IMAGETYPE_PNG || $tipe === IMAGETYPE_WEBP) {
            imagepalettetotruecolor($gambar);
            imagealphablending($gambar, false);
            imagesavealpha($gambar, true);
        }

        $gambar = perkecil_gambar($gambar, MEDIA_MAKS_SISI);

        $folder_relatif = 'listings/' . date('Y/m');
        $folder = folder_unggahan() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder_relatif);

        if (!is_dir($folder) && !mkdir($folder, 0750, true) && !is_dir($folder)) {
            throw new GalatGambar('Folder gambar tidak dapat dibuat.');
        }

        $nama = bin2hex(random_bytes(16)) . '.webp';
        $jalur_relatif = $folder_relatif . '/' . $nama;
        $tujuan = $folder . DIRECTORY_SEPARATOR . $nama;

        if (!tulis_gambar($tujuan, static fn (string $berkas): bool => imagewebp($gambar, $berkas, MEDIA_KUALITAS_WEBP))) {
            throw new GalatGambar('Gambar gagal disimpan sebagai WebP.');
        }

        // Tanpa salinan, katalog tetap jalan dengan foto asli, jadi akunnya tetap disimpan.
        if (!buat_turunan($gambar, $tujuan)) {
            error_log('Salinan gambar gagal dibuat: ' . $jalur_relatif);
        }

        return ['jalur' => $jalur_relatif, 'path' => $tujuan];
    } finally {
        unset($gambar);
    }
}

function hapus_gambar_akun(string $jalur): void
{
    $path = path_gambar_absolut($jalur);

    if ($path === null) {
        return;
    }

    @unlink(jalur_kecil($path));
    @unlink(jalur_bagikan($path));

    if (!siapkan_folder_trash()) {
        return;
    }

    $tujuan = folder_trash() . DIRECTORY_SEPARATOR
        . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '-' . basename($path);

    if (!rename($path, $tujuan)) {
        @unlink($path);
        return;
    }

    // cron/bersihkan.php menghitung umur dari waktu ubah, jadi dimulai saat dibuang, bukan saat diunggah.
    touch($tujuan);
}

/** Kebalikan hapus_gambar_akun(). Mengembalikan false kalau fotonya tidak ada lagi di trash. */
function kembalikan_gambar_akun(string $jalur): bool
{
    $asal = jalur_media_aman($jalur) ? glob(folder_trash() . '/*-' . basename($jalur)) : [];
    $tujuan = folder_unggahan() . '/' . $jalur;

    if (!$asal || !rename($asal[0], $tujuan)) {
        return false;
    }

    $gambar = imagecreatefromwebp($tujuan);

    // Tanpa salinan, katalog tetap jalan dengan foto asli.
    if ($gambar === false || !buat_turunan($gambar, $tujuan)) {
        error_log('Salinan gambar gagal dibuat: ' . $jalur);
    }

    return true;
}
