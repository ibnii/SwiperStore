const input = document.querySelector("#gambar");
const kosong = document.querySelector(".gambar-pratinjau-kosong");
const bingkai = document.querySelector(".gambar-pratinjau-bingkai");

if (input && bingkai) {
    let url = null;
    let pratinjau = bingkai.querySelector(".gambar-pratinjau");

    input.addEventListener("change", () => {
        const berkas = input.files?.[0];

        if (!berkas) {
            return;
        }

        if (url) {
            URL.revokeObjectURL(url);
        }

        url = URL.createObjectURL(berkas);

        if (!pratinjau) {
            pratinjau = document.createElement("img");
            pratinjau.className = "gambar-pratinjau";
            pratinjau.alt = "Pratinjau thumbnail akun";
            bingkai.prepend(pratinjau);
        }

        pratinjau.src = url;
        pratinjau.hidden = false;

        if (kosong) {
            kosong.hidden = true;
        }

        if (bingkai) {
            bingkai.classList.add("gambar-pratinjau-bingkai--terisi");
        }
    });

    window.addEventListener("pagehide", () => {
        if (url) {
            URL.revokeObjectURL(url);
        }
    });
}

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

/* Posisi gulir daftar dipertahankan saat berpindah akun. */
const daftar = document.querySelector("[data-daftar]");

if (daftar) {
    const kunci = `daftar:${location.search}`;

    daftar.scrollTop = Number(sessionStorage.getItem(kunci) ?? 0);
    window.addEventListener("pagehide", () => sessionStorage.setItem(kunci, String(daftar.scrollTop)));
}

/* Peringatan sebelum isian yang belum disimpan hilang. */
const formulir = document.querySelector("[data-jaga]");

if (formulir) {
    let berubah = document.querySelector("#ringkasan-error") !== null;

    formulir.addEventListener("input", () => {
        berubah = true;
    });
    formulir.addEventListener("submit", () => {
        berubah = false;
    });
    window.addEventListener("beforeunload", (event) => {
        if (berubah) {
            event.preventDefault();
        }
    });
}

document.querySelector("#ringkasan-error")?.focus();

const harga = document.querySelector("#harga");
const petunjukHarga = document.querySelector("[data-harga]");

if (harga && petunjukHarga) {
    const bawaan = petunjukHarga.textContent;
    const tulis = () => {
        petunjukHarga.textContent = harga.value
            ? `Tampil sebagai Rp${Number(harga.value).toLocaleString("id-ID")}`
            : bawaan;
    };

    harga.addEventListener("input", tulis);
    tulis();
}
