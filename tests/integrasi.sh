#!/usr/bin/env bash
# Tes alur lengkap di stack Docker terpisah (project "swiperstore-uji"). Data toko asli tidak disentuh.
# Pemakaian: tests/integrasi.sh            stack uji dihapus setelah selesai
#            BIARKAN=1 tests/integrasi.sh  stack uji dibiarkan hidup di http://127.0.0.1:8096

cd "$(dirname "${BASH_SOURCE[0]}")/.." || exit 1

export PORT_WEB="${PORT_WEB:-8096}"
B="http://127.0.0.1:${PORT_WEB}"
T="$(mktemp -d)"
J="$T/admin.jar"
K="$T/lain.jar"
V='https://youtu.be/dQw4w9WgXcQ'
MULAI="$(date -u +%FT%TZ)"
GAGAL=0

dc() { docker compose -p swiperstore-uji "$@"; }
app() { dc exec -T app "$@"; }
sql() { dc exec -T db psql -U swiperstore -d swiperstore -tAqc "$1"; }

selesai() {
    rm -rf "${T:?}"
    [[ -n "${BIARKAN:-}" ]] || dc down -v >/dev/null 2>&1
}
trap selesai EXIT

cek() {
    if [[ "$2" == "$3" ]]; then
        echo "LOLOS  $1"
    else
        echo "GAGAL  $1"
        echo "       harus: $3"
        echo "       dapat: $2"
        GAGAL=$((GAGAL + 1))
    fi
}

