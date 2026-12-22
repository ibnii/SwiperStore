<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Pencarian dan filter katalog di header. Butuh $filter.
?>
<form action="/" method="get" role="search" class="saring">
    <input
        name="q"
        type="search"
        value="<?= e($filter['q']) ?>"
        maxlength="80"
        placeholder="Cari akun"
        aria-label="Cari akun"
    >
    <select name="status" aria-label="Status">
        <option value="semua"<?= $filter['status'] === 'semua' ? ' selected' : '' ?>>Semua</option>
        <option value="tersedia"<?= $filter['status'] === 'tersedia' ? ' selected' : '' ?>>Tersedia</option>
        <option value="terjual"<?= $filter['status'] === 'terjual' ? ' selected' : '' ?>>Terjual</option>
    </select>
    <select name="sort" aria-label="Urutkan">
        <option value="terbaru"<?= $filter['sort'] === 'terbaru' ? ' selected' : '' ?>>Terbaru</option>
        <option value="termurah"<?= $filter['sort'] === 'termurah' ? ' selected' : '' ?>>Termurah</option>
        <option value="termahal"<?= $filter['sort'] === 'termahal' ? ' selected' : '' ?>>Termahal</option>
    </select>
    <noscript><button type="submit" class="tombol tombol--garis">Terapkan</button></noscript>
</form>
