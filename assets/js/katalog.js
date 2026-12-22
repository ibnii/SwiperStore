// Filter langsung diterapkan saat pilihannya diganti.
document.querySelector(".saring")?.addEventListener("change", (event) => {
    event.currentTarget.requestSubmit();
});

const hentikan = (media) => {
    media.querySelector("iframe")?.remove();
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
        pemutar.src = tombol.dataset.sematan;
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