kode() { curl -s -o /dev/null -w '%{http_code}' "$@"; }
hitung() { grep -c -- "$1" <<<"$2"; }
csrf() { grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
token() { curl -s -b "$1" -c "$1" "$B$2" | csrf; }
sandi_baru() { PW="$(openssl rand -hex 12)"; app php database/03_buat_admin.php uji@contoh.test "$PW" >/dev/null; }

# masuk <jar> <token csrf> [opsi curl]
masuk() {
    local jar="$1" tok="$2"
    shift 2
    curl -s -o /dev/null -b "$jar" -c "$jar" --data-urlencode "csrf=$tok" -d email=uji@contoh.test --data-urlencode "kata_sandi=$PW" "$@" "$B/admin/login"
}

# tambah <judul> <deskripsi> <berkas>; halaman jawabannya disimpan di $T/jawab
tambah() {
    curl -s -o "$T/jawab" -w '%{http_code}' -b "$J" -c "$J" --form-string "csrf=$(token "$J" /admin/akun/baru)" \
        --form-string "judul=$1" -F "deskripsi=$2" --form-string harga=1.500.000 --form-string "tautan_video=$V" \
        -F "gambar=@$3;type=image/jpeg" "$B/admin/akun/baru"
}

# edit <id> <token> [opsi curl]
edit() {
    local id="$1" tok="$2"
    shift 2
    curl -s -b "$J" -c "$J" -d "csrf=$tok" -d "judul=Judul Baru" -d harga=1400000 --data-urlencode "tautan_video=$V" "$@" "$B/admin/akun/$id/edit"
}

dc up -d --build --wait db app web >/dev/null 2>&1 || { echo "Stack uji gagal dijalankan." >&2; exit 1; }
for _ in $(seq 1 30); do [[ "$(kode "$B/api/health")" == 200 ]] && break; sleep 1; done

sql "truncate akun, admin, percobaan_login restart identity cascade; alter sequence akun_kode_seq restart"
app sh -c 'rm -rf storage/trash/* storage/uploads/listings/* storage/sessions/sess_*'
app php -r '$g = imagecreatetruecolor(1920, 1080); for ($n = 0; $n < 4000; $n++) { $x = rand(0, 1900); $y = rand(0, 1060); imagefilledrectangle($g, $x, $y, $x + rand(5, 160), $y + rand(5, 90), imagecolorallocate($g, rand(0, 255), rand(0, 255), rand(0, 255))); } imagejpeg($g, null, 88);' >"$T/foto.jpg"
echo "bukan gambar" >"$T/palsu.jpg"
printf 'Deskripsi rusak \xff\xfe teks' >"$T/rusak.txt"

echo "== Tambah dan edit akun"
sandi_baru
masuk "$J" "$(token "$J" /admin/login)"
cek "tambah akun" "$(tambah 'M416 Glacier Conqueror' 'Skin lengkap dan rank tinggi.' "$T/foto.jpg")" 303
TOK="$(token "$J" /admin/akun/1/edit)"
kode -b "$J" -c "$J" -d "csrf=$TOK" -d terjual=1 "$B/admin/akun/1/status" >/dev/null
edit 1 "$TOK" -d "deskripsi=Deskripsi akun uji baru" >/dev/null
cek "form edit lama tidak membatalkan status terjual" "$(sql 'select judul, harga, terjual, terjual_pada is not null from akun where id = 1')" "Judul Baru|1400000|t|t"
kode -b "$J" -c "$J" -d "csrf=$TOK" -d terjual=0 "$B/admin/akun/1/status" >/dev/null
edit 1 "$TOK" -d "deskripsi=Deskripsi akun uji baru" -d terjual=1 >/dev/null
cek "form edit lama tidak menandai terjual lagi" "$(sql 'select terjual from akun where id = 1')" f

echo "== Rasio video"
sql 'update akun set rasio_video = 1.333 where id = 1'
edit 1 "$TOK" -d "deskripsi=Deskripsi akun uji baru" >/dev/null
cek "rasio tetap kalau videonya tidak diganti" "$(sql 'select rasio_video from akun where id = 1')" 1.333
cek "rasio sampai ke pemutar" "$(hitung 'data-rasio="1.333"' "$(curl -s "$B/akun/SWP-0001")")" 1
kode -b "$J" -c "$J" -d "csrf=$TOK" -d "judul=Judul Baru" -d harga=1400000 -d "deskripsi=Deskripsi akun uji baru" --data-urlencode 'tautan_video=https://www.tiktok.com/@toko/video/7123456789012345678' "$B/admin/akun/1/edit" >/dev/null
cek "rasio ikut berganti bersama videonya" "$(sql 'select rasio_video from akun where id = 1')" 0.563
edit 1 "$TOK" -d "deskripsi=Deskripsi akun uji baru" >/dev/null

echo "== Pesan galat"
H="$(edit 1 "$TOK" -d "deskripsi=Deskripsi%20rusak%20%FF%FE%20teks")"
cek "galat database tidak tampil di form edit" "$(hitung SQLSTATE "$H") $(hitung 'Perubahan gagal disimpan' "$H")" "0 1"
tambah 'Akun Rusak' "<$T/rusak.txt" "$T/foto.jpg" >/dev/null
cek "galat database tidak tampil di form tambah" "$(grep -c SQLSTATE "$T/jawab") $(grep -c 'Akun gagal disimpan' "$T/jawab")" "0 1"
cek "galat database masuk log" "$(dc logs --since "$MULAI" app 2>&1 | grep -c -E 'Gagal (memperbarui|menyimpan) akun: SQLSTATE')" 2
tambah 'Akun Palsu' 'Deskripsi akun uji' "$T/palsu.jpg" >/dev/null
cek "galat foto tampil di Thumbnail" "$(grep -c 'id="gambar-error">Format gambar harus JPG, PNG, atau WebP.' "$T/jawab")" 1

echo "== Gambar turunan"
G="$(sql 'select jalur_gambar from akun where id = 1')"
D="${G%.webp}"
cek "gambar kecil dan pratinjau dibuat saat unggah" "$(app sh -c "ls storage/uploads/$D* | wc -l" | tr -d ' ')" 3
cek "gambar kecil bersisi terpanjang 640" "$(app php -r '[$l, $t] = getimagesize($argv[1]); echo max($l, $t);' "storage/uploads/$D-kecil.webp")" 640
cek "gambar pratinjau 1200 px, JPG, di bawah 300 KB" "$(app php -r '$i = getimagesize($argv[1]); echo $i[0], " ", $i["mime"], " ", filesize($argv[1]) < 300 * 1024 ? "ya" : "tidak";' "storage/uploads/$D-bagikan.jpg")" "1200 image/jpeg ya"
cek "gambar turunan bisa dibuka publik" "$(kode "$B/media/$D-kecil.webp") $(kode "$B/media/$D-bagikan.jpg")" "200 200"
app sh -c "rm storage/uploads/$D-*"
cek "tanpa gambar kecil, katalog memakai foto asli" "$(hitung "$D-kecil" "$(curl -s "$B/?tampilan=kartu")")" 0
dc exec -T -u www-data app php cron/buat_turunan.php >/dev/null
cek "cron/buat_turunan.php melengkapi foto lama" "$(app sh -c "ls storage/uploads/$D* | wc -l" | tr -d ' ')" 3
cek "katalog memakai gambar kecil" "$([[ "$(hitung "$D-kecil" "$(curl -s "$B/?tampilan=kartu")")" -gt 0 ]] && echo ya)" ya

echo "== Pencarian dan urutan"
sql "insert into akun (judul, deskripsi, harga, penyedia_video, tautan_video, jalur_gambar, terjual, terjual_pada, dibuat_pada)
     select judul, deskripsi, harga, 'youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', '$G', terjual, case when terjual then now() end, now() + g * interval '1 minute'
     from (values (1, 'M416 Glacier Max', 'Rank Conqueror musim lalu.', 5000000, false),
                  (2, 'Akun Sultan', 'Semua set lengkap, bonus AWM Godzilla.', 9000000, false),
                  (3, 'M416 Glacier Murah', 'Sudah laku.', 100000, true)) d(g, judul, deskripsi, harga, terjual)"
judul() { curl -s -G "$B/" -d tampilan=kartu --data-urlencode "q=$1" -d "sort=${2:-terbaru}" | grep 'kartu__judul' | sed 's/<[^>]*>//g;s/^ *//' | paste -sd, -; }
cek "cari kode akun" "$(judul SWP-0004)" "$(sql "select judul from akun where kode = 'SWP-0004'")"
cek "cari kode singkat" "$(judul swp4)" "$(sql "select judul from akun where kode = 'SWP-0004'")"
cek "cari isi deskripsi" "$(judul godzilla)" "Akun Sultan"
cek "beberapa kata, urutan bebas, lintas kolom" "$(judul 'conqueror glacier')" "M416 Glacier Max"
cek "semua kata harus cocok" "$(judul 'glacier godzilla')" ""
cek "akun tersedia tampil lebih dulu" "$(judul glacier)" "M416 Glacier Max,M416 Glacier Murah"
cek "termurah tetap mendahulukan yang tersedia" "$(judul glacier termurah)" "M416 Glacier Max,M416 Glacier Murah"
H="$(curl -s "$B/?q=glacier")"
cek "kata yang dicari disorot di judul" "$([[ "$(hitung '<mark class="sorot">Glacier</mark> Max' "$H")" -gt 0 ]] && echo ya)" ya
cek "kartu menampilkan potongan deskripsi yang cocok" "$(hitung 'bonus AWM <mark class="sorot">Godzilla</mark>' "$(curl -s "$B/?q=godzilla&tampilan=kartu")")" 1
cek "pencarian tidak membuka celah HTML" "$(hitung '<script>x' "$(curl -s -G "$B/" --data-urlencode 'q=<script>x')")" 0
cek "hasil pencarian admin ikut disorot" "$([[ "$(hitung '<mark class="sorot">Glacier</mark>' "$(curl -s -b "$J" "$B/admin?q=glacier")")" -gt 0 ]] && echo ya)" ya

echo "== SEO dan pratinjau link"
kanonik() { curl -s "$B$1" | grep -o 'rel="canonical" href="[^"]*"' | sed 's/.*href="//;s/"//'; }
S="$(app php -r 'require "config/aplikasi.php"; echo URL_APLIKASI;')"
cek "kanonik detail tanpa pelacak" "$(kanonik '/akun/SWP-0001?fbclid=abc')" "$S/akun/SWP-0001"
cek "kanonik beranda tanpa mode tampilan" "$(kanonik '/?tampilan=kartu')" "$S/"
H="$(curl -s "$B/?q=glacier")"
cek "hasil pencarian tidak diindeks" "$(hitung 'content="noindex, follow"' "$H") $(hitung 'rel="canonical"' "$H")" "1 0"
H="$(curl -s "$B/")"
cek "beranda punya gambar pratinjau" "$(hitung 'property="og:image" content="'"$S"'/assets/img/bagikan.jpg' "$H")" 1
cek "gambar pratinjau beranda ada" "$(kode "$B/assets/img/bagikan.jpg")" 200
H="$(curl -s "$B/akun/SWP-0004")"
cek "detail memakai JPG pratinjau" "$(hitung 'property="og:image" content="'"$S/media/$D"'-bagikan.jpg"' "$H")" 1
sql "insert into akun (judul, deskripsi, harga, penyedia_video, tautan_video, jalur_gambar) values ('Foto Hilang', 'Fotonya tidak ada di server.', 1000, 'youtube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', 'listings/hilang.webp')"
cek "detail tetap terbuka walau fotonya hilang" "$(kode "$B/akun/$(sql "select kode from akun where judul = 'Foto Hilang'")")" 200
cek "data produk terbaca" "$(curl -s "$B/akun/SWP-0004" | grep -A1 'application/ld+json' | sed 's/<[^>]*>//g' | app php -r '$d = json_decode(trim(stream_get_contents(STDIN)), true); echo $d["@type"], " ", $d["sku"], " ", $d["offers"]["priceCurrency"], " ", basename($d["offers"]["availability"]);')" "Product SWP-0004 IDR $([[ "$(sql "select terjual from akun where kode = 'SWP-0004'")" == t ]] && echo SoldOut || echo InStock)"
H="$(curl -s "$B/sitemap.xml")"
cek "sitemap berisi beranda dan akun tersedia saja" "$(app php -r '$x = simplexml_load_string(stream_get_contents(STDIN)); echo count($x->url);' <<<"$H")" "$(sql 'select count(*) + 1 from akun where not terjual')"
cek "robots.txt menunjuk sitemap" "$(hitung "Sitemap: $S/sitemap.xml" "$(curl -s "$B/robots.txt")")" 1

echo "== Hiasan hari besar"
H="$(curl -s "$B/?hiasan=natal")"
cek "hiasan terpasang: penanda, gaya, dan skrip" "$(hitung '<html lang="id" data-hiasan="natal">' "$H") $(grep -o '/assets/hiasan/[^"?]*' <<<"$H" | tr '\n' ' ')" "1 /assets/hiasan/inti.css /assets/hiasan/natal/gaya.css /assets/hiasan/inti.js /assets/hiasan/natal/tema.js "
cek "tanpa hiasan tidak ada sisa di halaman" "$(hitung hiasan "$(curl -s "$B/?hiasan=mati")")" 0
cek "area admin tidak pernah dihias" "$(hitung hiasan "$(curl -s "$B/admin/login?hiasan=natal")")" 0
cek "semua berkas yang dipanggil tema ada" "$(app sh -c 'cd assets/hiasan && for t in */; do { grep -ho "/assets/hiasan/[^\")]*" "$t"gaya.css | sed "s#^/assets/hiasan/##"; grep -ho "\"[^\"]*\.svg\"" "$t"tema.js | tr -d "\"" | sed "s#^#$t#"; } | while read -r f; do [ -f "$f" ] || echo "$f"; done; done')" ""

