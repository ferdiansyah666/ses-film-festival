-- Schema referensi SES Short Film Festival (MySQL 8, utf8mb4).
-- Dokumen desain, BUKAN migrasi Laravel. Migrasi dibuat saat implementasi mengikuti struktur ini.

SET NAMES utf8mb4;

-- ---------------------------------------------------------------- akses & konfigurasi
CREATE TABLE users (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name           VARCHAR(100) NOT NULL,
  email          VARCHAR(120) NOT NULL UNIQUE,
  password       VARCHAR(255) NOT NULL,
  remember_token VARCHAR(100) NULL,
  created_at     TIMESTAMP NULL,
  updated_at     TIMESTAMP NULL
) ENGINE=InnoDB;

-- key-value: price_student, price_parents, hold_hours (default 6), bank_info, event_date, venue,
-- passkey_hash, passkey_version, scanner_pin_hash, scanner_pin_version
CREATE TABLE settings (
  `key`      VARCHAR(64) PRIMARY KEY,
  `value`    TEXT NOT NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE access_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind         ENUM('PASSKEY','SCANNER') NOT NULL,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_attempts (kind, ip, attempted_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- studio & kursi
CREATE TABLE studios (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(50) NOT NULL UNIQUE,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE seats (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  studio_id   BIGINT UNSIGNED NOT NULL,
  row_label   VARCHAR(3) NOT NULL,
  seat_number TINYINT UNSIGNED NOT NULL,
  col_pos     SMALLINT UNSIGNED NOT NULL,          -- posisi kolom di denah (celah = lorong)
  is_active   BOOLEAN NOT NULL DEFAULT TRUE,
  UNIQUE KEY uq_seat (studio_id, row_label, seat_number),
  CONSTRAINT fk_seats_studio FOREIGN KEY (studio_id) REFERENCES studios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- data siswa (opsional)
CREATE TABLE students (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nisn       CHAR(10) NOT NULL UNIQUE,
  name       VARCHAR(100) NOT NULL,
  class_name VARCHAR(20) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- order & tiket
CREATE TABLE orders (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_code      VARCHAR(12) NOT NULL UNIQUE,
  ticket_type       ENUM('STUDENT','PARENTS') NOT NULL,
  buyer_name        VARCHAR(100) NOT NULL,
  buyer_phone       VARCHAR(20) NOT NULL,
  buyer_email       VARCHAR(120) NOT NULL,
  nisn              CHAR(10) NULL,                 -- STUDENT: NISN sendiri, PARENTS: NULL (tanpa NISN)
  student_name      VARCHAR(100) NOT NULL,         -- STUDENT: nama sendiri, PARENTS: nama anak
  class_name        VARCHAR(20) NULL,              -- kelas siswa / kelas anak (opsional)
  qty               TINYINT UNSIGNED NOT NULL,
  unit_price        INT UNSIGNED NOT NULL,
  unique_code       SMALLINT UNSIGNED NOT NULL,    -- kode unik 3 digit di nominal bayar
  total_amount      INT UNSIGNED NOT NULL,
  status            ENUM('PENDING','WAITING_VERIFY','PAID','REJECTED','EXPIRED') NOT NULL DEFAULT 'PENDING',
  source            ENUM('ONLINE','OFFLINE') NOT NULL DEFAULT 'ONLINE',
  expires_at        DATETIME NOT NULL,
  proof_path        VARCHAR(255) NULL,
  proof_uploaded_at DATETIME NULL,
  verified_by       BIGINT UNSIGNED NULL,
  verified_at       DATETIME NULL,
  reject_reason     VARCHAR(255) NULL,
  -- kunci: = nisn untuk order STUDENT berstatus PENDING/WAITING_VERIFY/PAID, selain itu NULL.
  -- UNIQUE membuat satu NISN hanya bisa punya satu tiket Student aktif.
  nisn_lock         CHAR(10) NULL UNIQUE,
  created_at        TIMESTAMP NULL,
  updated_at        TIMESTAMP NULL,
  INDEX idx_orders_status (status, expires_at),
  INDEX idx_orders_nisn (nisn),
  CONSTRAINT fk_orders_user FOREIGN KEY (verified_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE tickets (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      BIGINT UNSIGNED NOT NULL,
  seat_id       BIGINT UNSIGNED NOT NULL,
  qr_token      CHAR(32) NOT NULL UNIQUE,
  holder_name   VARCHAR(100) NOT NULL,
  status        ENUM('HELD','VALID','USED','RELEASED') NOT NULL DEFAULT 'HELD',
  -- kunci: = seat_id selama HELD/VALID/USED, NULL saat RELEASED.
  -- UNIQUE mencegah satu kursi dipegang dua tiket aktif (anti oversold).
  seat_lock     BIGINT UNSIGNED NULL UNIQUE,
  checked_in_at DATETIME NULL,                     -- scan pertama
  created_at    TIMESTAMP NULL,
  updated_at    TIMESTAMP NULL,
  INDEX idx_tickets_order (order_id),
  CONSTRAINT fk_tickets_order FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_tickets_seat  FOREIGN KEY (seat_id)  REFERENCES seats(id)
) ENGINE=InnoDB;

CREATE TABLE scan_logs (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id  BIGINT UNSIGNED NULL,                 -- NULL jika token tidak dikenal
  result     ENUM('OK','DUPLICATE','NOT_FOUND','NOT_PAID') NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  scanned_at DATETIME NOT NULL,
  INDEX idx_scan_ticket (ticket_id),
  CONSTRAINT fk_scan_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- konten landing page
CREATE TABLE films (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(150) NOT NULL,
  synopsis     TEXT NOT NULL,
  duration_min SMALLINT UNSIGNED NOT NULL,
  poster_path  VARCHAR(255) NULL,
  block        VARCHAR(60) NULL,
  created_at   TIMESTAMP NULL,
  updated_at   TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE filmmakers (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  role       VARCHAR(60) NOT NULL,
  photo_path VARCHAR(255) NULL,
  story      VARCHAR(255) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE film_filmmaker (
  film_id      BIGINT UNSIGNED NOT NULL,
  filmmaker_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (film_id, filmmaker_id),
  CONSTRAINT fk_ff_film  FOREIGN KEY (film_id)      REFERENCES films(id) ON DELETE CASCADE,
  CONSTRAINT fk_ff_maker FOREIGN KEY (filmmaker_id) REFERENCES filmmakers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE jurors (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  title      VARCHAR(120) NOT NULL,
  photo_path VARCHAR(255) NULL,
  bio        TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

-- jadwal tayang: hanya informasi untuk landing page, bukan dasar penjualan tiket
CREATE TABLE screenings (
  id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  film_id    BIGINT UNSIGNED NOT NULL,
  studio_id  BIGINT UNSIGNED NOT NULL,
  starts_at  DATETIME NOT NULL,
  ends_at    DATETIME NOT NULL,
  note       VARCHAR(120) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_scr_film   FOREIGN KEY (film_id)   REFERENCES films(id),
  CONSTRAINT fk_scr_studio FOREIGN KEY (studio_id) REFERENCES studios(id)
) ENGINE=InnoDB;
