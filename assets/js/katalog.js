const saring = document.querySelector(".saring");

if (saring) {
    const filter = saring.querySelector(".filter");
    const { harga_min: hargaMin, harga_maks: hargaMaks } = saring.elements;

    // Titik ribuan ditulis otomatis tanpa memindahkan posisi kursor.
    [hargaMin, hargaMaks].forEach((kolom) => {
        kolom.addEventListener("input", () => {
            const digitDiKanan = kolom.value.slice(kolom.selectionStart).replace(/\D/g, "").length;
            kolom.value = kolom.value.replace(/\D/g, "").replace(/^0+/, "").replace(/\B(?=(\d{3})+$)/g, ".");

            let posisi = kolom.value.length;

            for (let sisa = digitDiKanan; sisa > 0 && posisi > 0; posisi -= 1) {
                sisa -= kolom.value[posisi - 1] === "." ? 0 : 1;
            }

            kolom.setSelectionRange(posisi, posisi);
        });
    });

    const bagianUrutan = filter.querySelector(".filter__bagian-urutan");
    const bagianHarga = filter.querySelector(".filter__bagian-harga");
    const rentang = [...filter.querySelectorAll(".filter__rentang a")];

    const kunci = (bagian, terkunci) => {
        bagian.disabled = terkunci;
        bagian.querySelector(".filter__catatan").hidden = !terkunci;
    };

    // Urutan dan harga dipakai bergantian: yang satu terkunci selama yang lain dipakai.
    const aturPanel = () => {
        const pakaiHarga = hargaMin.value !== "" || hargaMaks.value !== "";
        const pakaiUrutan = !pakaiHarga && saring.elements.sort.value !== "terbaru";

        kunci(bagianUrutan, pakaiHarga);
        kunci(bagianHarga, pakaiUrutan);
        bagianHarga.querySelector(".filter__rentang").inert = pakaiUrutan;

        rentang.forEach((tautan) => {
            const cocok = pakaiHarga
                && tautan.dataset.min === hargaMin.value
                && tautan.dataset.maks === hargaMaks.value;

            tautan.toggleAttribute("aria-current", cocok);

            if (cocok) {
                tautan.setAttribute("aria-current", "true");
            }
        });
    };

    filter.addEventListener("input", aturPanel);
    window.addEventListener("pageshow", aturPanel);
    aturPanel();

    // Rentang siap pakai mengisi kolom harga; diklik sekali lagi untuk membatalkan.
    rentang.forEach((tautan) => {
        tautan.addEventListener("click", (event) => {
            if (event.metaKey || event.ctrlKey || event.shiftKey) {
                return;
            }

            event.preventDefault();

            const batal = tautan.hasAttribute("aria-current");
            hargaMin.value = batal ? "" : tautan.dataset.min;
            hargaMaks.value = batal ? "" : tautan.dataset.maks;
            aturPanel();
        });
    });

    document.addEventListener("click", (event) => {
        if (!filter.contains(event.target)) {
            filter.open = false;
        }
    });

    document.addEventListener("keydown", (event) => {
        if (event.key === "Escape" && filter.open) {
            filter.open = false;
            filter.querySelector("summary").focus();
        }
    });
}

const hentikan = (media) => {
    media.querySelector("iframe")?.remove();
    media.classList.remove("media--rasio");
    media.querySelector(".media__putar")?.removeAttribute("hidden");
};

// Thumbnail berganti menjadi pemutar saat tombolnya ditekan.
document.querySelectorAll(".media__putar").forEach((tombol) => {
    tombol.addEventListener("click", (event) => {
        if (event.metaKey || event.ctrlKey || event.shiftKey) {
            return;
        }

        event.preventDefault();
        document.querySelectorAll(".media").forEach(hentikan);

        const pemutar = document.createElement("iframe");
        pemutar.title = tombol.dataset.judul;
        pemutar.allow = "autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen";
        pemutar.referrerPolicy = "strict-origin-when-cross-origin";

        // Video langsung main tanpa perlu menekan tombol putar milik penyedianya.
        const sematan = new URL(tombol.dataset.sematan);
        sematan.searchParams.set("autoplay", "1");
        pemutar.src = sematan;

        // Pemutar dibentuk seperti videonya; tanpa rasio, pemutar mengisi seluruh kotak foto.
        if (tombol.dataset.rasio) {
            const media = tombol.closest(".media");
            media.style.setProperty("--rasio", tombol.dataset.rasio);
            media.classList.add("media--rasio");
        }

        tombol.before(pemutar);
        tombol.hidden = true;
        pemutar.focus();
    });
});

// Rel samping mengikuti akun yang sedang terlihat, dan video yang lewat dihentikan.
const feed = document.querySelector(".feed");

if (feed) {
    const rel = document.querySelector(".rel ul");

    const pengamat = new IntersectionObserver((daftar) => {
        daftar.forEach(({ isIntersecting, target }) => {
            if (!isIntersecting) {
                hentikan(target.querySelector(".media"));
                return;
            }

            const tautan = rel.querySelector(`a[href="#${target.id}"]`);
            rel.querySelector("[aria-current]")?.removeAttribute("aria-current");
            tautan.setAttribute("aria-current", "true");

            const { offsetTop, offsetHeight } = tautan.parentElement;

            if (offsetTop < rel.scrollTop || offsetTop + offsetHeight > rel.scrollTop + rel.clientHeight) {
                rel.scrollTop = offsetTop - rel.clientHeight / 2;
            }
        });
    }, { threshold: 0.6 });

    feed.querySelectorAll(".slide").forEach((slide) => pengamat.observe(slide));
}
