<?php
declare(strict_types=1);

require_once __DIR__ . '/media.php';

// Akun yang dihapus dicatat di storage/trash bersama fotonya, dan bisa dikembalikan
// sampai cron/bersihkan.php membuangnya.
const TRASH_UMUR_HARI = 7;

function catatan_terhapus(int $id): string
{
    return folder_trash() . '/akun-' . $id . '.json';
}

function jumlah_terhapus(): int
{
    return count(glob(folder_trash() . '/akun-*.json') ?: []);
}

/** Yang terakhir dihapus tampil paling atas. */
function daftar_terhapus(): array
{
    $daftar = [];

    foreach (glob(folder_trash() . '/akun-*.json') ?: [] as $berkas) {
        $akun = json_decode((string) file_get_contents($berkas), true);

        if (is_array($akun)) {
            $daftar[] = $akun + ['dihapus_pada' => (int) filemtime($berkas)];
        }
    }

    usort($daftar, static fn (array $a, array $b): int => $b['dihapus_pada'] <=> $a['dihapus_pada']);

    return $daftar;
}

function hapus_akun(PDO $pdo, int $id): void
{
    $catatan = catatan_terhapus($id);
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare('DELETE FROM akun WHERE id = ? RETURNING jalur_gambar, row_to_json(akun) AS isi');
        $stmt->execute([$id]);
        $akun = $stmt->fetch();

        // Dicatat sebelum penghapusannya berlaku, jadi datanya tidak pernah hilang di antaranya.
        if ($akun && (!siapkan_folder_trash() || file_put_contents($catatan, $akun['isi']) === false)) {
            throw new RuntimeException('Catatan akun terhapus tidak dapat ditulis.');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        // Kalau commit-nya sendiri yang gagal, nasib barisnya tidak pasti, jadi catatannya dibiarkan.
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
            @unlink($catatan);
        }

        throw $e;
    }

    if ($akun) {
        hapus_gambar_akun($akun['jalur_gambar']);
    }
}

/** Mengembalikan kode akun dan apakah fotonya ikut kembali, atau null kalau catatannya tidak ada. */
function kembalikan_akun(PDO $pdo, int $id): ?array
{
    $catatan = catatan_terhapus($id);

    if (!is_file($catatan)) {
        return null;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO akun SELECT * FROM json_populate_record(NULL::akun, ?::json) RETURNING kode, jalur_gambar',
    );
    $stmt->execute([(string) file_get_contents($catatan)]);
    $akun = $stmt->fetch();
    unlink($catatan);

    return ['kode' => $akun['kode'], 'ada_foto' => kembalikan_gambar_akun($akun['jalur_gambar'])];
}
