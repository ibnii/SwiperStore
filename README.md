# Swiper Store

Katalog akun premium dengan PHP Native, PostgreSQL, CSS Native, dan JavaScript Native. Tidak ada Composer, Node, atau framework frontend.

Struktur folder mengikuti project PBL: setiap fitur punya halaman PHP sendiri, logika bersama ada di `includes/`, dan koneksi database ada di `config/`.

## Struktur

```text
SwiperStore/
├── index.php              katalog publik
├── akun/detail.php        detail akun + video + tombol WhatsApp
├── auth/                  login.php, logout.php
├── admin/                 index.php, tambah.php, edit.php, hapus.php, terhapus.php, status.php, kata_sandi.php, pratinjau_video.php, dan potongan berawalan _
├── config/                koneksi.php, aplikasi.php, hiasan.php (jadwal hiasan hari besar)
├── includes/              bootstrap, helper, sesi, auth, pencarian, media, video, WhatsApp, query akun, halaman gangguan
├── database/              01_schema.sql, 02_migrasi_next.sql, 03_buat_admin.php, 04_rasio_video.sql
├── cron/                  bersihkan.php, buat_turunan.php, isi_rasio_video.php
├── deploy/                nginx/, php-fpm/, backup/
├── docker/                image web dan PHP, IP asli pengunjung, jadwal backup
├── compose.yml            website, database, backup, dan Cloudflare Tunnel di Docker
├── assets/                css/, js/ (katalog.js, admin.js), fonts/, img/, hiasan/ (tema hari besar)
├── docs/                  hiasan.md (mengganti dan membuat tema hari besar)
├── storage/               uploads/ (gambar), trash/, sessions/
├── router.php             router server pengembangan
├── tests/                 unit.php, integrasi.sh
├── sitemap.php            /sitemap.xml
├── health.php              /api/health
└── 404.php
```

## Kebutuhan server

- PHP 8.3+ dengan ekstensi `pdo_pgsql`, `gd` (dukungan WebP), `exif`, `fileinfo`, `mbstring`.
- PostgreSQL 14+.
- Nginx + PHP-FPM untuk produksi (konfigurasi contoh tersedia di `deploy/`).

## Menjalankan lokal (urut)

1. Buat database PostgreSQL, misalnya `swiperstore`.
2. Jalankan skema:

   ```bash
   psql -U swiperstore -d swiperstore -f database/01_schema.sql
   ```

   Kalau ingin memindahkan data dari versi Next.js lama, jalankan juga:

   ```bash
   psql -U swiperstore -d swiperstore -f database/02_migrasi_next.sql
   ```

3. Sesuaikan kredensial di `config/koneksi.php` dan URL/WhatsApp di `config/aplikasi.php`.
4. Buat admin:

   ```bash
   php database/03_buat_admin.php admin@swiperstore.id
   ```

   Skrip meminta kata sandi (minimal 12 karakter). Jalankan ulang perintah yang sama untuk mengganti kata sandi; semua perangkat yang sedang masuk otomatis keluar.
5. Pastikan folder runtime dapat ditulis:

   ```bash
   mkdir -p storage/uploads/listings storage/trash storage/sessions
   chmod -R 775 storage
   ```

6. Jalankan server pengembangan:

   ```bash
   php -d upload_max_filesize=10M -d post_max_size=12M -d memory_limit=512M \
     -S 127.0.0.1:8000 router.php
   ```

   Flag `-d` diperlukan karena `php -S` tidak membaca `.user.ini`.

7. Buka `http://127.0.0.1:8000` untuk katalog dan `http://127.0.0.1:8000/admin` untuk panel admin.

Catatan: `php -S` hanya untuk pengembangan. URL bersih (tanpa `.php`) berjalan lewat `router.php`; di produksi aturannya ada di `deploy/nginx/swiperstore.conf`.

## Menjalankan dengan Docker (laptop)

1. Salin `.env.example` ke `.env`, lalu isi `DB_SANDI`.
2. Jalankan:

   ```bash
   docker compose up -d --build
   ```

3. Buat admin (kata sandi minimal 12 karakter):

   ```bash
   docker compose exec app php database/03_buat_admin.php admin@swiperstore.id
   ```

4. Buka `http://localhost:8000` dan `http://localhost:8000/admin`.

Perubahan kode langsung terlihat tanpa build ulang, kecuali konfigurasi Nginx dan PHP: jalankan lagi perintah di langkah 2. Database dan foto tersimpan di volume Docker; `docker compose down` aman, tetapi `docker compose down -v` **menghapus semuanya**.

