/* Dijalankan ulang setiap isi halaman diganti tanpa muat ulang. */
let berubah = false;
let pembersih = [];

const bersihkan = () => {
    pembersih.forEach((jalankan) => jalankan());
    pembersih = [];
};

function pasang() {
    const input = document.querySelector("#gambar");
    const kosong = document.querySelector(".gambar-pratinjau-kosong");
    const bingkai = document.querySelector(".gambar-pratinjau-bingkai");

    if (input && bingkai) {
        const galat = document.querySelector("[data-galat-gambar]");
        const maks = Number(input.dataset.maks);
        let url = null;
        let pratinjau = bingkai.querySelector(".gambar-pratinjau");
        const asal = pratinjau?.src ?? null;

        const lepas = () => {
            if (url) {
                URL.revokeObjectURL(url);
                url = null;
            }
        };
        const tampilkan = (sumber) => {
            if (sumber && !pratinjau) {
                pratinjau = document.createElement("img");
                pratinjau.className = "gambar-pratinjau";
                pratinjau.alt = "Pratinjau thumbnail akun";
                bingkai.prepend(pratinjau);
            }

            if (pratinjau) {
                pratinjau.hidden = !sumber;

                if (sumber) {
                    pratinjau.src = sumber;
                }
            }

            kosong.hidden = Boolean(sumber);
            bingkai.classList.toggle("gambar-pratinjau-bingkai--terisi", Boolean(sumber));
        };

        input.addEventListener("change", () => {
            const berkas = input.files?.[0];
            const terlaluBesar = Boolean(berkas) && berkas.size > maks;

            lepas();
            galat.hidden = !terlaluBesar;

            // Ditolak di sini supaya isian lain tidak hilang karena kiriman terlalu besar.
            if (terlaluBesar) {
                galat.textContent = `Ukuran foto ${(berkas.size / 1048576).toLocaleString("id-ID", { maximumFractionDigits: 1 })} MB, melebihi batas 8 MB. Pilih foto lain.`;
                input.value = "";
            }

            if (berkas && !terlaluBesar) {
                url = URL.createObjectURL(berkas);
            }

            // Pilihan yang dibatalkan mengosongkan isian, jadi pratinjau kembali ke foto semula.
            tampilkan(url ?? asal);
        });

        pembersih.push(lepas);
    }

    document.querySelector("[data-urutan]")?.addEventListener("change", (event) => {
        event.target.form.requestSubmit();
    });

    /* Pratinjau video: memastikan URL yang ditempel memang video yang benar sebelum disimpan. */
    const tombolVideo = document.querySelector("[data-lihat-video]");

    if (tombolVideo) {
        const tautan = document.querySelector("#tautan_video");
        const wadah = document.querySelector("#pratinjau-video");
        const galat = document.querySelector("[data-galat-video]");

        const tutup = () => {
            wadah.replaceChildren();
            wadah.hidden = true;
            galat.hidden = true;
            tombolVideo.textContent = "Lihat video";
            tombolVideo.setAttribute("aria-expanded", "false");
        };
        const gagal = (pesan) => {
            galat.textContent = pesan;
            galat.hidden = false;
        };

        tombolVideo.hidden = false;
        tautan.addEventListener("input", tutup);
        tombolVideo.addEventListener("click", async () => {
            const terbuka = !wadah.hidden;

            tutup();

            if (terbuka) {
                return;
            }

            const nilai = tautan.value.trim();

            if (nilai === "") {
                gagal("Tempel URL video dulu.");
                tautan.focus();
                return;
            }

            tombolVideo.disabled = true;

            try {
                const jawaban = await fetch(`/admin/pratinjau_video.php?${new URLSearchParams({ tautan: nilai })}`);
                const data = await jawaban.json();

                // URL diganti selagi menunggu jawaban.
                if (tautan.value.trim() !== nilai) {
                    return;
                }

                if (!jawaban.ok) {
                    gagal(data.galat);
                    return;
                }

                const pemutar = document.createElement("iframe");

                pemutar.title = `Pratinjau video ${data.label}`;
                pemutar.allow = "encrypted-media; picture-in-picture; fullscreen";
                pemutar.referrerPolicy = "strict-origin-when-cross-origin";
                pemutar.src = data.sematan;
                wadah.classList.toggle("pratinjau-video--tegak", data.penyedia === "tiktok");
                wadah.replaceChildren(pemutar);
                wadah.hidden = false;
                tombolVideo.textContent = "Tutup video";
                tombolVideo.setAttribute("aria-expanded", "true");
            } catch {
                gagal("Video gagal dimuat. Periksa koneksi lalu coba lagi.");
            } finally {
                tombolVideo.disabled = false;
            }
        });
    }

    /* Posisi gulir daftar dipertahankan saat berpindah akun. */
    const daftar = document.querySelector("[data-daftar]");

    if (daftar) {
        const kunci = `daftar:${location.search}`;

        daftar.scrollTop = Number(sessionStorage.getItem(kunci) ?? 0);
        pembersih.push(() => sessionStorage.setItem(kunci, String(daftar.scrollTop)));
    }

    /* Peringatan sebelum isian yang belum disimpan hilang. */
    const formulir = document.querySelector("[data-jaga]");

    berubah = false;

    if (formulir) {
        berubah = document.querySelector("#ringkasan-error") !== null;

        formulir.addEventListener("input", () => {
            berubah = true;
        });
        formulir.addEventListener("submit", () => {
            berubah = false;

            // Unggahan foto bisa lama; tombol dikunci supaya akun tidak tersimpan dua kali.
            const simpan = formulir.querySelector("[type=submit]");

            simpan.dataset.teks = simpan.textContent;
            simpan.textContent = "Menyimpan…";
            simpan.disabled = true;
        });
    }

    document.querySelector("#ringkasan-error")?.focus();

    /* Titik ribuan ditulis otomatis, dan kursor tetap di angka yang sedang diubah. */
    const harga = document.querySelector("#harga");

    harga?.addEventListener("input", (event) => {
        const tempel = ["insertFromPaste", "insertFromDrop"].includes(event.inputType);
        const kanan = harga.value.slice(harga.selectionStart).replace(/\D/g, "").length;
        // Harga tempelan seperti 1.500.000,00: sennya dibuang, bukan ikut jadi angka.
        const mentah = tempel ? harga.value.trim().replace(/[.,]\d{1,2}$/, "") : harga.value;
        const angka = mentah.replace(/\D/g, "").replace(/^0+/, "").slice(0, 10);

        harga.value = angka.replace(/\B(?=(\d{3})+$)/g, ".");

        let posisi = harga.value.length;

        if (!tempel) {
            for (let sisa = kanan; sisa > 0 && posisi > 0; posisi--) {
                if (harga.value[posisi - 1] !== ".") {
                    sisa--;
                }
            }

            // Backspace berikutnya harus mengenai angka, bukan titik yang langsung ditulis lagi.
            if (event.inputType !== "deleteContentForward" && harga.value[posisi - 1] === ".") {
                posisi--;
            }
        }

        harga.setSelectionRange(posisi, posisi);
    });
}

