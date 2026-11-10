# PRD: Website & Sistem Tiket SES Short Film Festival

| Item | Keterangan |
|---|---|
| Versi | 0.3 (draft) |
| Tanggal | 10 November 2026 |
| Sumber brief | SES_Short_Film_Festival_Full_Concept.pdf |
| Stack | Laravel, Blade, Tailwind CSS, MySQL |
| Status | Perancangan. Fokus awal: landing page |

## 1. Ringkasan

Website resmi SES Short Film Festival (tema *A New Lens*, tagline *New Voices. Different Perspectives.*). Terdiri dari landing page informasi festival dan sistem tiket berbayar. Festival memutar film karya siswa di 2 studio bioskop (XXI) dalam **satu hari**.

Acara ini **khusus komunitas SES** (siswa dan orang tua). Pembelian tiket dikunci dengan **passkey** yang sama dengan portal SES. Pembayaran memakai transfer manual dan diverifikasi admin, tanpa payment gateway atau layanan pihak ketiga.

Tiket berlaku **satu festival penuh** (tidak ada pilihan film atau jam). Pembeli memilih **studio dan kursi** pada denah seperti di bioskop XXI.

| Jenis | Harga | Pembeli | Syarat |
|---|---|---|---|
| Student | Rp100.000 per kursi | Siswa SES untuk dirinya sendiri | NISN sendiri. Maksimal 1 tiket per NISN untuk seluruh festival |
| Parents | Rp200.000 per kursi | Orang tua siswa SES | Nama anak dan kelas anak (tanpa NISN). Jumlah kursi per order tidak dibatasi |

Harga di atas adalah asumsi (angka "100" dan "200" dibaca ribu rupiah) dan bisa diubah admin di menu Pengaturan.

## 2. Tujuan

1. Memberi informasi festival (film, filmmaker, jadwal, juri, akses) dalam satu tempat.
2. Menjual tiket secara online hanya untuk komunitas SES, tanpa payment gateway, dengan verifikasi manual oleh admin.
3. Memberi pembeli pilihan studio dan kursi, tanpa kursi ganda.
4. Menerbitkan tiket digital ber-QR, mengirimnya lewat email, dan memvalidasinya saat check-in.
5. Memastikan tiket Student benar-benar dipakai oleh siswa yang bersangkutan.

Di luar scope: payment gateway, materi cetak (lanyard, signage, poster), materi layar bioskop, desain brand identity (dikerjakan terpisah).

## 3. Pengguna (aktor)

| Aktor | Kebutuhan |
|---|---|
| Pembeli (Student / Parents) | Lihat info, masuk dengan passkey, pilih kursi, bayar, terima tiket |
| Admin (satu akun/role untuk semua menu) | Kelola film, filmmaker, juri, jadwal tayang, studio dan denah kursi, pengaturan, impor NISN, verifikasi pembayaran, input order offline, rekap pemasukan |
| Petugas Check-in (tanpa akun, akses lewat PIN scanner) | Masukkan PIN, scan QR di pintu studio, lihat counter kehadiran |

## 4. Fase pengerjaan

| Fase | Cakupan |
|---|---|
| **Fase 1: Landing page** | Section informasi festival (5.1). Tombol tiket sementara mengarah ke section tiket atau WhatsApp panitia |
| **Fase 2: Sistem tiket** | Passkey, pilih kursi, pembelian, upload bukti, verifikasi admin, tiket digital, email, check-in (5.2 sampai 5.6) |
| **Fase 3: Opsional** | Voting, pemenang, sertifikat, arsip, WA otomatis (5.7) |

## 5. Fitur

### 5.1 Landing page (publik)

Landing page terbuka untuk umum karena fungsinya promosi. Yang dikunci hanya halaman beli tiket (5.2).

