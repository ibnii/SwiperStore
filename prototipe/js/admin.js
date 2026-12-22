'use strict';

// Pratinjau file video sebelum disimpan. Pratinjau thumbnail memakai admin.js asli.
const pilih = document.querySelector('#video');
const layar = document.querySelector('.video-pratinjau');
let alamat = null;
pilih?.addEventListener('change', () => {
    const berkas = pilih.files[0];
    if (alamat) URL.revokeObjectURL(alamat);
    alamat = berkas ? URL.createObjectURL(berkas) : null;
    if (alamat) layar.src = alamat;
    else layar.removeAttribute('src');
    layar.hidden = !alamat;
});
document.querySelector('.form-akun')?.addEventListener('submit', (ev) => {
    const tombol = ev.target.querySelector('[type=submit]');
    tombol.disabled = true;
    tombol.textContent = 'Menyimpan…';
});
// Kembali lewat tombol Back: aktifkan lagi tombol simpan yang tadi dikunci.
window.addEventListener('pageshow', (ev) => { if (ev.persisted) location.reload(); });
