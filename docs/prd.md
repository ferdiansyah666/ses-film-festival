# PRD: Website & Sistem Tiket SES Short Film Festival

| Item | Keterangan |
|---|---|
| Versi | 0.2 (draft) |
| Tanggal | 9 November 2026 |
| Sumber brief | SES_Short_Film_Festival_Full_Concept.pdf |
| Stack | Laravel, Blade, Tailwind CSS, MySQL |
| Status | Perancangan. Fokus awal: landing page |

## 1. Ringkasan

Website resmi SES Short Film Festival (tema *A New Lens*, tagline *New Voices. Different Perspectives.*). Terdiri dari landing page informasi festival dan sistem tiket berbayar. Pembayaran memakai transfer manual dan diverifikasi admin, tanpa payment gateway atau layanan pihak ketiga. Festival memutar film karya siswa di 2 studio bioskop.

Ada 2 jenis tiket:

| Jenis | Pembeli | Syarat |
|---|---|---|
| Siswa SES | Siswa SES untuk dirinya sendiri | Wajib isi NIS (dan kelas). Dicocokkan saat check-in dengan kartu pelajar |
| Umum | Orang tua, tamu, masyarakat umum | Tanpa NIS |

## 2. Tujuan

1. Memberi informasi festival (film, filmmaker, jadwal, juri, akses) dalam satu tempat.
2. Menjual tiket secara online tanpa payment gateway, dengan verifikasi manual oleh admin.
3. Menerbitkan tiket digital ber-QR dan memvalidasinya saat check-in hari-H.
4. Menjaga kuota sesi tidak oversold.
5. Memastikan tiket Siswa SES benar-benar dipakai oleh siswa yang bersangkutan.

Di luar scope: payment gateway, materi cetak (lanyard, signage, poster), materi layar bioskop, desain brand identity (dikerjakan terpisah).

## 3. Pengguna (aktor)

| Aktor | Kebutuhan |
|---|---|
| Pembeli (Siswa SES / Umum) | Lihat info, beli tiket, bayar, terima tiket |
| Admin (satu akun/role untuk semua menu) | Kelola film, filmmaker, juri, sesi, kuota, pengaturan, impor NIS, verifikasi pembayaran, input order offline, rekap pemasukan |
| Petugas Check-in (tanpa akun, akses lewat PIN scanner) | Masukkan PIN, scan QR di pintu studio, lihat counter kehadiran |

## 4. Fase pengerjaan

| Fase | Cakupan |
|---|---|
| **Fase 1: Landing page** | Section informasi festival (5.1). Tombol tiket sementara mengarah ke section tiket atau WhatsApp panitia |
| **Fase 2: Sistem tiket** | Pembelian, upload bukti, verifikasi admin, tiket digital, check-in (5.2 sampai 5.5) |
| **Fase 3: Opsional** | Voting, pemenang, sertifikat, arsip, WA otomatis (5.6) |

## 5. Fitur

### 5.1 Landing page (publik)

| # | Section | Isi |
|---|---|---|
| 1 | Navbar | Logo, menu anchor, tombol Beli Tiket (sticky) |
| 2 | Hero | Nama festival, tema, tagline, tanggal, venue, countdown, CTA |
| 3 | Tentang | Storytelling singkat dan pesan utama festival |
| 4 | Lineup film | Poster, judul, durasi, blok screening, sinopsis (modal) |
| 5 | Filmmaker | Kartu: foto, nama, peran, judul film, satu kalimat cerita |
| 6 | Jadwal | Perbandingan Studio 1 dan Studio 2: film, waktu, durasi, Q&A |
| 7 | Tiket | Dua kartu: Siswa SES dan Umum, harga, CTA |
| 8 | Juri | Foto, nama, jabatan |
| 9 | Info akses | Venue, peta, jam, cara menuju lokasi |
| 10 | FAQ | Cara beli, cara bayar, tiket siswa, dan lainnya |
| 11 | Footer | Logo SES (endorsement), partner, kontak, sosial media |

Blok screening (usulan brief): Growing Up, Another Reality, The World Around Us. Mobile-first, bahasa Indonesia.

### 5.2 Pembelian tiket

- Pilih sesi/studio dan jenis tiket (Siswa SES atau Umum), lalu jumlah.
- Satu order hanya satu jenis tiket (tidak dicampur), supaya harga dan NIS tidak ambigu.
- Data pembeli: nama, WA, email. Untuk Siswa SES ditambah NIS dan kelas.
- Validasi NIS saat submit (lihat bagian 7).
- Order dibuat berstatus `PENDING`, kuota ditahan, kode booking dibuat.
- Nominal bayar memuat kode unik 3 digit untuk memudahkan pencocokan mutasi.
- Halaman instruksi bayar: rekening / QRIS statis sekolah, nominal, batas waktu.
- Upload bukti transfer (batas ukuran dan tipe file).
- Halaman cek status order (kode booking + nomor WA).

