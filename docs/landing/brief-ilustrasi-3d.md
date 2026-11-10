# Brief Ilustrasi 3D: SES Short Film Festival

Untuk: Codex (image generation). Tujuan: mengganti crop poster di landing page dengan aset ilustrasi 3D baru yang seragam gayanya.

## Konteks

SES Short Film Festival, tema "A New Lens", tagline "New Voices. Different Perspectives." Festival film pendek karya siswa sekolah, 8 Desember 2026, tayang di bioskop. Audiens: siswa dan orang tua. Nuansa: ceria, playful, hangat, tapi tetap rapi.

## Gaya visual (berlaku untuk SEMUA aset)

- Render 3D bergaya "soft toy / clay": permukaan lembut, bulu atau kain berbahan felt untuk karakter, plastik matte-glossy untuk properti, sudut membulat, proporsi chunky dan lucu.
- Pencahayaan studio lembut dari kiri atas, bayangan halus, sedikit rim light ungu dari belakang. Tanpa kontras keras.
- Palet (pakai hex ini sebagai acuan):
  - Ungu malam #241453, ungu #6f31ac, ungu terang #9e46e8, lavender #a786dd
  - Kuning #ecca44 (aksen utama)
  - Pink #eb59a4, biru #3c70dd, biru tua #142d87
  - Putih #f5f5f5
- Boleh ada elemen dekor di belakang karakter: pita film (film strip) melengkung transparan ungu, awan lembut pink-lavender di bagian bawah. Opsional, lihat per aset.
- Satu kesatuan: semua aset harus terasa dari "dunia" yang sama (sudut kamera, lighting, tingkat detail, ketebalan bentuk sama).

## Karakter maskot

Harimau berdiri (bukan binatang realistis), bulu pink #eb59a4 dengan loreng biru #3c70dd, perut dan dada putih krem, mata ekspresif ramah, senyum percaya diri. Pakaian: topi bisbol kuning, kaos putih, rompi biru tua dengan banyak kantong dan aksen kuning, celana pink berloreng, sepatu kets putih-kuning. Karakter HARUS konsisten di semua pose (bentuk wajah, warna, kostum sama). Boleh diberi nama kerja "Tiger Director".

## Daftar aset

Semua file PNG dengan latar transparan kecuali disebut lain. Ukuran sisi terpanjang 2048 px.

### Wajib

| # | Nama file | Isi | Rasio | Dipakai di |
|---|-----------|-----|-------|------------|
| 1 | `maskot-hero.png` | Harimau berdiri 3/4 badan penuh, tangan kanan memegang megafon (kuning-putih-biru), tangan kiri memeluk clapperboard. Tanpa latar. | 4:5 | Hero |
| 2 | `kursi-sutradara.png` | Kursi sutradara 3D: kanvas kuning, rangka kayu hangat, sedikit miring 3/4. Tanpa latar. | 1:1 | Section Tentang |
| 3 | `maskot-tiket.png` | Harimau yang sama, memegang tiket besar bergaya bioskop (tiket kosong, tanpa teks), ekspresi senang. | 1:1 | Section Tiket |
| 4 | `maskot-kamera.png` | Harimau yang sama memanggul kamera film klasik atau memegang kamera, pose setengah badan. | 1:1 | Section Filmmaker |

### Properti lepas (untuk dekorasi, masing-masing file sendiri)

Megafon, clapperboard, gulungan film (reel), popcorn dalam ember bergaris, tiket bioskop kosong, kacamata 3D, kamera film, bintang berkilau 4 sudut kuning, bintang kecil pink. Gaya sama persis, sudut tampak 3/4, tanpa bayangan jatuh ke lantai.

Nama file: `prop-megafon.png`, `prop-clapperboard.png`, `prop-reel.png`, `prop-popcorn.png`, `prop-tiket.png`, `prop-kacamata3d.png`, `prop-kamera.png`, `prop-bintang.png`.

### Opsional

| # | Nama file | Isi | Rasio |
|---|-----------|-----|-------|
| 5 | `maskot-faq.png` | Harimau menyilangkan tangan sambil memiringkan kepala (pose bertanya) atau memegang tanda tanya 3D kuning | 1:1 |
| 6 | `maskot-footer.png` | Harimau melambai ramah, setengah badan | 1:1 |
| 7 | `latar-filmstrip.png` | Pita film melengkung ungu semi transparan + awan pink-lavender bawah, tanpa karakter, latar ungu gradasi (#241453 ke #9e46e8), lebar | 16:9 |

## Aturan wajib

- TANPA teks, huruf, logo, watermark, atau angka di dalam gambar (teks dipasang oleh web). Tiket dan clapperboard dibiarkan kosong.
- Latar transparan sungguhan (alpha), tepi bersih tanpa halo putih. Kecuali aset 7.
- Jangan meniru karakter atau IP berhak cipta milik pihak lain.
- Anatomi benar: jumlah jari tepat, tidak ada anggota tubuh ganda atau bentuk aneh.
- Beri ruang kosong (margin) sekitar 5 persen di tepi agar tidak terpotong.
- Hasilkan 2 sampai 3 variasi untuk aset 1 dan 2 supaya bisa dipilih.

## Contoh prompt dasar (aset 1)

"Soft 3D clay-toy render of a friendly anthropomorphic tiger mascot standing in a 3/4 pose, pink fur with blue stripes, cream belly, yellow baseball cap, white t-shirt, navy blue utility vest with yellow accents, pink striped trousers, white-and-yellow sneakers. Right hand holds a yellow-white-blue megaphone, left arm hugs a black-and-white clapperboard. Soft studio lighting from top-left, subtle purple rim light, rounded chunky proportions, felt-like fur texture, matte-glossy plastic props. Transparent background, no text, no logo, no watermark, full body, 4:5, high detail."

Aset lain: pakai deskripsi karakter yang sama, ganti pose dan properti sesuai tabel.

## Serah terima

Simpan semua hasil ke `docs/landing/assets/3d/` dengan nama file di atas. Aset ini sudah dipasang di mockup landing menggantikan crop poster lama (sudah dihapus).
