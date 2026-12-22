# PROTOTIPE (sekali pakai, bukan kode produksi)

Pertanyaan: seperti apa seharusnya tampilan baru katalog Swiper Store?

- `/?variant=A|B|C`: tiga varian katalog publik.
- `/admin`: panel admin yang sama dengan project (tanpa login), datanya langsung tampil di ketiga varian.

Jalankan dari root project:

```bash
php -d upload_max_filesize=100M -d post_max_size=120M -S localhost:8080 prototipe/router.php
```

- Akun awal, gambar, dan video adalah contoh sintetis. Tidak memakai database.
- Data dan unggahan disimpan di `simpanan/` (diabaikan git). Hapus isinya kecuali `.gitignore` untuk kembali ke awal.
- Beda dari admin asli: video juga bisa diunggah sebagai file, dan tidak ada login.
- Tombol WhatsApp memakai nomor asli dari `config/aplikasi.php`.
- Setelah satu arah dipilih, tulis ulang ke halaman asli lalu hapus folder ini.
