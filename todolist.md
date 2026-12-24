# Todolist Swiper Store

Catatan serah terima untuk sesi berikutnya. Terakhir diperbarui: 22 Desember 2026.
Centang yang selesai, dan perbarui bagian "Kondisi sekarang" kalau berubah.

## Kondisi sekarang

- Toko ini menjual **akun PUBG**, bukan item. Gambar dan teks harus menunjukkan akun (tier, level, isi inventory).
- Desain katalog yang dipilih: **A, "Panggung"** (satu akun satu layar, digulir seperti feed video). Sudah terpasang di katalog dan halaman detail asli.
- Website berjalan di laptop lewat OrbStack: http://localhost:8000 (admin di `/admin`). Cara menjalankan ada di `README.md`.
- Database Docker masih baru: 0 akun dijual, 0 admin.
- Desain A, Docker, tunnel, dan backup sudah ada di GitHub (`main`).
- Admin bisa mengganti kata sandi di `/admin/kata-sandi`; perangkat lain otomatis keluar.
- Website sudah online di https://ss.ibni.me lewat Cloudflare Tunnel, selama laptop menyala.
- Backup harian berjalan ke `../SwiperStore-backup/swiperstore-lokal/`.

## Harus dikerjakan

### 1. Mengisi toko (pemilik)

- [ ] Buat akun admin: `docker compose exec app php database/03_buat_admin.php email@domain`
- [ ] Tambah akun pertama lewat `/admin`, dengan foto dan video asli.
- [ ] Lihat hasilnya di ponsel dan desktop dengan foto asli. Selama ini baru diuji dengan gambar contoh 16:9; screenshot inventory yang ramai atau berbentuk tegak bisa terpotong.

### 2. Menyalakan Cloudflare Tunnel (pemilik)

- [x] Buat tunnel, isi `TUNNEL_TOKEN` di `.env`, dan jalankan `docker compose --profile tunnel up -d`.
- [x] Di dashboard Cloudflare, tambahkan public hostname `ss.ibni.me` ke `http://web:80`. Website sudah dicek dari internet.
- [ ] Coba login admin dan unggah foto lewat `https://ss.ibni.me`.
- [ ] Buat ulang token tunnel (sempat dikirim lewat chat), lalu ganti di `.env`.
- [x] Aktifkan Always Use HTTPS di Cloudflare. Dicek 24 Desember 2026: HTTP dialihkan ke HTTPS.

### 3. Commit dan push

- [ ] Minta izin pemilik lewat chat sebelum commit dan push ke GitHub.

### 4. Database lama

- [x] Volume `swiperstore_swiperstore_pgdata` sudah diperiksa: PostgreSQL 16 berisi 25 listing contoh dan 1 admin dari versi Next.js.
- [x] Volumenya sudah dihapus dengan izin pemilik.

### 5. Merapikan

- [x] Hapus `prototipe/` dan `.claude/launch.json` (masih ada di riwayat git).
- [x] Perbarui `PRODUCT.md` dan struktur di `README.md`.
- [x] Uji video: Google Drive jalan. TikTok diganti ke pemutar resmi terbaru, tetapi video contoh tetap menampilkan ajakan membuka aplikasi TikTok.
- [ ] Coba satu video TikTok milik toko sendiri. Kalau hasilnya sama, pakai YouTube atau Google Drive.
- [x] Backup database dan foto di Docker, termasuk uji pemulihannya.
- [ ] Salin folder backup ke tempat di luar laptop secara berkala.

## Nanti: pindah ke VPS

Dikerjakan saat toko mulai berkembang. Pemilik yang menentukan waktunya.

- [ ] Pilih cara deploy: Docker (`compose.yml`) atau Nginx dan PHP-FPM langsung (panduan di `README.md`, konfigurasi di `deploy/`).
- [ ] Sesuaikan `server_name` di `deploy/nginx/swiperstore.conf` dan `URL_APLIKASI` di `config/aplikasi.php`.
- [ ] Pindahkan database dan foto dari volume Docker laptop.
- [ ] Ganti kata sandi database bawaan di `config/koneksi.php`, karena nilainya sudah ada di riwayat git.
- [ ] Pasang HTTPS, cron pembersihan, dan backup harian.
- [x] IP asli pengunjung diteruskan lewat Cloudflare Tunnel (`docker/ip-asli.conf`). Kalau memakai proxy lain, sesuaikan header-nya.

## Keputusan yang sudah diambil

| Keputusan | Alasan |
|---|---|
| Desain A, bukan B (Daftar Harga) atau C (Cari Budget) | Dipilih pemilik |
| Laptop lewat OrbStack dulu, VPS belakangan | Dipilih pemilik |
| Tidak memakai Vercel | Paket gratis dilarang untuk toko, Pro $20/bulan, dan penyimpanan file tidak permanen |
| Video demo di website asli memakai URL saja | Mengikuti project awal. Unggah file video hanya pernah ada di prototipe; tanyakan dulu kalau mau ditambahkan |
| Di ponsel tegak, satu akun satu layar dengan geseran menempel seperti TikTok; video diputar saat ditekan | Dipilih pemilik 24 Desember 2026 |
| Warna katalog mengikuti logo: biru tua, perunggu, dan perak (sebelumnya hitam-emas) | Diminta pemilik 24 Desember 2026 |
| Hiasan hari besar berupa modul: satu mesin, satu folder per tema, satu file jadwal | Diminta pemilik 24 Desember 2026, supaya bisa dicopot dan diganti (Imlek, Idul Fitri) tanpa membangun ulang |
| Tetap Bebas Neue dan Plus Jakarta Sans | Identitas merek di `PRODUCT.md` |

## Aturan kerja

- Jangan commit, push, atau membuat PR tanpa izin eksplisit di chat. Izin berlaku untuk satu kali aksi.
- Jangan menambahkan `Co-Authored-By` atau atribusi AI di commit.
- Jangan menjalankan `docker compose down -v`: perintah itu menghapus database dan semua foto.
- Jangan menyentuh container lain di OrbStack (`pbl-*`, `pbo`, `jobsheet14-*`, `skillbridge-pg`). Itu project lain.
- Untuk menguji, pakai project Docker terpisah supaya data asli aman. Jangan pakai `--profile tunnel` di sana: tokennya sama, jadi pengunjung asli bisa masuk ke website uji.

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
| `includes/cari.php` | Pencarian per kata, sorotan, dan cuplikan deskripsi |
| `assets/css/katalog.css`, `detail.css`, `media.css` | Gaya katalog, detail, dan bagian yang dipakai bersama |
| `assets/js/katalog.js` | Filter otomatis, pemutar video, dan penanda akun aktif |
| `config/hiasan.php`, `assets/hiasan/` | Jadwal dan tema hiasan hari besar; panduannya di `docs/hiasan.md` |
| `compose.yml`, `docker/` | Website, tunnel, dan backup di Docker |