echo "== Sesi dan header"
H="$(curl -s -D - -o /dev/null "$B/")"
cek "pengunjung katalog tidak dibuatkan sesi" "$(grep -c -i 'set-cookie' <<<"$H") $(grep -c -i 'no-store' <<<"$H")" "0 0"
cek "halaman admin tidak boleh disimpan browser" "$(curl -s -D - -o /dev/null -b "$J" "$B/admin" | grep -c -i '^cache-control:.*no-store')" 1
cek "header keamanan terkirim sekali" "$(grep -i -E '^(x-frame-options|x-content-type-options|referrer-policy|permissions-policy|content-security-policy|strict-transport-security):' <<<"$H" | wc -l | tr -d ' ')" 6
cek "router.php, tests, dan docker tertutup" "$(kode "$B/router.php") $(kode "$B/tests/unit.php") $(kode "$B/docker/php.ini")" "404 404 404"

echo "== Sesi habis dan notifikasi"
kode -c "$K" -b "$K" -d terjual=1 "$B/admin/akun/1/status?status=tersedia" >/dev/null
H="$(curl -s -b "$K" -c "$K" "$B/admin/login")"
cek "halaman login memberi tahu perubahan belum tersimpan" "$(hitung 'belum tersimpan' "$H")" 1
cek "setelah login kembali ke akun yang sama" "$(masuk "$K" "$(csrf <<<"$H")" -w '%{redirect_url}')" "$B/admin/akun/1/edit?status=tersedia"
TOK="$(token "$J" /admin/akun/1/edit)"
kode -b "$J" -c "$J" -d "csrf=$TOK" -d terjual=1 "$B/admin/akun/1/status" >/dev/null
cek "permintaan latar belakang tidak menghabiskan notifikasi" "$(hitung 'notif--sukses' "$(curl -s -b "$J" -H 'X-Latar: 1' "$B/admin")") $(hitung 'notif--sukses' "$(curl -s -b "$J" "$B/admin")")" "0 1"