// Disalin sebelum JavaScript mengubah isinya, supaya bisa dibandingkan dengan versi server.
const isiAwal = document.querySelector("#konten")?.outerHTML;

pasang();
window.addEventListener("pagehide", () => pembersih.forEach((jalankan) => jalankan()));
window.addEventListener("pageshow", (event) => {
    const simpan = event.persisted && document.querySelector("[data-jaga] [type=submit][data-teks]");

    if (simpan) {
        simpan.textContent = simpan.dataset.teks;
        simpan.disabled = false;
    }
});
window.addEventListener("beforeunload", (event) => {
    if (berubah) {
        event.preventDefault();
    }
});

/* Tema: cookie dibaca PHP, jadi halaman berikutnya langsung tampil dengan tema yang benar. */
const tombolTema = document.querySelector("[data-tombol-tema]");
const gelapPerangkat = window.matchMedia("(prefers-color-scheme: dark)");
const sedangGelap = () => {
    const tema = document.documentElement.dataset.tema;

    return tema ? tema === "gelap" : gelapPerangkat.matches;
};

if (tombolTema) {
    const segarkan = () => tombolTema.setAttribute("aria-pressed", String(sedangGelap()));

    tombolTema.hidden = false;
    segarkan();
    gelapPerangkat.addEventListener("change", segarkan);
    tombolTema.addEventListener("click", () => {
        const tema = sedangGelap() ? "terang" : "gelap";
        const aman = location.protocol === "https:" ? "; Secure" : "";

        document.documentElement.dataset.tema = tema;
        document.cookie = `tema_admin=${tema}; Path=/admin; Max-Age=31536000; SameSite=Lax${aman}`;
        segarkan();
    });
}