| # | Section | Isi |
|---|---|---|
| 1 | Navbar | Logo, menu anchor, tombol Beli Tiket (sticky) |
| 2 | Hero | Nama festival, tema, tagline, tanggal, venue, countdown, CTA |
| 3 | Tentang | Storytelling singkat dan pesan utama festival |
| 4 | Lineup film | Poster, judul, durasi, blok screening, sinopsis (modal) |
| 5 | Filmmaker | Kartu: foto, nama, peran, judul film, satu kalimat cerita |
| 6 | Jadwal | Perbandingan Studio 1 dan Studio 2: film, waktu, durasi, Q&A (informasi saja) |
| 7 | Tiket | Dua kartu: Student dan Parents, harga, CTA menuju gerbang passkey |
| 8 | Juri | Foto, nama, jabatan |
| 9 | Info akses | Venue, peta, jam, cara menuju lokasi |
| 10 | FAQ | Cara beli, cara bayar, tiket Student, passkey, dan lainnya |
| 11 | Footer | Logo SES (endorsement), partner, kontak, sosial media |

Blok screening (usulan brief): Growing Up, Another Reality, The World Around Us. Mobile-first, bahasa Indonesia.

### 5.2 Gerbang passkey

- Halaman beli tiket hanya terbuka setelah pembeli memasukkan **passkey komunitas SES**.
- Passkey satu kode bersama, nilainya sama dengan passkey portal SES. Admin mengisinya manual di Pengaturan (tidak ada sambungan otomatis ke sistem SES; jika SES mengganti kode, admin ikut menggantinya).
- Passkey disimpan ter-hash. Salah 5 kali mengunci percobaan dari IP tersebut selama 5 menit.
- Setelah benar, akses tersimpan di sesi browser. Jika admin mengganti passkey, semua sesi lama keluar dan diminta memasukkan passkey baru.
- Passkey hanya lapis pertama. Karena kodenya bersama dan bisa diteruskan, validasi NISN dan verifikasi admin tetap berjalan (bagian 7).

### 5.3 Pembelian tiket

Alur (mengikuti pola XXI: jumlah dulu, baru pilih kursi): passkey, pilih jenis tiket dan jumlah, pilih studio dan kursi, isi data, bayar.

- Jenis tiket: **Student** (1 kursi, NISN sendiri) atau **Parents** (satu atau lebih kursi, nama anak dan kelas anak, tanpa NISN).
- **Jumlah tiket**: Student otomatis 1 (tidak bisa diubah). Parents mengisi jumlah (minimal 1).
- Pilih studio (Studio 1 atau Studio 2), lalu klik kursi di denah **sebanyak jumlah tiket**. Tombol lanjut aktif hanya jika jumlah kursi terpilih sama dengan jumlah tiket. Kursi yang sudah ditahan atau terjual ditandai dan tidak bisa dipilih. Ketersediaan diperbarui berkala.
- Satu order satu jenis tiket dan satu studio. Satu order Parents mewakili satu anak (keluarga dengan lebih dari satu anak membuat order terpisah).
- Data pembeli: nama, WA, email. Student ditambah NISN (dan kelas, opsional). Parents ditambah nama anak dan kelas anak (kelas opsional), tanpa NISN.
- Validasi NISN dan batas 1 tiket Student per NISN saat submit, hanya untuk Student (bagian 7). Order Parents langsung lanjut dan diperiksa admin saat verifikasi.
- Order dibuat berstatus `PENDING`, kursi **ditahan**, kode booking dibuat, tiket berstatus `HELD`.
- Nominal bayar memuat kode unik 3 digit untuk memudahkan pencocokan mutasi.
- Halaman instruksi bayar: rekening / QRIS statis sekolah, nominal, batas waktu (default 6 jam, dapat diatur).
- Email instruksi bayar dikirim otomatis.
- Upload bukti transfer (batas ukuran dan tipe file).
- Halaman cek status order (kode booking + nomor WA).

### 5.4 Tiket digital

