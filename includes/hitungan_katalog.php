<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Jumlah akun yang tampil, dan jalan keluar dari pencarian. Butuh $hasil dan $filter.
if ($filter['q'] === ''): ?>
    <?= count($hasil['items']) ?> dari <?= $hasil['total'] ?> akun
<?php else: ?>
    <span><?= $hasil['total'] ?> akun untuk “<?= e($filter['q']) ?>”</span>
    <a href="<?= e(tautan_katalog(['q' => ''] + $filter, 1)) ?>">Hapus pencarian</a>
<?php endif; ?>