/*
 * Pindah tab, urutan, dan akun tanpa memuat ulang seluruh halaman.
 * Setiap halaman admin membawa isi ketiga tab status di dalam <template>, jadi
 * tab tampil seketika. Setelah tampil, versi terbaru diambil di latar belakang.
 * Kalau ada yang tidak beres, browser membuka tautannya seperti biasa.
 */
const JUDUL_DAFTAR = "Katalog Akun — Swiper Store";
const simpanan = new Map();
const sedangDiambil = new Map();
let giliran = 0;
let alamat = location.pathname + location.search;

const simpanTab = (dokumen) => {
    dokumen.querySelectorAll("template[data-halaman]").forEach((templat) => {
        simpanan.set(templat.dataset.halaman, { isi: templat.innerHTML.trim(), judul: JUDUL_DAFTAR });
    });
};

/* Alamat CSS dan JS memuat versi berkasnya (?v=...). */
const versiAset = (dokumen) => [...dokumen.querySelectorAll('link[rel="stylesheet"][href^="/assets/"], script[src^="/assets/"]')]
    .map((aset) => aset.getAttribute("href") ?? aset.getAttribute("src"))
    .join(" ");
const versiTerpasang = versiAset(document);

/* Selalu mengambil dari server; permintaan yang sama tidak dikirim dua kali. */
const ambil = (tujuan) => {
    if (sedangDiambil.has(tujuan)) {
        return sedangDiambil.get(tujuan);
    }

    const janji = (async () => {
        try {
            const jawaban = await fetch(tujuan, { headers: { "X-Latar": "1" } });

            if (!jawaban.ok || jawaban.redirected) {
                throw new Error("Halaman tidak bisa diganti langsung.");
            }

            const dokumen = new DOMParser().parseFromString(await jawaban.text(), "text/html");
            const konten = dokumen.querySelector("#konten.dua-panel");

            if (!konten) {
                throw new Error("Isi halaman tidak dikenali.");
            }

            // Isi baru dengan CSS atau JS lama tampil berantakan, jadi halaman dimuat ulang penuh.
            if (versiAset(dokumen) !== versiTerpasang) {
                throw new Error("Versi tampilan sudah berubah.");
            }

            const halaman = { isi: konten.outerHTML, judul: dokumen.title };

            simpanTab(dokumen);
            simpanan.set(tujuan, halaman);

            return halaman;
        } finally {
            sedangDiambil.delete(tujuan);
        }
    })();

    sedangDiambil.set(tujuan, janji);

    return janji;
};

const siapkan = (tujuan) => {
    if (tujuan && !simpanan.has(tujuan)) {
        ambil(tujuan).catch(() => {});
    }
};

const tujuanLangsung = (tautan) => {
    if (!tautan || tautan.target || tautan.origin !== location.origin || tautan.hash) {
        return null;
    }

    return /^\/admin(\/|$)/.test(tautan.pathname) ? tautan.pathname + tautan.search : null;
};

/* Urutan dan nilai bawaannya sama dengan tautan_admin() di PHP. */
const alamatDaftar = (isian) => {
    const kueri = new URLSearchParams();

    [["status", "semua"], ["q", ""], ["sort", "terbaru"]].forEach(([nama, bawaan]) => {
        const nilai = String(isian.get(nama) ?? bawaan).trim();

        if (nilai !== bawaan) {
            kueri.set(nama, nilai);
        }
    });

    return `/admin${kueri.size ? `?${kueri}` : ""}`;
};

/* Tiap jawaban membawa ketiga tab, jadi satu permintaan per urutan sudah mencakup semuanya. */
const siapkanUrutan = () => {
    const formulirCari = document.querySelector("#cari-admin");

    document.querySelectorAll("[data-urutan] option").forEach((pilihan) => {
        const isian = new FormData(formulirCari);

        isian.set("sort", pilihan.value);
        siapkan(alamatDaftar(isian));
    });
};

const bolehTinggalkan = () => !berubah || window.confirm("Isian belum disimpan. Tinggalkan halaman ini?");

const ganti = (halaman) => {
    const templat = document.createElement("template");

    templat.innerHTML = halaman.isi;
    bersihkan();
    document.title = halaman.judul;
    document.querySelector("#konten").replaceWith(templat.content.firstElementChild);
    document.querySelectorAll(".admin-header nav a").forEach((tautan) => {
        const bagianIni = tautan.pathname === "/admin/kata-sandi"
            ? location.pathname === tautan.pathname
            : tautan.pathname === "/admin" && location.pathname !== "/admin/kata-sandi";

        tautan.toggleAttribute("aria-current", bagianIni);

        if (bagianIni) {
            tautan.setAttribute("aria-current", "page");
        }
    });
    pasang();
};