- Terbit saat order `PAID` (status tiket `HELD` menjadi `VALID`).
- Satu tiket per kursi. Isi: nama penonton, jenis tiket, NISN (Student), studio, kursi, kode booking, QR.
- Diakses lewat halaman cek order dan dikirim ke email pembeli (SMTP biasa, bukan layanan pihak ketiga berbayar).
- Satu QR unik per tiket (token acak).
- Email terkirim pada empat kejadian: order dibuat (instruksi bayar), `PAID` (tiket + QR), `REJECTED` (alasan), `EXPIRED`. Pengiriman lewat antrean agar halaman tidak melambat. Halaman status order tetap menjadi sumber utama jika email tidak sampai.

### 5.5 Panel admin

- Antrean verifikasi: preview bukti, data order (NISN untuk Student; nama dan kelas anak untuk Parents; kursi), Approve atau Reject dengan alasan.
- Auto-expire order lewat batas waktu, kursi dilepas.
- CRUD film, filmmaker, juri, jadwal tayang (informasi).
- Kelola studio dan denah kursi: jumlah baris dan kolom, lorong, kursi nonaktif.
- Pengaturan: harga Student dan Parents, rekening/QRIS, batas waktu bayar, passkey, PIN scanner. Mengganti passkey atau PIN otomatis mengeluarkan sesi lama.
- Daftar order dan peserta, filter status dan jenis tiket, export CSV.
- Rekap pemasukan.
- Input order manual (penjualan offline), langsung `PAID`.
- Impor daftar NISN siswa (opsional, menunggu data dari SES).
- Satu role Admin untuk semua menu.

### 5.6 Check-in hari-H

- Petugas tidak punya akun. Halaman scanner (alamat khusus, misalnya `/scan`) dibuka dengan **PIN scanner** yang dibagikan admin ke koordinator pintu.
- PIN hanya membuka halaman scan dan counter kehadiran, tidak bisa mengakses menu admin, data order, atau data pembeli.
- PIN disimpan ter-hash; salah PIN 5 kali mengunci percobaan selama 5 menit.
- Scanner QR di kamera HP petugas, tanpa install aplikasi.
- Validasi: tiket ada, status `VALID`, belum dipakai.
- Layar hasil menampilkan nama, jenis tiket, studio, kursi, dan NISN (Student). Petugas mencocokkan dengan kartu pelajar dan mengarahkan ke studio dan kursi.
- **Boleh keluar-masuk** di hari yang sama. Scan pertama menandai tiket `USED` dan mencatat waktu. Scan berikutnya tidak ditolak: layar menampilkan peringatan "sudah masuk pukul HH:MM" dan petugas yang memutuskan. Scan ulang tidak dihitung lagi di counter.
- Setiap scan dicatat di log (hasil: OK, DUPLICATE, NOT_FOUND, NOT_PAID).
- Counter kehadiran per studio dan gabungan.

### 5.7 Fase 3 (opsional)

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

20 diagram, satu per use case, ada di folder `activity-diagram-detail/` (file 01 sampai 20).

| UC | Use case | Aktor |
|---|---|---|
| 01 | Masukkan passkey | Pembeli |
| 02 | Lihat info festival | Pembeli |
| 03 | Pilih jenis dan jumlah tiket | Pembeli |
| 04 | Pilih studio dan kursi | Pembeli |
| 05 | Isi data pembeli (+ validasi NISN Student) | Pembeli |
| 06 | Upload bukti transfer | Pembeli |
| 07 | Cek status order | Pembeli |
| 08 | Lihat dan unduh tiket digital | Pembeli |
| 09 | Kelola film dan filmmaker | Admin |
| 10 | Kelola juri | Admin |
| 11 | Kelola jadwal tayang | Admin |
| 12 | Kelola studio dan denah kursi | Admin |
| 13 | Kelola pengaturan (harga, rekening, passkey, PIN) | Admin |
| 14 | Impor daftar NISN (opsional) | Admin |
| 15 | Verifikasi pembayaran (+ terbitkan tiket) | Admin |
| 16 | Input order offline | Admin |
| 17 | Rekap order dan pemasukan | Admin |
| 18 | Masukkan PIN scanner | Petugas |
| 19 | Scan QR tiket (+ validasi tiket) | Petugas |
| 20 | Lihat counter kehadiran | Petugas |

