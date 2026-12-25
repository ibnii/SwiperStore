-- Untuk database yang dibuat sebelum kolom ini ada. Aman dijalankan berulang.
-- Setelah itu jalankan: php cron/isi_rasio_video.php
ALTER TABLE akun ADD COLUMN IF NOT EXISTS rasio_video NUMERIC(4,3);