echo "== Hapus bisa dibatalkan"
baris() { sql "select row_to_json(a) from akun a where id = $1"; }
hapus() { kode -b "$J" -c "$J" -d "csrf=$TOK" "$B/admin/akun/$1/hapus" >/dev/null; }
# kembalikan <id> [opsi curl]
kembalikan() { local id="$1"; shift; kode -d "id=$id" "$@" "$B/admin/terhapus.php"; }
LAMA="$(baris 1)"
hapus 1
cek "akun yang dihapus hilang dari katalog" "$(kode "$B/akun/SWP-0001")" 404
cek "akun yang dihapus muncul di Baru dihapus" "$(hitung 'name="id" value="1"' "$(curl -s -b "$J" "$B/admin/terhapus.php")")" 1
cek "daftar admin menautkan ke Baru dihapus" "$([[ "$(hitung 'href="/admin/terhapus.php"' "$(curl -s -b "$J" "$B/admin")")" -gt 0 ]] && echo ya)" ya
cek "mengembalikan tanpa login ditolak" "$(kembalikan 1) $(sql 'select count(*) from akun where id = 1')" "303 0"
cek "mengembalikan tanpa token ditolak" "$(kembalikan 1 -b "$J") $(sql 'select count(*) from akun where id = 1')" "400 0"
cek "akun bisa dikembalikan" "$(kembalikan 1 -b "$J" -d "csrf=$TOK")" 303
cek "isinya persis seperti sebelum dihapus" "$(baris 1)" "$LAMA"
cek "foto dan kedua salinannya ikut kembali" "$(app sh -c "ls storage/uploads/$D* | wc -l" | tr -d ' ') $(kode "$B/media/$G")" "3 200"
cek "akun yang sudah kembali hilang dari Baru dihapus" "$(hitung 'name="id" value="1"' "$(curl -s -b "$J" "$B/admin/terhapus.php")")" 0
kembalikan 1 -b "$J" -d "csrf=$TOK" >/dev/null
cek "mengembalikan dua kali tidak menggandakan akun" "$(sql "select count(*) from akun where kode = 'SWP-0001'")" 1
HILANG="$(sql "select id from akun where judul = 'Foto Hilang'")"
hapus "$HILANG"
kembalikan "$HILANG" -b "$J" -d "csrf=$TOK" >/dev/null
cek "akun tanpa foto tetap bisa dikembalikan" "$(sql "select count(*) from akun where id = $HILANG")" 1

