# Aset ilustrasi 3D SES Short Film Festival

18 PNG dibuat memakai **built-in imagegen**, berdasarkan `../../brief-ilustrasi-3d.md` dan referensi poster harimau. Karakter acuan: Tiger Director, harimau felt pink berloreng biru, topi kuning, kaos putih, rompi biru berkantong dengan aksen kuning, sepatu putih-kuning.

## Pilihan hero dan kursi

| Aset | Kandidat A | Kandidat B |
|---|---|---|
| Hero | [Pose berdiri, senyum tenang](maskot-hero.png) | [Melangkah, senyum terbuka](maskot-hero-v2.png) |
| Kursi | [Sudut depan pertama](kursi-sutradara.png) | [Sudut depan berlawanan](kursi-sutradara-v2.png) |

Nama tanpa suffix adalah kandidat A, bukan keputusan pilihan akhir. Kandidat A hero cocok untuk komposisi yang tenang; kandidat B memberi gerak lebih kuat.

## Aset section

- [Maskot tiket](maskot-tiket.png)
- [Maskot kamera](maskot-kamera.png)
- [Maskot FAQ, tangan bersilang](maskot-faq.png)
- [Maskot footer, melambai](maskot-footer.png)
- [Latar pita film dan awan](latar-filmstrip.png)

## Properti terpisah

- [Megafon](prop-megafon.png)
- [Clapperboard kosong](prop-clapperboard.png)
- [Gulungan film](prop-reel.png)
- [Popcorn](prop-popcorn.png)
- [Tiket kosong](prop-tiket.png)
- [Kacamata 3D](prop-kacamata3d.png)
- [Kamera film](prop-kamera.png)
- [Bintang kuning empat sudut](prop-bintang.png)
- [Bintang pink](prop-bintang-pink.png)

## Ekspor dan sumber

- Hero: 1638 x 2048 px, mendekati rasio 4:5 pada sisi panjang 2048 px.
- Aset persegi: 2048 x 2048 px.
- Latar pita film: 2048 x 1152 px, rasio 16:9, latar ungu opaque.
- Seluruh karakter dan properti memakai alpha transparan. Ekspor mempertahankan kanal alpha dan menambahkan sedikitnya 5% margin pada kanvas.
- **2048 px adalah ukuran ekspor hasil resampling bicubic, bukan resolusi asli generasi.** Sumber asli tanpa perubahan disimpan di [_sources/](_sources/). Dimensi sumber dan skala ekspor dicatat per file dalam [validation.json](validation.json).
- [prompts.json](prompts.json) menyimpan prompt final tiap aset, referensi, alat, dan path sumber. Perbaikan objek terpisah dan pembersihan glow dilakukan dengan imagegen.
- Tidak ada teks, angka, logo, atau watermark yang sengaja ditambahkan pada gambar. Tiket serta bidang bawah clapperboard kosong.

Mockup landing masih memakai aset sebelumnya. Brief menempatkan penggantian gambar sesudah hero dan kursi dipilih.
