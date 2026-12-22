'use strict';

// Pengalih varian: panah kiri/kanan, kecuali sedang mengisi kontrol.
document.addEventListener('keydown', (ev) => {
    if (ev.altKey || ev.metaKey || ev.ctrlKey || ev.target.closest('input, select, textarea, video')) return;
    document.querySelector(`.pengalih [data-arah="${ev.key}"]`)?.click();
});

document.querySelectorAll('[data-otomatis]').forEach((form) => {
    form.addEventListener('change', () => form.requestSubmit());
});

// Thumbnail berganti menjadi pemutar saat tombolnya ditekan.
const hentikan = (media) => {
    media.querySelector('video, iframe')?.remove();
    const tombol = media.querySelector('.putar');
    if (tombol) tombol.hidden = false;
};
document.querySelectorAll('.putar').forEach((tombol) => {
    if (!tombol.dataset.src) { tombol.remove(); return; }
    tombol.addEventListener('click', () => {
        document.querySelectorAll('.media').forEach(hentikan);
        const berkas = tombol.dataset.jenis === 'berkas';
        const pemutar = document.createElement(berkas ? 'video' : 'iframe');
        if (berkas) Object.assign(pemutar, { controls: true, autoplay: true, playsInline: true });
        else {
            pemutar.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            pemutar.referrerPolicy = 'strict-origin-when-cross-origin';
        }
        pemutar.src = tombol.dataset.src;
        pemutar.title = tombol.dataset.judul;
        pemutar.tabIndex = 0;
        tombol.hidden = true;
        tombol.before(pemutar);
        pemutar.focus();
    });
});
document.querySelectorAll('.b-daftar details').forEach((d) => {
    d.addEventListener('toggle', () => { if (!d.open) hentikan(d.querySelector('.media')); });
});

// A: rel samping mengikuti slide yang sedang terlihat.
const feed = document.querySelector('.a-feed');
if (feed) {
    const amati = new IntersectionObserver((entri) => {
        entri.filter((x) => !x.isIntersecting).forEach((x) => hentikan(x.target.querySelector('.media')));
        entri.filter((x) => x.isIntersecting).forEach((x) => {
            document.querySelector('.a-rel [aria-current]')?.removeAttribute('aria-current');
            const tautan = document.querySelector(`.a-rel a[href="#${x.target.id}"]`);
            tautan.setAttribute('aria-current', 'true');
            const rel = tautan.closest('ul');
            const li = tautan.parentElement;
            if (li.offsetTop < rel.scrollTop || li.offsetTop + li.offsetHeight > rel.scrollTop + rel.clientHeight) {
                rel.scrollTo({ top: li.offsetTop - rel.clientHeight / 2 });
            }
        });
    }, { root: feed, threshold: 0.6 });
    feed.querySelectorAll('.a-slide').forEach((s) => amati.observe(s));
}

// C: budget menyaring dan mengurutkan; akun terdekat dengan budget jadi yang utama.
const ruang = document.querySelector('[data-budget]');
if (ruang) {
    const geser = ruang.querySelector('#budget');
    const bawah = Number(ruang.dataset.bawah);
    const atas = Number(ruang.dataset.atas);
    const kartu = [...ruang.querySelectorAll('.c-kartu > li')];
    const titik = [...ruang.querySelectorAll('.c-titik img')];
    const rp = (n) => 'Rp' + n.toLocaleString('id-ID');
    const perbarui = (simpan) => {
        const mentah = bawah * (atas / bawah) ** (geser.value / 100);
        const langkah = mentah < 1e6 ? 25000 : 50000;
        const budget = Math.round(mentah / langkah) * langkah;
        const muat = (x) => Number(x.dataset.harga) <= budget;
        kartu.forEach((x) => { x.hidden = !muat(x); });
        titik.forEach((x) => x.classList.toggle('masuk', muat(x)));
        const jumlah = kartu.filter(muat).length;
        ruang.querySelector('.c-angka').textContent = rp(budget);
        geser.setAttribute('aria-valuetext', rp(budget));
        geser.style.setProperty('--isi', geser.value + '%');
        ruang.querySelector('.c-hitung').textContent = jumlah ? `${jumlah} akun masuk budget, paling mendekati di depan` : '';
        ruang.querySelector('.c-nihil').hidden = jumlah > 0;
        kartu.forEach((x) => {
            const a = x.querySelector('a');
            const u = new URL(a.href);
            u.searchParams.set('budget', budget);
            a.href = u;
        });
        if (simpan) history.replaceState(null, '', `/?variant=C&budget=${budget}`);
    };
    geser.addEventListener('input', () => perbarui(false));
    geser.addEventListener('change', () => perbarui(true));
    perbarui(false);
}
