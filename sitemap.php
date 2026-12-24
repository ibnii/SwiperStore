<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');

// Akun terjual tidak didaftarkan supaya mesin pencari mendahulukan stok yang masih ada.
$akun = $pdo->query(
    "SELECT kode, to_char(diperbarui_pada, 'YYYY-MM-DD\"T\"HH24:MI:SS+07:00') AS diperbarui
     FROM akun
     WHERE NOT terjual
     ORDER BY diperbarui_pada DESC",
)->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc><?= e(URL_APLIKASI) ?>/</loc><?= $akun === [] ? '' : '<lastmod>' . e($akun[0]['diperbarui']) . '</lastmod>' ?></url>
<?php foreach ($akun as ['kode' => $kode, 'diperbarui' => $diperbarui]): ?>
    <url><loc><?= e(URL_APLIKASI . '/akun/' . $kode) ?></loc><lastmod><?= e($diperbarui) ?></lastmod></url>
<?php endforeach; ?>
</urlset>
