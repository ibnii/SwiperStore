<?php
declare(strict_types=1);

/*
 * Jadwal hiasan hari besar di katalog publik, menurut tanggal WIB. Hari pertama dan terakhir ikut dihitung.
 *
 * - 'tema' adalah nama folder di assets/hiasan/. Cara membuat tema baru ada di docs/hiasan.md.
 * - Tanggal 'BB-HH' berulang tiap tahun. Untuk hari yang bergeser, seperti Imlek dan Idul Fitri, pakai 'TTTT-BB-HH'.
 * - Kalau dua rentang bertumpuk, yang ditulis lebih dulu yang tampil.
 * - Mencopot hiasan: hapus barisnya. Tanpa baris yang cocok, katalog tampil polos.
 */
const JADWAL_HIASAN = [
    ['tema' => 'natal', 'dari' => '12-18', 'sampai' => '12-26'],
];