const fokuskan = (pemilih) => {
    const konten = document.querySelector("#konten");
    const sasaran = pemilih && konten.querySelector(pemilih);

    if (sasaran?.getClientRects().length) {
        sasaran.focus({ preventScroll: true });
    } else {
        konten.tabIndex = -1;
        konten.focus({ preventScroll: true });
    }
};

/* Isi yang sedang dipakai mengetik atau memutar video tidak diganti di tengah jalan. */
const sedangDipakai = () => berubah
    || document.activeElement?.matches("input, textarea, select")
    || document.querySelector("#pratinjau-video iframe") !== null;

async function segarkanLatar(tujuan, tampil, nomor, fokus) {
    try {
        const terbaru = await ambil(tujuan);

        if (nomor === giliran && terbaru.isi !== tampil.isi && !sedangDipakai()) {
            const gulir = window.scrollY;

            ganti(terbaru);
            window.scrollTo(0, gulir);
            fokuskan(fokus);
        }
    } catch {
        // Misalnya sesi sudah berakhir: biarkan browser membuka halaman sebenarnya.
        if (nomor === giliran && !berubah) {
            location.assign(tujuan);
        }
    }
}

async function buka(tujuan, { mundur = false, fokus = null, gulir = 0 } = {}) {
    const nomor = ++giliran;
    const tersimpan = simpanan.get(tujuan);
    let halaman = tersimpan;

    berubah = false;

    if (!halaman) {
        document.querySelector("#konten").setAttribute("aria-busy", "true");

        try {
            halaman = await ambil(tujuan);
        } catch {
            if (nomor === giliran) {
                location.assign(tujuan);
            }

            return;
        }

        // Tautan lain sudah ditekan selagi menunggu.
        if (nomor !== giliran) {
            return;
        }
    }

    if (!mundur) {
        history.replaceState({ gulir: window.scrollY }, "");
        history.pushState(null, "", tujuan);
    }

    alamat = tujuan;
    ganti(halaman);
    window.scrollTo(0, gulir);
    fokuskan(fokus);
    siapkanUrutan();

    if (tersimpan) {
        segarkanLatar(tujuan, tersimpan, nomor, fokus);
    }
}

if (document.querySelector("#konten.dua-panel")) {
    simpanTab(document);
    simpanan.set(alamat, { isi: isiAwal, judul: document.title });
    history.scrollRestoration = "manual";
    window.scrollTo(0, history.state?.gulir ?? 0);
    window.addEventListener("pagehide", () => history.replaceState({ gulir: window.scrollY }, ""));

    document.addEventListener("click", (event) => {
        const tautan = event.target.closest("a[href]");
        const tujuan = tujuanLangsung(tautan);

        if (!tujuan || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (!bolehTinggalkan()) {
            return;
        }

        // Pilihan langsung ditandai, tanpa menunggu server.
        const kelompok = tautan.closest(".filter, .daftar");

        if (kelompok) {
            kelompok.querySelector("[aria-current]")?.removeAttribute("aria-current");
            tautan.setAttribute("aria-current", "true");
        }

        buka(tujuan, { fokus: `a[href="${CSS.escape(tautan.getAttribute("href"))}"]` });
    });

    document.addEventListener("submit", (event) => {
        if (event.target.id !== "cari-admin") {
            return;
        }

        event.preventDefault();

        if (!bolehTinggalkan()) {
            event.target.reset();
            return;
        }

        const fokus = document.activeElement?.id;

        buka(alamatDaftar(new FormData(event.target)), { fokus: fokus ? `#${fokus}` : null });
    });

    window.addEventListener("popstate", (event) => {
        const tujuan = location.pathname + location.search;

        if (tujuan === alamat) {
            return;
        }

        if (!bolehTinggalkan()) {
            history.pushState(null, "", alamat);
            return;
        }

        buka(tujuan, { mundur: true, gulir: event.state?.gulir ?? 0 });
    });

    // Halaman mulai diambil sebelum tautannya benar-benar ditekan.
    let tunda;

    document.addEventListener("pointerover", (event) => {
        const tujuan = tujuanLangsung(event.target.closest("a[href]"));

        clearTimeout(tunda);

        if (tujuan && event.pointerType === "mouse") {
            tunda = setTimeout(() => siapkan(tujuan), 80);
        }
    });
    document.addEventListener("pointerdown", (event) => {
        siapkan(tujuanLangsung(event.target.closest("a[href]")));
    });

    siapkanUrutan();
}
