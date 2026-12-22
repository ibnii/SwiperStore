# Todolist Swiper Store

Catatan serah terima untuk sesi berikutnya. Terakhir diperbarui: 22 Desember 2026.
Centang yang selesai, dan perbarui bagian "Kondisi sekarang" kalau berubah.

## Kondisi sekarang

- Toko ini menjual **akun PUBG**, bukan item. Gambar dan teks harus menunjukkan akun (tier, level, isi inventory).
- Desain katalog yang dipilih: **A, "Panggung"** (satu akun satu layar, digulir seperti feed video). Sudah terpasang di katalog dan halaman detail asli.
- Website berjalan di laptop lewat OrbStack: http://localhost:8000 (admin di `/admin`). Cara menjalankan ada di `README.md`.
- Database Docker masih baru: 0 akun dijual, 0 admin.
- Desain A, Docker, dan prototipe sudah di-commit di branch `main`. Belum di-push; cek dengan `git status`.

## Harus dikerjakan

### 1. Mengisi toko (pemilik)

- [ ] Buat akun admin: `docker compose exec app php database/03_buat_admin.php email@domain`
- [ ] Tambah akun pertama lewat `/admin`, dengan foto dan video asli.
- [ ] Lihat hasilnya di ponsel dan desktop dengan foto asli. Selama ini baru diuji dengan gambar contoh 16:9; screenshot inventory yang ramai atau berbentuk tegak bisa terpotong.

### 2. Push

- [ ] Minta izin pemilik lewat chat sebelum push ke GitHub.

### 3. Database lama

- [ ] Volume Docker `swiperstore_swiperstore_pgdata` berisi database Swiper Store versi lama dan belum pernah diperiksa. Tanyakan ke pemilik apakah datanya masih dibutuhkan. **Jangan dihapus tanpa izin.**

### 4. Merapikan

- [ ] Hapus `prototipe/` dan `.claude/launch.json` setelah pemilik yakin dengan desain A. Admin prototipe tidak memakai login, jadi jangan pernah dibuka ke internet.
- [ ] Perbarui `PRODUCT.md`: masih menulis "Tidak ada pencarian admin", padahal sudah ada.
- [ ] Perbarui bagian struktur di `README.md`: tambah `docker/`, `compose.yml`, dan `assets/js/katalog.js`.
- [ ] Uji video TikTok dan Google Drive di katalog. Baru YouTube yang sudah dicoba.
- [ ] Siapkan backup untuk database dan foto di Docker. `deploy/backup/backup.sh` dibuat untuk VPS dan belum disesuaikan.

## Nanti: pindah ke VPS

Dikerjakan saat toko mulai berkembang. Pemilik yang menentukan waktunya.

- [ ] Pilih cara deploy: Docker (`compose.yml`) atau Nginx dan PHP-FPM langsung (panduan di `README.md`, konfigurasi di `deploy/`).
- [ ] Sesuaikan `server_name` di `deploy/nginx/swiperstore.conf` dan `URL_APLIKASI` di `config/aplikasi.php`.
- [ ] Pindahkan database dan foto dari volume Docker laptop.
- [ ] Ganti kata sandi database bawaan di `config/koneksi.php`, karena nilainya sudah ada di riwayat git.
- [ ] Pasang HTTPS, cron pembersihan, dan backup harian.
- [ ] Kalau memakai Docker di belakang proxy, pastikan IP asli pengunjung diteruskan. Tanpa itu, pembatas login menganggap semua orang satu IP.

## Keputusan yang sudah diambil

| Keputusan | Alasan |
|---|---|
| Desain A, bukan B (Daftar Harga) atau C (Cari Budget) | Dipilih pemilik |
| Laptop lewat OrbStack dulu, VPS belakangan | Dipilih pemilik |
| Tidak memakai Vercel | Paket gratis dilarang untuk toko, Pro $20/bulan, dan penyimpanan file tidak permanen |
| Video demo di website asli memakai URL saja | Mengikuti project awal. Unggah file video hanya ada di prototipe; tanyakan dulu kalau mau ditambahkan |
| Tetap hitam-emas, Bebas Neue, dan Plus Jakarta Sans | Identitas merek di `PRODUCT.md` |

## Aturan kerja

- Jangan commit, push, atau membuat PR tanpa izin eksplisit di chat. Izin berlaku untuk satu kali aksi.
- Jangan menambahkan `Co-Authored-By` atau atribusi AI di commit.
- Jangan menjalankan `docker compose down -v`: perintah itu menghapus database dan semua foto.
- Jangan menyentuh container lain di OrbStack (`pbl-*`, `pbo`, `jobsheet14-*`, `skillbridge-pg`). Itu project lain.
- Untuk menguji, pakai project Docker terpisah supaya data asli aman:

  ```bash
  PORT_WEB=8096 docker compose -p swiperstore-uji up -d
  PORT_WEB=8096 docker compose -p swiperstore-uji down -v
  ```

- Kata sandi database ada di `.env` (tidak ikut git). Jangan ditampilkan di chat atau disalin ke file lain.

## Peta file desain A

| File | Isi |
|---|---|
| `index.php` | Katalog: feed akun dan daftar di samping |
| `akun/detail.php` | Halaman detail akun |
| `includes/media_akun.php` | Thumbnail dan tombol video demo |
| `includes/beli_akun.php` | Kode, status, harga, dan tombol WhatsApp |
| `includes/saring_katalog.php` | Pencarian dan filter di header |
| `assets/css/katalog.css`, `detail.css`, `media.css` | Gaya katalog, detail, dan bagian yang dipakai bersama |
| `assets/js/katalog.js` | Filter otomatis, pemutar video, dan penanda akun aktif |
| `compose.yml`, `docker/` | Website di Docker |
