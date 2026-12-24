<?php
declare(strict_types=1);

if (!defined('APP_MULAI')) {
    http_response_code(404);
    exit;
}

// Isi semua tab status ikut dikirim, jadi admin.js bisa berpindah tab tanpa menunggu server.
foreach (['semua', 'tersedia', 'terjual'] as $status_tab):
    $filter_tab = ['status' => $status_tab, 'halaman' => 1] + $filter;
    ?>
    <template data-halaman="<?= e(tautan_admin($filter_tab)) ?>"><?php tampil_halaman_daftar($pdo, $filter_tab); ?></template>
<?php endforeach; ?>