echo "== Hapus dan trash"
app touch -d '30 days ago' "storage/uploads/$G"
app sh -c 'rm -rf storage/trash/*'
kode -b "$J" -c "$J" -d "csrf=$TOK" "$B/admin/akun/1/hapus" >/dev/null
dc exec -T -u www-data app php cron/bersihkan.php >/dev/null
cek "foto lama yang baru dihapus masih ada di trash" "$(app sh -c 'ls storage/trash/*.webp | wc -l' | tr -d ' ')" 1
cek "gambar turunannya ikut dihapus" "$(app sh -c "ls storage/uploads/$D* 2>/dev/null | wc -l" | tr -d ' ')" 0
app sh -c 'touch -d "8 days ago" storage/trash/*'
dc exec -T -u www-data app php cron/bersihkan.php >/dev/null
cek "foto dan data akun yang 8 hari di trash dihapus" "$(app sh -c 'ls storage/trash | wc -l' | tr -d ' ')" 0

echo "== Reset kata sandi"
sandi_baru
cek "reset lewat terminal mengeluarkan sesi lama" "$(kode -b "$J" -c "$J" "$B/admin")" 303
masuk "$J" "$(token "$J" /admin/login)"
cek "kata sandi baru bisa dipakai masuk" "$(kode -b "$J" -c "$J" "$B/admin")" 200

