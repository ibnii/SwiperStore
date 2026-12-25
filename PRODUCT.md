# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Pemilik sekaligus admin Swiper Store. Bekerja sendiri, sering membuka dashboard dari ponsel maupun desktop untuk memantau akun mana yang masih tersedia, menandai akun terjual, dan sesekali menambah atau memperbaiki listing.

## Product Purpose

Menjual akun PUBG premium secara langsung lewat WhatsApp. Dashboard admin menjaga katalog tetap akurat: akun yang sudah terjual tidak lagi tampil sebagai stok tersedia. Sukses berarti admin bisa memperbarui status tanpa ragu dan pembeli tidak pernah menghubungi untuk akun yang sudah laku.

## Positioning

Katalog akun PUBG yang dikurasi dengan informasi harga dan status yang jujur, tanpa proses checkout berlapis: pembeli memilih akun, lalu langsung menghubungi penjual lewat WhatsApp.

## Operating Context

- Admin login lewat `/admin/login`; sesi disimpan di database dan bertahan 7 hari.
- Pekerjaan paling sering: memindai daftar akun dan menandai terjual/tersedia.
- Listing ditambah dan diedit satu per satu lewat form; belum ada aksi massal.
- Thumbnail diunggah sebagai JPG/PNG/WebP lalu dikonversi ke WebP.
- Katalog publik hanya menampilkan data dari tabel `akun`.

## Capabilities and Constraints

- PHP native tanpa Composer, Node, atau build step; CSS dan JavaScript ditulis langsung.
- PostgreSQL; kode akun berformat `SWP-0001` dan dibuat otomatis.
- Filter status: semua, tersedia, terjual. Paginasi server-side.
- Aksi per akun: edit, ubah status, hapus (dengan halaman konfirmasi, bisa dikembalikan selama 7 hari), semuanya dari panel detail.
- Form memakai CSRF token; semua output di-escape.
- Admin mencari dari judul dan kode; pembeli juga dari deskripsi. Kata yang dicari disorot di hasil. Belum ada aksi massal.
- Katalog publik menampilkan akun tersedia lebih dulu, apa pun urutan yang dipilih.

## Brand Commitments

- Nama: Swiper Store.
- Katalog publik: warna dari logo (diganti dari hitam-emas atas permintaan pemilik, 2026-12-24). Biru tua untuk latar, perunggu untuk tombol, tautan, dan harga di daftar, perak untuk pilihan yang aktif. Bebas Neue untuk judul akun; Plus Jakarta Sans untuk teks dan tulisan merek.
- Logo di katalog publik: lambang S tanpa kotak latar (`lambang.svg`). Panel admin dan favicon tetap memakai versi berkotak.
- Nada bahasa Indonesia yang langsung dan sopan.
- Panel admin punya tampilan sendiri, "Buku Stok" (dipilih pemilik 2026-12-22): dua panel, daftar di kiri dan detail di kanan. Tema terang putih-biru tua dengan stabilo kuning untuk harga yang tersedia; tema gelap memakai palet GitHub Dark. Tema diganti lewat tombol di kepala halaman.

## Evidence on Hand

- Data akun nyata sudah dikosongkan pada 2026-10-24; template desain memakai data contoh sintetis.
- Aset merek yang ada: logo dari profil TikTok @swiperstoree (`logo.webp`, `favicon.png`), lambang S dalam bentuk vektor (`lambang.svg`), dua file font WOFF2, dan stylesheet di `assets/`.

## Product Principles

1. Status stok harus terbaca dalam sekali pandai, bukan setelah membaca tombol.
2. Aksi yang paling sering dipakai mendapat ruang paling besar; aksi berisiko disembunyikan tetapi tetap terjangkau.
3. Dashboard harus tetap cepat dipakai di layar ponsel tanpa scroll berlebihan.
4. Identitas biru tua, perunggu, dan perak dari logo dipertahankan di katalog publik; kemewahan datang dari presisi, bukan ornamen. Pengecualiannya hiasan hari besar, yang hanya tampil sesuai jadwal dan bisa dicopot tanpa mengubah desain dasarnya.
5. Jangan menambah fitur yang belum ada di backend hanya demi tampilan.

## Accessibility & Inclusion

- Target WCAG 2.2 AA untuk kontras teks dan fokus keyboard.
- Semua aksi harus dapat dipakai dengan keyboard dan pembaca layar; status tidak boleh dibedakan hanya lewat warna.
- Target sentuh minimal 44×44 px di layar ponsel.
