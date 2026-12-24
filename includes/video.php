<?php
declare(strict_types=1);

const VIDEO_MAKS_PANJANG = 2048;
const TIKTOK_MAKS_ALIH = 3;
const TIKTOK_BATAS_DETIK = 5;

function video_youtube(string $id): array
{
    return [
        'penyedia' => 'youtube',
        'tautan' => 'https://www.youtube.com/watch?v=' . $id,
        'sematan' => 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&playsinline=1',
    ];
}

/** Link dari tombol Bagikan TikTok: vt.tiktok.com/..., vm.tiktok.com/..., atau tiktok.com/t/... */
function tautan_pendek_tiktok(string $tautan): bool
{
    return preg_match('#^https://(?:(?:vt|vm)\.tiktok\.com|(?:www\.)?tiktok\.com/t)/[A-Za-z0-9_-]+/?(?:\?[^\s\#]*)?$#Di', $tautan) === 1;
}

/** Alamat tujuan pengalihan tanpa mengikutinya, atau null kalau tidak ada. */
function tujuan_alih(string $tautan): ?string
{
    $konteks = stream_context_create(['http' => [
        'follow_location' => 0,
        'ignore_errors' => true,
        'timeout' => TIKTOK_BATAS_DETIK,
        'user_agent' => 'Mozilla/5.0',
    ]]);
    $aliran = @fopen($tautan, 'r', false, $konteks);

    if ($aliran === false) {
        return null;
    }

    $kepala = stream_get_meta_data($aliran)['wrapper_data'] ?? [];
    fclose($aliran);

    foreach ($kepala as $baris) {
        if (is_string($baris) && preg_match('/^Location:\s*(\S+)/i', $baris, $cocok) === 1) {
            return $cocok[1];
        }
    }

    return null;
}

/**
 * Mengubah link pendek TikTok menjadi URL video lengkap. Tautan lain, dan link pendek
 * yang tidak mengarah ke video, dikembalikan apa adanya. Server hanya pernah membuka
 * alamat yang lolos tautan_pendek_tiktok(), jadi tidak bisa diarahkan ke situs lain.
 */
function urai_tautan_video(string $mentah): string
{
    $mentah = trim($mentah);
    $tautan = $mentah;

    for ($i = 0; $i < TIKTOK_MAKS_ALIH && tautan_pendek_tiktok($tautan); $i++) {
        $tautan = tujuan_alih($tautan) ?? '';
    }

    // TikTok kadang mengosongkan nama pengguna; video tetap dikenali dari nomornya.
    $tautan = preg_replace('#^(https://(?:www\.|m\.)?tiktok\.com/@)(/video/)#Di', '$1_$2', $tautan) ?? '';

    return normalisasi_video($tautan) !== null ? $tautan : $mentah;
}

function galat_tautan_video(string $tautan): string
{
    return tautan_pendek_tiktok(trim($tautan))
        ? 'Link TikTok ini tidak mengarah ke video, atau TikTok sedang tidak bisa dihubungi. Coba lagi, atau pakai URL lengkap videonya.'
        : 'Gunakan URL YouTube, TikTok, atau Google Drive yang valid.';
}

function normalisasi_video(string $mentah): ?array
{
    $nilai = trim($mentah);

    if ($nilai === '' || strlen($nilai) > VIDEO_MAKS_PANJANG) {
        return null;
    }

    $url = parse_url($nilai);

    if ($url === false || !isset($url['scheme'], $url['host'])) {
        return null;
    }

    if (strtolower($url['scheme']) !== 'https') {
        return null;
    }

    if (isset($url['user']) || isset($url['pass'])) {
        return null;
    }

    if (isset($url['port']) && (int) $url['port'] !== 443) {
        return null;
    }

    if (isset($url['fragment']) && $url['fragment'] !== '') {
        return null;
    }

    $host = strtolower($url['host']);
    $jalur = $url['path'] ?? '/';
    $kueri = [];
    parse_str($url['query'] ?? '', $kueri);

    if (in_array($host, ['www.youtube.com', 'youtube.com', 'm.youtube.com'], true)) {
        if ($jalur === '/watch') {
            $id = $kueri['v'] ?? null;

            return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id) === 1
                ? video_youtube($id)
                : null;
        }

        if (preg_match('#^/shorts/([A-Za-z0-9_-]{11})/?$#D', $jalur, $cocok) === 1) {
            return video_youtube($cocok[1]);
        }

        if (preg_match('#^/embed/([A-Za-z0-9_-]{11})/?$#D', $jalur, $cocok) === 1) {
            return video_youtube($cocok[1]);
        }

        return null;
    }

    if ($host === 'youtu.be') {
        return preg_match('#^/([A-Za-z0-9_-]{11})/?$#D', $jalur, $cocok) === 1
            ? video_youtube($cocok[1])
            : null;
    }

    if (in_array($host, ['www.tiktok.com', 'tiktok.com', 'm.tiktok.com'], true)) {
        if (preg_match('#^/(@[A-Za-z0-9._-]+)/video/(\d{6,25})/?$#D', $jalur, $cocok) !== 1) {
            return null;
        }

        return [
            'penyedia' => 'tiktok',
            'tautan' => 'https://www.tiktok.com/' . $cocok[1] . '/video/' . $cocok[2],
            'sematan' => 'https://www.tiktok.com/player/v1/' . $cocok[2] . '?rel=0',
        ];
    }

    if ($host === 'drive.google.com') {
        $id = null;

        if ($jalur === '/open') {
            $id = $kueri['id'] ?? null;
            $id = is_string($id) ? $id : null;
        } elseif (preg_match('#^/file/d/([A-Za-z0-9_-]{10,100})/(?:view|preview)/?$#D', $jalur, $cocok) === 1) {
            $id = $cocok[1];
        }

        if ($id === null || preg_match('/^[A-Za-z0-9_-]{10,100}$/D', $id) !== 1) {
            return null;
        }

        return [
            'penyedia' => 'google_drive',
            'tautan' => 'https://drive.google.com/file/d/' . $id . '/view',
            'sematan' => 'https://drive.google.com/file/d/' . $id . '/preview',
        ];
    }

    return null;
}

function label_penyedia(string $penyedia): string
{
    return match ($penyedia) {
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
        'google_drive' => 'Google Drive',
        default => 'Video',
    };
}

function video_tersemat(string $penyedia, string $tautan): ?array
{
    $video = normalisasi_video($tautan);

    return $video !== null && $video['penyedia'] === $penyedia ? $video : null;
}