### Membuka ke internet dengan Cloudflare Tunnel

Tidak perlu membuka port atau memasang sertifikat; HTTPS ditangani Cloudflare. Website hanya bisa dibuka selama laptop menyala dan tersambung internet.

1. Di dashboard Cloudflare, buka menu Tunnels (di Zero Trust, bagian Networks) dan buat tunnel jenis **Cloudflared**, misalnya bernama `swiperstore`.
2. Salin tokennya (teks panjang berawalan `eyJ` di perintah pemasangan) ke `TUNNEL_TOKEN=` di `.env`. Token ini rahasia.
3. Di tunnel itu, tambahkan public hostname `ss.ibni.me` dengan service `http://web:80`. Kalau catatan DNS lama untuk nama itu masih ada, hapus dulu di menu DNS.
4. Jalankan:

   ```bash
   docker compose --profile tunnel up -d
   ```

5. Pastikan muncul `Registered tunnel connection` di `docker compose logs tunnel`, lalu buka `https://ss.ibni.me`.
6. Di Cloudflare, aktifkan **Always Use HTTPS** (SSL/TLS, Edge Certificates).

Kalau memakai domain lain, ganti juga `URL_APLIKASI` di `config/aplikasi.php` dan alamat sitemap di `robots.txt`. Untuk menutup akses dari internet: `docker compose stop tunnel`.

### Backup di Docker

Service `backup` menyimpan database dan foto sekali sehari ke `../SwiperStore-backup/swiperstore-lokal/`, dan menghapus yang lebih tua dari 14 hari. Lokasinya bisa diganti lewat `FOLDER_BACKUP` di `.env`. Folder itu masih di laptop yang sama, jadi salin juga ke tempat lain secara berkala.

Backup sekarang juga:

```bash
docker compose exec backup /skrip/backup.sh
```

Uji pemulihan ke database sementara (ganti nama filenya):

```bash
docker compose exec backup /skrip/verify-restore.sh /backup/db-20261222-210312.dump /backup/uploads-20261222-210312.tar.gz
```

## Deploy VPS (urut)

0. Sebelum mengubah data produksi, buat backup:

   ```bash
   cp deploy/backup/backup.env.example deploy/backup/backup.env
   # isi kredensial database di backup.env
   deploy/backup/backup.sh
   ```

1. Pasang paket:

   ```bash
   sudo apt install nginx php8.4-fpm php8.4-pgsql php8.4-gd php8.4-mbstring postgresql-client
   ```

   Panduan ini dan konfigurasi di `deploy/` memakai PHP 8.4. Kalau versi di server berbeda, ganti angkanya di semua perintah dan di kedua file konfigurasi.

2. Salin project ke `/var/www/swiperstore`, lalu buat database dan jalankan `database/01_schema.sql`.
3. Isi `config/koneksi.php` dengan kredensial database di server.
4. Buat admin dengan `php database/03_buat_admin.php email@domain.com`.
5. Pasang konfigurasi:

   ```bash
   sudo cp deploy/nginx/swiperstore.conf /etc/nginx/sites-available/swiperstore
   sudo ln -s /etc/nginx/sites-available/swiperstore /etc/nginx/sites-enabled/
   sudo cp deploy/php-fpm/swiperstore.conf /etc/php/8.4/fpm/pool.d/
   ```

   Sesuaikan `server_name`, `root`, dan versi PHP/socket di kedua file, lalu:

   ```bash
   sudo nginx -t && sudo systemctl reload nginx
   sudo systemctl restart php8.4-fpm
   ```

6. Atur izin tulis:

   ```bash
   sudo chown -R www-data:www-data storage
   sudo find storage -type d -exec chmod 775 {} \;
   ```

7. Pasang cron harian:

   ```text
   0 1 * * * php /var/www/swiperstore/cron/bersihkan.php >> /var/www/swiperstore/storage/bersihkan.log 2>&1
   0 2 * * * /var/www/swiperstore/deploy/backup/backup.sh >> /var/log/swiperstore-backup.log 2>&1
   ```

8. Aktifkan HTTPS dengan Certbot. Nginx mengirim HSTS 30 hari, jadi setelah dibuka lewat HTTPS, situs harus tetap memakai HTTPS.

## Pembersihan otomatis

`cron/bersihkan.php` menghapus:

- foto dan data akun di `storage/trash` yang lebih tua dari 7 hari,
- file sesi PHP yang lebih tua dari 7 hari,
- catatan `percobaan_login` yang lebih tua dari 1 hari,
- sesi admin yang sudah kedaluwarsa.

