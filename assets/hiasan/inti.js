/*
 * Mesin hiasan hari besar. Dimuat sebelum <tema>/tema.js, yang memanggil pasangHiasan() dengan pengaturannya.
 * Bagian yang tidak diisi tema tidak dipasang. Panduannya di docs/hiasan.md.
 */
function pasangHiasan({ partikel, pemandangan, kado }) {
    const RUANG_HADIAH = 68;
    const akar = document.documentElement;
    const kurangiGerak = matchMedia("(prefers-reduced-motion: reduce)");
    const acak = (min, maks) => min + Math.random() * (maks - min);
    const alamat = (berkas) => `/assets/hiasan/${akar.dataset.hiasan}/${berkas}`;

    const gambar = (berkas, kelas) => {
        const img = document.createElement("img");
        img.src = alamat(berkas);
        img.alt = "";
        img.className = kelas;
        return img;
    };

    const elemenHias = (tag, kelas) => {
        const elemen = document.createElement(tag);
        elemen.className = kelas;
        elemen.setAttribute("aria-hidden", "true");
        return elemen;
    };

    // Mode layar tidak punya footer, jadi pemandangannya dipasang di dasar layar, di belakang isinya.
    const pasangPemandangan = ({ jauh, dekat }) => {
        const elemen = elemenHias("div", "hiasan-pemandangan");
        elemen.append(gambar(jauh, "hiasan-pemandangan__jauh"));

        if (dekat) {
            elemen.append(gambar(dekat, "hiasan-pemandangan__dekat"));
        }

        (document.querySelector(".situs-footer") ?? document.body).prepend(elemen);
    };

    const pasangPartikel = ({ luasPerButir, maks, jenis }) => {
        const SISI = 64;
        const kanvas = elemenHias("canvas", "hiasan-partikel");
        const kuas = kanvas.getContext("2d");
        document.body.prepend(kanvas);

        let lebar = 0;
        let tinggi = 0;
        let butir = [];
        let kotakHarga = [];
        let rangka = 0;
        let terakhir = 0;
        let cekBerikut = 0;

        // Gambar SVG disalin sekali ke kanvas kecil supaya murah digambar berulang.
        const cetakan = jenis.map(({ gambar: berkas }) => {
            const cetak = document.createElement("canvas");
            cetak.width = SISI;
            cetak.height = SISI;
            const img = new Image(SISI, SISI);
            img.addEventListener("load", () => {
                cetak.getContext("2d").drawImage(img, 0, 0, SISI, SISI);
                lukis(terakhir / 1000);
            });
            img.src = alamat(berkas);
            return cetak;
        });

        const pilihJenis = () => {
            let undian = Math.random() * jenis.reduce((jumlah, { porsi }) => jumlah + porsi, 0);
            const nomor = jenis.findIndex(({ porsi }) => (undian -= porsi) < 0);
            return Math.max(nomor, 0);
        };

        // Butir yang dekat lebih besar, lebih terang, dan lebih cepat.
        const buatButir = () => {
            const nomor = pilihJenis();
            const { ukuran, laju, terang, putar = 0 } = jenis[nomor];
            const dekat = Math.random() ** 1.6;
            const antara = ([min, puncak]) => min + (puncak - min) * dekat;

            return {
                cetak: cetakan[nomor],
                x: acak(0, lebar),
                y: acak(0, tinggi),
                ukuran: antara(ukuran),
                laju: antara(laju),
                terang: antara(terang),
                putar: acak(-putar, putar),
                ayun: acak(5, 18),
                tempo: acak(0.3, 0.8),
                fase: acak(0, Math.PI * 2),
            };
        };

        // Partikel tidak digambar di belakang harga: butir di antara angka bisa terbaca sebagai titik.
        const cariHarga = () => {
            kotakHarga = [...document.querySelectorAll(".slide .beli__harga, .detail .beli__harga, .rel__harga")]
                .map((elemen) => elemen.getBoundingClientRect())
                .filter((kotak) => kotak.bottom > 0 && kotak.top < tinggi);
        };
        const diHarga = (x, y, jari) => kotakHarga.some((kotak) => x > kotak.left - jari - 3
            && x < kotak.right + jari && y > kotak.top - jari && y < kotak.bottom + jari);

        const lukis = (detik) => {
            kuas.clearRect(0, 0, lebar, tinggi);

            butir.forEach((b) => {
                const x = b.x + Math.sin(detik * b.tempo + b.fase) * b.ayun;
                const jari = b.ukuran / 2;

                if (diHarga(x, b.y, jari)) {
                    return;
                }

                kuas.globalAlpha = b.terang;

                if (b.putar === 0) {
                    kuas.drawImage(b.cetak, x - jari, b.y - jari, b.ukuran, b.ukuran);
                    return;
                }

                kuas.save();
                kuas.translate(x, b.y);
                kuas.rotate(b.fase + detik * b.putar);
                kuas.drawImage(b.cetak, -jari, -jari, b.ukuran, b.ukuran);
                kuas.restore();
            });
        };

        const langkah = (waktu) => {
            // Jeda panjang (tab disembunyikan) tidak membuat partikel melompat.
            const selisih = Math.min((waktu - terakhir) / 1000, 0.05);
            terakhir = waktu;

            if (waktu > cekBerikut) {
                cariHarga();
                cekBerikut = waktu + 200;
            }

            butir.forEach((b) => {
                b.y += b.laju * selisih;

                if (b.y > tinggi + b.ukuran) {
                    b.y = -b.ukuran;
                    b.x = acak(0, lebar);
                }
            });

            lukis(waktu / 1000);
            rangka = requestAnimationFrame(langkah);
        };

        new ResizeObserver(() => {
            const skala = Math.min(devicePixelRatio, 2);
            lebar = kanvas.clientWidth;
            tinggi = kanvas.clientHeight;
            kanvas.width = lebar * skala;
            kanvas.height = tinggi * skala;
            kuas.setTransform(skala, 0, 0, skala, 0, 0);

            const jumlah = Math.min(maks, Math.round((lebar * tinggi) / luasPerButir));
            butir = butir.filter((b) => b.x <= lebar && b.y <= tinggi).slice(0, jumlah);

            while (butir.length < jumlah) {
                butir.push(buatButir());
            }

            cariHarga();
            lukis(terakhir / 1000);
        }).observe(kanvas);

        // Saat dihentikan, partikelnya tetap tampak di tempatnya.
        return (bergerak) => {
            cancelAnimationFrame(rangka);

            if (bergerak) {
                terakhir = performance.now();
                rangka = requestAnimationFrame(langkah);
            }
        };
    };

    // Tombol beli dan akun di daftar dibungkus sebagai kado; di daftar, tutupnya hanya tampil di akun yang terpilih.
    const pasangKado = ({ simpul, hadiah = [], pembawa }) => {
        const bungkus = (elemen) => {
            const tutup = elemenHias("span", "hiasan-tutup");
            tutup.append(gambar(simpul, "hiasan-tutup__simpul"));
            elemen.classList.add("hiasan-kado");
            elemen.append(tutup);
            return tutup;
        };

        document.querySelectorAll(".rel__akun").forEach(bungkus);

        const daftar = [...document.querySelectorAll(".tombol--utama.tombol--lebar")].map((tombol, i) => {
            const elemen = elemenHias("span", "hiasan-hadiah");

            if (hadiah.length > 0) {
                elemen.append(gambar(hadiah[i % hadiah.length], "hiasan-hadiah__isi"));
            }

            bungkus(tombol).append(elemen);
            return { elemen, tombol, harga: tombol.previousElementSibling };
        });

        // Hadiah hanya tampil kalau di sebelah harganya ada tempat.
        const cekRuang = () => {
            const rentang = document.createRange();
            const sisa = daftar.map(({ tombol, harga }) => {
                rentang.selectNodeContents(harga);
                return tombol.clientWidth - rentang.getBoundingClientRect().width;
            });
            daftar.forEach(({ elemen }, i) => { elemen.hidden = sisa[i] < RUANG_HADIAH; });
        };

        addEventListener("resize", cekRuang);
        document.fonts.ready.then(cekRuang);
        cekRuang();

        let animasi = [];

        // Hanya di katalog dan sekali setiap halaman dibuka; di halaman detail hadiahnya sudah mendarat.
        const jatuhkan = async () => {
            const pertama = daftar.find(({ elemen }) => !elemen.hidden);

            if (!pertama || !pembawa || hadiah.length === 0 || !document.body.classList.contains("halaman-katalog")) {
                return;
            }

            const { elemen } = pertama;
            const alat = gambar(pembawa, "hiasan-hadiah__pembawa");
            elemen.append(alat);

            const atas = document.querySelector(".feed")?.getBoundingClientRect().top ?? 0;
            const jarak = elemen.getBoundingClientRect().bottom - atas + 20;
            const waktu = { duration: Math.min(5200, 1800 + jarak * 4.5), delay: 500, fill: "backwards" };
            const turun = elemen.animate(
                [{ transform: `translateY(${-jarak}px)` }, { transform: "none" }],
                { ...waktu, easing: "cubic-bezier(0.3, 0.3, 0.5, 1)" },
            );
            const ayun = elemen.animate(
                [0, 8, -7, 6, -4, 2, 0].map((sudut) => ({ rotate: `${sudut}deg`, transformOrigin: "50% -3rem", easing: "ease-in-out" })),
                waktu,
            );
            animasi = [turun, ayun];
            await turun.finished;

            const mendarat = { duration: 320, easing: "ease-out" };
            elemen.firstElementChild.animate(
                [{ transform: "scale(1.1, 0.82)" }, { transform: "scale(0.97, 1.05)", offset: 0.55 }, { transform: "none" }],
                mendarat,
            );
            elemen.parentElement.animate(
                [{ transform: "none" }, { transform: "translateY(3px)", offset: 0.35 }, { transform: "none" }],
                mendarat,
            );
            const lipat = alat.animate(
                [{ transform: "none", opacity: 1 }, { transform: "translate(1.5rem, 2.25rem) rotate(38deg) scale(0.75, 0.25)", opacity: 0 }],
                { duration: 650, easing: "cubic-bezier(0.4, 0, 0.7, 0.4)", fill: "forwards" },
            );
            animasi = [lipat];
            await lipat.finished;
            alat.remove();
        };

        return { jatuhkan, selesaikan: () => animasi.forEach((a) => a.finish()) };
    };

    const tandaiAtas = () => akar.toggleAttribute("data-hiasan-di-atas", scrollY < 8);
    addEventListener("scroll", tandaiAtas, { passive: true });
    tandaiAtas();

    if (pemandangan) {
        pasangPemandangan(pemandangan);
    }

    const aturPartikel = partikel ? pasangPartikel(partikel) : () => {};
    const hadiah = kado ? pasangKado(kado) : null;

    // Gerakan yang terus berjalan harus bisa dihentikan pengunjung; pilihannya diingat.
    let diam = localStorage.getItem("hiasan") === "diam";
    const penghenti = [...document.querySelectorAll(".kredit")].map((kredit) => {
        const tombol = document.createElement("button");
        tombol.type = "button";
        tombol.className = "hiasan-penghenti";
        tombol.addEventListener("click", () => {
            diam = !diam;
            localStorage.setItem("hiasan", diam ? "diam" : "gerak");
            segarkan();
        });
        kredit.append(tombol);
        return tombol;
    });

    const bolehBergerak = () => !diam && !kurangiGerak.matches;
    const segarkan = () => {
        penghenti.forEach((tombol) => {
            tombol.hidden = kurangiGerak.matches;
            tombol.textContent = diam ? "Jalankan animasi" : "Hentikan animasi";
        });
        aturPartikel(bolehBergerak());

        if (!bolehBergerak()) {
            hadiah?.selesaikan();
        }
    };

    kurangiGerak.addEventListener("change", segarkan);
    segarkan();

    if (bolehBergerak()) {
        hadiah?.jatuhkan();
    }
}