### 5.3 Tiket digital

- Terbit otomatis saat order `PAID`.
- Isi: nama penonton, jenis tiket, NIS (untuk Siswa), tanggal, sesi, studio, kode booking, QR.
- Diakses lewat halaman cek order dan dikirim ke email.
- Satu QR unik per tiket (token acak).

### 5.4 Panel admin

- Antrean verifikasi: preview bukti, data order (termasuk NIS), Approve atau Reject dengan alasan.
- Auto-expire order lewat batas waktu, kuota dilepas.
- CRUD film, filmmaker, juri, sesi/jadwal, kuota, harga per jenis tiket.
- Daftar order dan peserta, filter status dan jenis tiket, export CSV.
- Rekap pemasukan.
- Input order manual (penjualan offline), langsung `PAID`.
- Impor daftar NIS siswa (opsional, menunggu keputusan).
- Satu role Admin untuk semua menu (tanpa pemisahan akun Konten / Keuangan).
- Pengaturan PIN scanner: admin mengisi dan mengganti PIN kapan saja; mengganti PIN otomatis mengeluarkan semua sesi scanner lama.

### 5.5 Check-in hari-H

- Petugas tidak punya akun. Halaman scanner (alamat khusus, misalnya `/scan`) dibuka dengan **PIN scanner** yang dibagikan admin ke koordinator pintu.
- PIN hanya membuka halaman scan dan counter kehadiran, tidak bisa mengakses menu admin, data order, atau data pembeli.
- PIN disimpan ter-hash; salah PIN 5 kali mengunci percobaan selama 5 menit.
- Halaman scanner QR di kamera HP petugas, tanpa install aplikasi.
- Validasi: tiket ada, status `PAID`, belum dipakai, sesi sesuai.
- Layar hasil menampilkan nama, jenis tiket, dan NIS (untuk Siswa). Petugas mencocokkan dengan kartu pelajar.
- Tolak tiket ganda atau salah sesi dengan pesan jelas.
- Counter kehadiran per sesi.

### 5.6 Fase 3 (opsional)

- Voting Audience Choice (QR/link).
- Pengumuman pemenang dan sertifikat digital.
- Arsip pasca-acara (karya, sinopsis, dokumentasi).
- Pengiriman tiket otomatis via WhatsApp.
- Tiket gratis kategori undangan (Guest, Jury, Media, Filmmaker).

## 6. Diagram

### 6.1 Use case diagram

![Use case diagram](diagrams/usecase.png)

### 6.2 Activity diagram: pembelian tiket

![Activity diagram pembelian tiket](diagrams/activity-pembelian.png)

### 6.3 Activity diagram: verifikasi pembayaran

![Activity diagram verifikasi pembayaran](diagrams/activity-verifikasi.png)

### 6.4 Activity diagram: check-in

![Activity diagram check-in](diagrams/activity-checkin.png)

### 6.5 Status order dan tiket

![Diagram status order dan tiket](diagrams/status.png)

### 6.6 Flowchart end-to-end

![Flowchart alur tiket](diagrams/flowchart.png)

### 6.7 Activity diagram detail per use case

17 diagram, satu per use case, ada di folder `activity-diagram-detail/` (file 01 sampai 17).

## 7. Validasi tiket Siswa SES

Tiket Siswa untuk siswa itu sendiri. Validasi berlapis:

| Lapis | Kapan | Cara | Status |
|---|---|---|---|
| 1 | Saat beli | NIS dan nama dicocokkan dengan daftar siswa dari sekolah (opsional tanggal lahir agar tidak bisa memakai NIS teman) | Menunggu daftar dari sekolah |
| 2 | Saat verifikasi bayar | Admin melihat NIS dan nama di antrean | Wajib |
| 3 | Saat check-in | Layar petugas menampilkan nama dan NIS, siswa menunjukkan kartu pelajar | Wajib |

Jika daftar siswa belum ada, lapis 1 hanya memeriksa format NIS. Lapis 2 dan 3 tetap berjalan.

## 8. Alur utama dan status

Status order: `PENDING` -> `WAITING_VERIFY` -> `PAID` | `REJECTED`. Order `PENDING` yang melewati batas waktu menjadi `EXPIRED`.
Status tiket: `VALID` -> `USED`.