## Mengembalikan akun yang dihapus

Akun yang dihapus tersimpan 7 hari di `storage/trash`, lengkap dengan foto, harga, dan statusnya. Buka **Baru dihapus** di bawah daftar akun admin, lalu tekan **Kembalikan**. Folder ini tidak ikut backup harian.

## Batas percobaan masuk

Dalam 15 menit, login ditolak setelah 5 kegagalan dari satu IP atau 10 kegagalan untuk satu email. Batas per email tidak berlaku di browser yang pernah berhasil masuk, supaya orang lain tidak bisa mengunci pemilik dengan sengaja menebak salah. Tanda di browser itu hangus saat kata sandi diganti.

Kalau terkunci di perangkat baru, tunggu 15 menit atau atur ulang kata sandi dengan `database/03_buat_admin.php`; kuncinya ikut terbuka.

## Saat ada gangguan

Kalau database mati, pengunjung melihat halaman gangguan dengan status 503, dan `/api/health` ikut menjawab 503. Galat lain menampilkan halaman yang sama dengan status 500. Rinciannya hanya masuk log: `docker compose logs app`.

## Memperbarui database lama

Database yang dibuat, atau backup yang diambil, sebelum kolom `rasio_video` ada harus diperbarui dulu. Tanpa kolom itu, katalog menampilkan halaman gangguan. Kedua langkah aman dijalankan berulang:

```bash
docker compose exec -T db psql -U swiperstore -d swiperstore < database/04_rasio_video.sql
```

```bash
docker compose exec app php cron/isi_rasio_video.php
```

Di VPS: `psql -U swiperstore -d swiperstore -f database/04_rasio_video.sql`, lalu `php cron/isi_rasio_video.php`. Database baru dari `01_schema.sql` tidak membutuhkannya.

## Gambar turunan

Setiap foto yang diunggah disimpan bersama dua salinan: `-kecil.webp` (640 px) untuk kartu dan daftar, dan `-bagikan.jpg` (1200 px, dibuat di bawah 300 KB) untuk pratinjau link di WhatsApp. Foto yang diunggah sebelum fitur ini ada dilengkapi dengan:

```bash
docker compose exec -u www-data app php cron/buat_turunan.php
```

Di VPS: `sudo -u www-data php cron/buat_turunan.php`.

## Hiasan hari besar

Katalog publik bisa dihias per hari besar, misalnya Natal. Jadwalnya di `config/hiasan.php`, dan tiap tema punya folder sendiri di `assets/hiasan/`. Menghapus barisnya dari jadwal mengembalikan katalog ke desain asli. Cara mengganti tanggal, mencopot, dan membuat tema baru ada di [docs/hiasan.md](docs/hiasan.md).

## Tes

Tes fungsi, tanpa database:

```bash
php tests/unit.php
```

Tes alur lengkap (login, edit, unggah, pencarian, SEO, trash) di stack Docker terpisah, yang dihapus lagi setelah selesai. Data toko asli tidak disentuh:

```bash
tests/integrasi.sh
```

## Backup dan uji restore

- `deploy/backup/backup.sh` membuat dump PostgreSQL dan arsip `storage/uploads`, lengkap dengan checksum, lalu menghapus backup lebih tua dari `RETENSI_HARI`.
- `deploy/backup/verify-restore.sh <dump> [uploads.tar.gz]` memulihkan ke database sementara (bukan database produksi), menghitung data, lalu menghapus database sementara itu.

Contoh:

```bash
deploy/backup/verify-restore.sh /var/backups/swiperstore/db-20261024-020000.dump \
  /var/backups/swiperstore/uploads-20261024-020000.tar.gz
```

## Aturan keamanan yang sudah berjalan

- Kata sandi admin di-hash dengan Argon2id.
- Sesi admin disimpan di database (token di-hash) dan kedaluwarsa 7 hari.
- Setiap form memakai CSRF token.
- Login dibatasi 5 percobaan per IP dan 10 per email dalam 15 menit.
- Unggahan hanya JPG/PNG/WebP, maksimal 8 MB dan 40 MP; gambar diperkecil ke sisi maksimal 1600 px lalu dikonversi ke WebP.
- Header keamanan dan CSP dipasang di Nginx, dan di PHP untuk server pengembangan. Kalau CSP diubah, ubah di keduanya.
- Cookie sesi hanya dibuat di area admin; pengunjung katalog tidak mendapat sesi.
- Folder `config/`, `includes/`, `database/`, `cron/`, `deploy/`, `docker/`, `tests/`, dan `storage/` tidak boleh diakses langsung dari web.
