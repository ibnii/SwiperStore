# Hiasan hari besar

Hiasan katalog publik per hari besar, bisa dipasang dan dicopot tanpa menyentuh desain toko. Area admin tidak pernah dihias.

| Bagian | Isi |
|---|---|
| `config/hiasan.php` | Jadwal: tema apa, dari tanggal berapa sampai berapa |
| `includes/hiasan.php` | Memilih tema hari ini |
| `assets/hiasan/inti.css`, `inti.js` | Mesin bersama: letak, gerakan, dan bungkus kado. Jarang perlu diubah |
| `assets/hiasan/<tema>/` | Satu folder per tema: `gaya.css`, `tema.js`, dan gambarnya |

Titik pasangnya hanya di `includes/header.php` (penanda `data-hiasan` di `<html>` dan dua stylesheet) dan `includes/footer.php` (dua skrip). Tanpa tema aktif, tidak ada satu pun yang dimuat dan katalog kembali ke desain aslinya.

## Mencopot

- **Sementara atau permanen:** hapus baris temanya di `config/hiasan.php`.
- **Buang sekalian:** hapus juga foldernya di `assets/hiasan/`. Folder yang hilang tidak membuat galat; temanya hanya dilewati.

## Mengubah tanggal

```php
const JADWAL_HIASAN = [
    ['tema' => 'natal', 'dari' => '12-18', 'sampai' => '12-26'],           // berulang tiap tahun
    ['tema' => 'imlek', 'dari' => '2027-02-01', 'sampai' => '2027-02-08'], // hanya tahun itu
];
```

Tanggal Imlek dan Idul Fitri bergeser tiap tahun, jadi tulis tahunnya dan tambah baris baru tahun depan. Cek tanggal resminya di SKB libur nasional. Rentang boleh melewati tahun baru (`12-30` sampai `01-02`).

## Mencoba

- `/?hiasan=natal` menampilkan tema di luar tanggalnya.
- `/?hiasan=mati` menampilkan katalog tanpa hiasan.

Berlaku untuk halaman itu saja. Cek mode layar, mode kartu, `/akun/<kode>`, dan halaman 404, di desktop dan ponsel.

## Membuat tema baru

1. Salin folder `natal/` menjadi `<tema>/` (huruf kecil, angka, dan tanda hubung).
2. Ganti `natal` di `gaya.css`: selektor `[data-hiasan="<tema>"]` dan alamat gambarnya.
3. Ganti gambar dan warnanya sesuai tabel di bawah. Bagian yang tidak dipakai dihapus saja; mesinnya melewati bagian yang kosong.
4. Tambahkan barisnya di `config/hiasan.php`, lalu jalankan `php tests/unit.php`.

### `gaya.css`

| Variabel | Untuk | Ukuran gambar |
|---|---|---|
| `--hiasan-logo` | Ornamen di lambang S | `viewBox="-60 -55 300 140"`, koordinatnya sama dengan `assets/img/lambang.svg`: puncak perisai di `(115, 11)`, bahu kiri `(12, 52)`, bahu kanan `(219, 51)` |
| `--hiasan-tepi` | Tepi atas kartu, foto, dan tutup kado | 288×16; 24 px kiri dan kanan jadi ujung, tengahnya diulang |
| `--hiasan-tepi-celah` | Warna penutup celah sambungan tepi | gradien dua warna tepinya |
| `--hiasan-tanah` | Latar teks footer di bawah pemandangan | samakan dengan warna paling bawah gambar `jauh` |
| `--hiasan-kertas-tombol`, `--hiasan-kertas-kartu` | Motif tombol beli dan akun terpilih | ubin yang bisa diulang, samar supaya teks tetap terbaca |
| `--hiasan-tutup-tombol`, `--hiasan-tutup-kartu` | Warna tutup kado | warna |
| `--hiasan-pita` | Pita kado | gradien |
| `--hiasan-cahaya` | Cahaya saat tombol disorot | gradien memudar ke bawah |

Kalau temanya butuh gaya khusus, tulis di file ini juga dengan awalan `[data-hiasan="<tema>"]`.

### `tema.js`

```js
pasangHiasan({
    partikel: {              // yang berjatuhan; hapus kalau tidak dipakai
        luasPerButir: 7200,  // makin kecil makin ramai
        maks: 190,
        jenis: [             // porsi = perbandingan; [min, maks]: butir yang dekat lebih besar, cepat, dan terang
            { gambar: "butir.svg", porsi: 0.84, ukuran: [5.2, 13], laju: [16, 50], terang: [0.36, 0.7] },
            { gambar: "kristal.svg", porsi: 0.16, ukuran: [10, 17], laju: [16, 50], terang: [0.55, 0.55], putar: 0.4 },
        ],
    },
    pemandangan: { jauh: "bukit.svg", dekat: "desa.svg" },  // latar bawah halaman; "dekat" boleh dihapus
    kado: { simpul: "pita.svg", hadiah: ["peti.svg"], pembawa: "parasut.svg" },  // "hadiah" dan "pembawa" boleh dihapus
});
```

Gambar partikel persegi dan wajib punya `width` dan `height`. `jauh` berukuran 1600×260. `hadiah` sekitar 64×60, duduk di atas tombol beli.

### Aturan

- Jangan menutupi foto, harga, atau tulisan tombol. Pemandangan tidak boleh berada di belakang teks yang panjang.
- Pakai warna toko di `assets/css/base.css` sebagai dasar; kontras teks minimal 4,5:1.
- Gambar digambar sendiri sebagai SVG, tanpa logo atau aset pihak lain.
- Server menyuruh browser menyimpan `/assets/` selama 30 hari. CSS dan JS otomatis diberi versi, tetapi gambar tidak: kalau isi gambar yang sudah tayang diubah, ganti juga nama filenya.
- Tombol "Hentikan animasi" dan mode hemat gerak sudah diurus mesin. Gerakan tambahan di `gaya.css` harus berhenti juga di `prefers-reduced-motion`.