1. Pembeli memilih sesi dan jenis tiket, mengisi data, sistem memvalidasi (termasuk NIS).
2. Sistem membuat order `PENDING`, menahan kuota, memberi kode booking dan kode unik.
3. Pembeli transfer dan upload bukti, status `WAITING_VERIFY`.
4. Admin mencocokkan dengan mutasi. Approve: `PAID` dan tiket terbit. Reject: `REJECTED` dan kuota dilepas.
5. Hari-H petugas scan QR, tiket ditandai `USED`.

## 9. Aturan bisnis

- Kuota **gabungan** per sesi (Siswa dan Umum berbagi kuota yang sama). Penahanan dan pelepasan kuota atomik (transaksi DB).
- Order `PENDING` kedaluwarsa otomatis setelah batas waktu (usulan 24 jam).
- Bukti bayar hanya bisa diunggah saat `PENDING`; boleh unggah ulang sebelum diverifikasi.
- Approve hanya sekali; tiket tidak boleh terbit ganda.
- Token QR acak, tidak berurutan.
- Tiket `USED` tidak bisa dipakai lagi.
- Satu order satu jenis tiket.
- Tiket Siswa wajib NIS; tiket Umum tidak.
- Harga ditentukan per jenis tiket (nilai belum ditetapkan).
- Data pribadi pembeli hanya terlihat oleh admin.

## 10. Model data (garis besar)

- `films`: judul, sinopsis, durasi, poster, blok.
- `filmmakers`: nama, peran, foto, kalimat cerita; many-to-many ke film.
- `jurors`: nama, jabatan, foto, bio.
- `studios`: nama/nomor, kapasitas.
- `sessions`: studio, waktu mulai/selesai, kuota gabungan, harga siswa, harga umum; relasi ke film.
- `students` (opsional): NIS, nama, kelas, tanggal lahir; hasil impor dari sekolah.
- `orders`: kode booking, jenis tiket, nama, NIS, kelas, WA, email, jumlah, total, kode unik, status, batas bayar, bukti, verifikator, alasan reject.
- `tickets`: order, sesi, token QR, status (`VALID`/`USED`), waktu check-in, petugas.
- `users`: akun admin (satu role, tanpa tabel role/permission).
- `settings`: rekening/QRIS, tanggal event, batas waktu bayar, harga tiket, hash PIN scanner.
- `scanner_attempts`: percobaan PIN salah (untuk pembatasan 5x / kunci 5 menit).

## 11. Kebutuhan non-fungsional

- Mobile-first.
- Tahan lonjakan saat penjualan dibuka; cek kuota tanpa race condition.
- Keamanan: validasi upload, rate limit pada form order dan cek status, CSRF, hash password, HTTPS.
- Scanner cepat dan stabil di jaringan bioskop yang mungkin lemah.
- Aksesibilitas dasar: kontras, label form, ukuran tap target.
- Identitas visual mengikuti brand guideline SES (palet, font, gaya: ditentukan terpisah).

## 12. Keputusan terbuka

| # | Keputusan | Status |
|---|---|---|
| 1 | Daftar NIS dari sekolah dan apakah memakai tanggal lahir | Diajukan ke sekolah |
| 2 | Batas tiket Siswa per NIS per sesi (usulan: 1, karena untuk diri sendiri) | Diputuskan nanti |
| 3 | Harga tiket Siswa dan Umum | Belum ditentukan |
| 4 | Satu atau beberapa rekening/QRIS, siapa yang memegang akun admin | Terbuka |
| 5 | Tanggal, venue, jumlah film, estimasi penonton, layout 2 studio | Terbuka |
| 6 | Showcase atau kompetisi (menentukan perlu voting/awards) | Terbuka |
| 7 | Domain (usulan: subdomain domain sekolah, atau `sesfilmfest.com`) | Terbuka |
| 8 | Nama resmi dan logo sekolah, palet warna, font | Ditentukan user |
| 9 | Pengiriman tiket (asumsi: web + email) | Asumsi |

Sudah diputuskan: stack Laravel, pembayaran manual tanpa gateway, dua jenis tiket, kuota gabungan, fokus landing page dulu, satu akun Admin untuk semua menu, dan petugas check-in memakai PIN scanner (tanpa akun).

## 13. Kriteria sukses

- Tidak ada oversold pada kuota sesi mana pun.
- Pembeli menyelesaikan order sampai upload bukti dalam kurang dari 3 menit.
- Admin memverifikasi order dalam beberapa klik.
- Tidak ada tiket yang lolos dua kali di pintu.
- Tiket Siswa hanya dipakai oleh siswa yang bersangkutan (dicek saat check-in).
