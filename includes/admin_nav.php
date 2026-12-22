<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

$di_kata_sandi = str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/admin/kata-sandi');
?>
<header class="admin-header">
    <a class="merek" href="/admin">
        <img src="<?= e(aset('img/logo.webp')) ?>" alt="" width="36" height="36">
        <span>Swiper Store</span>
    </a>
    <nav aria-label="Utama">
        <a href="/admin" <?= $di_kata_sandi ? '' : 'aria-current="page"' ?>>
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            <span>Katalog akun</span>
        </a>
        <a href="/admin/kata-sandi" <?= $di_kata_sandi ? 'aria-current="page"' : '' ?>>
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="1.5"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
            <span>Ubah kata sandi</span>
        </a>
        <a href="/">
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10v10h16V10M3 10l2-6h14l2 6zM10 20v-5h4v5"/></svg>
            <span>Lihat katalog</span>
        </a>
    </nav>
    <button type="button" class="tombol-tema" data-tombol-tema hidden>
        <svg class="ikon ikon--bulan" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg>
        <svg class="ikon ikon--matahari" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6 7 7M17 17l1.4 1.4M18.4 5.6 17 7M7 17l-1.4 1.4"/></svg>
        <span class="sr-only">Mode gelap</span>
    </button>
    <form action="/admin/logout" method="post">
        <?= csrf_field() ?>
        <button type="submit">
            <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5v16h5M14 8l4 4-4 4M9 12h9"/></svg>
            <span>Keluar</span>
        </button>
    </form>
</header>
<?php tampil_flash(); ?>