## 7. Validasi pembeli (empat lapis)

| Lapis | Kapan | Cara | Status |
|---|---|---|---|
| 1 | Sebelum beli | Passkey komunitas SES (kode bersama, sama dengan portal SES) | Wajib |
| 2 | Saat beli | **Khusus Student**: NISN dicocokkan dengan daftar siswa dari sekolah, maksimal 1 tiket aktif per NISN. Parents dilewati (tanpa NISN) | Cek format wajib; cek daftar menunggu data SES |
| 3 | Saat verifikasi bayar | Admin melihat NISN dan nama (Student), atau nama dan kelas anak (Parents), lalu mencocokkan dengan daftar siswa dari SES | Wajib |
| 4 | Saat check-in | Layar petugas menampilkan nama dan NISN (Student) atau nama anak (Parents). Student menunjukkan kartu pelajar | Wajib |

Jika daftar NISN belum ada, lapis 2 hanya memeriksa format (10 digit angka) dan batas 1 tiket per NISN. Lapis 1, 3, dan 4 tetap berjalan. Begitu data diimpor, pencocokan nama dan NISN menyala otomatis.

**Catatan risiko Parents:** tanpa NISN, tiket Parents tidak bisa divalidasi otomatis. Penjagaannya ada di passkey (lapis 1) dan pemeriksaan admin atas nama dan kelas anak (lapis 3). Karena passkey adalah kode bersama, ketelitian admin saat verifikasi menjadi kunci.

## 8. Alur utama dan status

Status order: `PENDING` -> `WAITING_VERIFY` -> `PAID` | `REJECTED`. Order `PENDING` yang melewati batas waktu menjadi `EXPIRED`.
Status tiket (per kursi): `HELD` -> `VALID` -> `USED`. Tiket `HELD` menjadi `RELEASED` saat order `REJECTED` atau `EXPIRED`.

1. Pembeli memasukkan passkey, memilih jenis tiket dan jumlah, lalu studio dan kursi sebanyak jumlah itu, kemudian mengisi data. Sistem memvalidasi NISN (Student).
2. Sistem membuat order `PENDING`, menahan kursi, memberi kode booking dan kode unik, mengirim email instruksi bayar.
3. Pembeli transfer dan upload bukti, status `WAITING_VERIFY`.
4. Admin mencocokkan dengan mutasi. Approve: `PAID`, tiket `VALID` dan dikirim ke email. Reject: `REJECTED`, kursi dilepas.
5. Hari-H petugas scan QR. Scan pertama menandai tiket `USED`.

## 9. Aturan bisnis

- Satu tiket berlaku untuk seluruh festival (1 hari). Tidak ada pemilihan film atau jam.
- Kursi unik per studio. Penahanan dan pelepasan kursi atomik (transaksi DB) dan dijaga unique index di database.
- Satu NISN hanya boleh punya satu tiket Student aktif (`PENDING`, `WAITING_VERIFY`, atau `PAID`). Jika order `REJECTED` atau `EXPIRED`, NISN bebas lagi.
- Tiket Parents tidak memakai NISN; nama dan kelas anak diperiksa admin saat verifikasi.
- Tiket Student selalu 1 kursi per order. Tiket Parents tanpa batas jumlah (batas maksimum per order opsional di Pengaturan, default kosong).
- Jumlah kursi yang dipilih harus sama dengan jumlah tiket pada order (`qty`).
- Order `PENDING` kedaluwarsa otomatis setelah batas waktu (default **6 jam**, dapat diatur lewat `hold_hours`). Penahanan kursi memakai batas yang sama.
- Bukti bayar hanya bisa diunggah saat `PENDING`; boleh unggah ulang sebelum diverifikasi.
- Approve hanya sekali; tiket tidak boleh terbit ganda.
- Token QR acak, tidak berurutan.
- Scan pertama menandai tiket `USED`. Scan ulang memunculkan peringatan, tidak ditolak otomatis, dan tidak menambah counter.
- Satu order satu jenis tiket dan satu studio.
- Tanpa refund, kecuali acara dibatalkan. Penukaran kursi ditangani admin manual.
- Harga ditentukan per jenis tiket (sama untuk semua kursi dan studio).
- Data pribadi pembeli hanya terlihat oleh admin.

