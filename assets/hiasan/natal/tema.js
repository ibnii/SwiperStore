pasangHiasan({
    partikel: {
        luasPerButir: 7200,
        maks: 190,
        jenis: [
            { gambar: "butir.svg", porsi: 0.84, ukuran: [5.2, 13], laju: [16, 50], terang: [0.36, 0.7] },
            { gambar: "kristal.svg", porsi: 0.16, ukuran: [10, 17], laju: [16, 50], terang: [0.55, 0.55], putar: 0.4 },
        ],
    },
    pemandangan: { jauh: "bukit.svg", dekat: "desa.svg" },
    // Airdrop: peti, helm level 3 bertopi Santa, dan wajan berpita, dibawa turun parasut.
    kado: { simpul: "pita.svg", hadiah: ["peti.svg", "helm.svg", "wajan.svg"], pembawa: "parasut.svg" },
});
