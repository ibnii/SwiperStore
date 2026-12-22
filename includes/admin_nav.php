<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}
?>
<header class="admin-header">
    <div class="wadah admin-header__isi">
        <a class="merek" href="/admin">
            <img class="merek__logo" src="<?= e(aset('img/logo.webp')) ?>" alt="" width="40" height="40">
            <span>Swiper Store</span>
            <span class="merek__aksen">Admin</span>
        </a>
        <div class="admin-header__aksi">
            <a href="/" class="admin-header__tautan">Lihat katalog</a>
            <a href="/admin/kata-sandi" class="admin-header__tautan">Ubah kata sandi</a>
            <form action="/admin/logout" method="post">
                <?= csrf_field() ?>
                <button type="submit" class="tombol tombol--garis">Keluar</button>
            </form>
        </div>
    </div>
</header>