## 10. Model data

Lengkapnya ada di `schema.sql` (MySQL 8, sudah diuji dimuat dan diuji kunci uniknya). File itu dokumen desain, bukan migrasi Laravel; migrasi dibuat saat implementasi mengikuti struktur yang sama.

### 10.1 ERD: tiket, kursi, dan akses

![ERD tiket](diagrams/erd-tiket.png)

### 10.2 ERD: konten landing page

![ERD konten](diagrams/erd-konten.png)

### 10.3 Daftar tabel

| Tabel | Fungsi |
|---|---|
| `users` | Akun admin (satu role, tanpa tabel role/permission) |
| `settings` | Key-value: harga, batas bayar, rekening, tanggal, venue, hash passkey, hash PIN scanner, versi passkey dan PIN |
| `access_attempts` | Percobaan passkey dan PIN yang salah (pembatasan 5x, kunci 5 menit) |
| `studios` | Studio 1 dan Studio 2 |
| `seats` | Kursi per studio (baris, nomor, posisi kolom untuk lorong, aktif/nonaktif) |
| `students` | Daftar NISN dari SES (opsional, hasil impor) |
| `orders` | Order pembelian dan status pembayaran |
| `tickets` | Satu baris per kursi, dengan QR dan status tiket |
| `scan_logs` | Riwayat scan di pintu |
| `films`, `filmmakers`, `film_filmmaker`, `jurors` | Konten landing page |
| `screenings` | Jadwal tayang (informasi, tidak terkait penjualan tiket) |

### 10.4 Kolom penting

**`orders`**

| Kolom | Keterangan |
|---|---|
| `booking_code` | Kode unik untuk cek status |
| `ticket_type` | `STUDENT` atau `PARENTS` |
| `nisn` | Student: NISN sendiri. Parents: kosong (NULL) |
| `student_name`, `class_name` | Student: nama sendiri. Parents: nama anak. Kelas (opsional) untuk keduanya |
| `qty`, `unit_price`, `unique_code`, `total_amount` | Jumlah kursi, harga satuan saat order, kode unik 3 digit, total yang harus ditransfer |
| `status` | `PENDING`, `WAITING_VERIFY`, `PAID`, `REJECTED`, `EXPIRED` |
| `source` | `ONLINE` atau `OFFLINE` (order input admin) |
| `expires_at` | Batas bayar |
| `proof_path`, `proof_uploaded_at` | Bukti transfer |
| `verified_by`, `verified_at`, `reject_reason` | Hasil verifikasi admin |
| `nisn_lock` | Unique, berisi NISN untuk order Student aktif, NULL jika tidak aktif |

**`tickets`**

| Kolom | Keterangan |
|---|---|
| `order_id`, `seat_id` | Order dan kursi yang dipegang |
| `qr_token` | Token acak unik untuk QR |
| `holder_name` | Nama di tiket |
| `status` | `HELD`, `VALID`, `USED`, `RELEASED` |
| `seat_lock` | Unique, berisi `seat_id` selama `HELD`/`VALID`/`USED`, NULL saat `RELEASED` |
| `checked_in_at` | Waktu scan pertama |