echo "== Pembatas login"
# Sepuluh tebakan salah dari sepuluh IP, seperti orang yang ingin mengunci pemilik.
serang() { for n in $(seq 10); do PW=salah masuk "$T/asing$n" "$(token "$T/asing$n" /admin/login)" -H "CF-Connecting-IP: 198.51.100.$n"; done; }
# coba <jar> <ip>: masuk dengan kata sandi yang benar
coba() { masuk "$1" "$(token "$1" /admin/login)" -H "CF-Connecting-IP: $2" -w '%{http_code}'; }
tanpa_sesi() { grep -v SWIPERSTORE "$J" >"$T/pemilik"; }
tanpa_sesi
serang
cek "perangkat baru ditolak setelah 10 kali gagal" "$(coba "$T/baru" 192.0.2.50)" 429
cek "perangkat yang pernah masuk tidak ikut terkunci" "$(coba "$T/pemilik" 192.0.2.50)" 303
tanpa_sesi
for _ in 1 2 3 4 5; do PW=salah masuk "$T/pemilik" "$(token "$T/pemilik" /admin/login)" -H 'CF-Connecting-IP: 192.0.2.51'; done
cek "perangkat yang pernah masuk tetap dibatasi per IP" "$(coba "$T/pemilik" 192.0.2.51)" 429
PW2="$(openssl rand -hex 12)"
cek "ganti kata sandi lewat panel" "$(kode -b "$J" -c "$J" -d "csrf=$(token "$J" /admin/kata-sandi)" -d "sandi_lama=$PW" -d "sandi_baru=$PW2" -d "sandi_ulang=$PW2" "$B/admin/kata-sandi")" 303
PW="$PW2"
cp "$T/pemilik" "$T/lama"
tanpa_sesi
serang
cek "tanda perangkat lama hangus setelah kata sandi diganti" "$(coba "$T/lama" 192.0.2.52)" 429
cek "perangkat yang mengganti kata sandi tetap dikenali" "$(coba "$T/pemilik" 192.0.2.52)" 303
serang
sandi_baru
cek "reset lewat terminal membuka kunci login" "$(coba "$T/baru2" 192.0.2.53)" 303

echo "== Halaman gangguan"
gangguan() { curl -s -D "$T/kepala" "$B$1" >"$T/jawab"; echo "$(awk 'NR == 1 { print $2 }' "$T/kepala") $(grep -c '<h1.*Sedang ada gangguan' "$T/jawab") $(grep -c SQLSTATE "$T/jawab")"; }
sql 'alter table akun rename to akun_simpan'
cek "galat tak terduga menampilkan halaman gangguan" "$(gangguan /)" "500 1 0"
sql 'alter table akun_simpan rename to akun'
cek "galat tak terduga masuk log" "$(dc logs --since "$MULAI" app 2>&1 | grep -c 'Galat tidak tertangani: SQLSTATE')" 1
dc stop db >/dev/null 2>&1
cek "database mati menampilkan halaman gangguan" "$(gangguan /)" "503 1 0"
cek "mesin pencari diminta kembali nanti" "$(grep -c -i '^retry-after:' "$T/kepala")" 1
cek "area admin juga mendapat halaman gangguan" "$(gangguan /admin)" "503 1 0"
cek "pemantau membaca gangguan" "$(kode "$B/api/health")" 503
dc up -d --wait db >/dev/null 2>&1
cek "toko pulih begitu database menyala" "$(kode "$B/")" 200

cek "log tanpa galat PHP" "$(dc logs --since "$MULAI" app 2>&1 | grep -c -E 'PHP (Fatal|Warning|Deprecated|Notice)')" 0

[[ $GAGAL -eq 0 ]] && echo "Semua lolos." || echo "$GAGAL gagal."
exit $((GAGAL > 0))
