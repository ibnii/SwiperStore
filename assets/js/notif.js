/* Pop-up notifikasi: tertutup sendiri, kecuali pesan gagal yang menunggu ditutup. */
const LAMA_TAMPIL = 5000;

document.querySelectorAll(".notif").forEach((notif) => {
    const tombol = notif.querySelector(".notif__tutup");
    let tunda;

    const tutup = () => {
        clearTimeout(tunda);
        notif.classList.add("notif--keluar");

        // Tanpa animasi (gerak dikurangi), janjinya langsung selesai.
        Promise.allSettled(notif.getAnimations().map((animasi) => animasi.finished)).then(() => notif.remove());
    };
    const mulai = () => {
        clearTimeout(tunda);

        if (!notif.classList.contains("notif--gagal")) {
            tunda = setTimeout(tutup, LAMA_TAMPIL);
        }
    };
    const tahan = () => clearTimeout(tunda);

    tombol.hidden = false;
    tombol.addEventListener("click", tutup);
    notif.addEventListener("pointerenter", tahan);
    notif.addEventListener("pointerleave", mulai);
    notif.addEventListener("focusin", tahan);
    notif.addEventListener("focusout", mulai);
    mulai();
});