**Dua kolom kunci** (`tickets.seat_lock`, `orders.nisn_lock`) menjaga aturan bisnis langsung di database: satu kursi tidak bisa dobel dan satu NISN hanya punya satu tiket Student aktif, walau dua pembeli menekan tombol bersamaan. Saat dilepas, kolom diisi NULL.

**`seats`**: unique pada (`studio_id`, `row_label`, `seat_number`). `col_pos` menyimpan posisi kolom di denah sehingga celah angka menjadi lorong. Kursi yang ditahan atau terjual tidak boleh dinonaktifkan.

## 11. Kebutuhan non-fungsional

- Mobile-first, termasuk pemilih kursi (denah bisa digeser dan di-zoom).
- Tahan lonjakan saat penjualan dibuka; cek kursi tanpa race condition (transaksi + unique index).
- Keamanan: validasi upload, rate limit pada form order, cek status, passkey, dan PIN; CSRF, hash password, HTTPS.
- Email lewat antrean (queue) dengan SMTP biasa.
- Scanner cepat dan stabil di jaringan bioskop yang mungkin lemah.
- Aksesibilitas dasar: kontras, label form, ukuran tap target, status kursi tidak hanya dibedakan warna.
- Identitas visual mengikuti brand guideline SES (palet, font, gaya: ditentukan terpisah).

## 12. Keputusan terbuka

| # | Keputusan | Status |
|---|---|---|
| 1 | Daftar NISN dari sekolah, dan apakah SES memakai **NISN** (10 digit nasional) atau NIS internal | Data menyusul; sementara diasumsikan NISN |
| 2 | Denah kursi dan kapasitas tiap studio (baris, kolom, lorong, kursi mati) dari XXI atau SES | Perlu diminta |
| 3 | Konfirmasi harga: Student Rp100.000 dan Parents Rp200.000 | Asumsi, perlu konfirmasi |
| 4 | Nilai passkey (sama dengan portal SES) dan siapa yang mengisinya di sistem | Perlu dari SES |
| 5 | Satu atau beberapa rekening/QRIS, siapa yang memegang akun admin | Terbuka |
| 6 | Venue, jumlah film, jadwal per studio (tanggal sudah pasti: 8 Desember 2026) | Terbuka |
| 7 | Showcase atau kompetisi (menentukan perlu voting/awards) | Terbuka |
| 8 | Domain (usulan: subdomain domain sekolah, atau `sesfilmfest.com`) dan penyedia SMTP email | Terbuka |
| 9 | Nama resmi dan logo sekolah, palet warna, font | Ditentukan user |
| 10 | Maksimum kursi per order Parents (saat ini tanpa batas; bisa dibatasi lewat Pengaturan) | Diputuskan nanti jika perlu |

Sudah diputuskan: stack Laravel; pembayaran manual tanpa gateway; acara khusus komunitas SES dengan gerbang passkey; dua jenis tiket (Student dan Parents, Parents tanpa NISN cukup nama dan kelas anak); satu tiket berlaku seluruh festival (1 hari) dengan pilih studio dan kursi; 1 tiket Student per NISN; Parents tanpa batas; langkah jumlah tiket sebelum denah kursi (Student otomatis 1); kedaluwarsa dan tahan kursi 6 jam (dapat diatur); tanpa refund kecuali acara batal; tiket dikirim lewat halaman status dan email; boleh keluar-masuk dengan peringatan scan ulang; fokus landing page dulu; satu akun Admin; petugas check-in memakai PIN scanner (tanpa akun).

## 13. Kriteria sukses

- Tidak ada kursi ganda di studio mana pun.
- Tidak ada NISN yang memegang lebih dari satu tiket Student aktif.
- Pembeli menyelesaikan order sampai upload bukti dalam kurang dari 3 menit.
- Admin memverifikasi order dalam beberapa klik.
- Tidak ada tiket yang terhitung hadir dua kali di counter.
- Tiket Student hanya dipakai oleh siswa yang bersangkutan (dicek saat check-in).
