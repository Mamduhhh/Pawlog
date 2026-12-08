-- ============================================================================
-- PawLog — Rancang Bangun Sistem Pemantauan Perawatan Hewan Peliharaan
-- Berbasis Web Menggunakan Log Aktivitas Terstruktur
-- Skrip Database MySQL (Engine InnoDB, Normalisasi 3NF)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS db_petsitting
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_petsitting;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS daily_care_logs;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS care_instructions;
DROP TABLE IF EXISTS pets;
DROP TABLE IF EXISTS packages;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. Tabel users (Admin, Caretaker, Owner)
-- ============================================================================
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(25) DEFAULT NULL,
  role ENUM('admin', 'caretaker', 'owner') NOT NULL DEFAULT 'owner',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. Tabel pets (Profil Hewan Peliharaan milik Owner)
-- ============================================================================
CREATE TABLE pets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(60) NOT NULL,
  breed VARCHAR(80) DEFAULT NULL,
  age_months INT NOT NULL DEFAULT 0,
  weight_kg DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  allergy_notes TEXT DEFAULT NULL,
  medical_notes TEXT DEFAULT NULL,
  photo_url VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pets_owner
    FOREIGN KEY (owner_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. Tabel care_instructions (Instruksi Perawatan Khusus per Hewan)
-- ============================================================================
CREATE TABLE care_instructions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pet_id INT NOT NULL,
  feeding_schedule VARCHAR(150) NOT NULL,
  food_portion VARCHAR(150) NOT NULL,
  medication_notes TEXT DEFAULT NULL,
  special_notes TEXT DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ci_pet
    FOREIGN KEY (pet_id) REFERENCES pets(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. Tabel packages (Katalog Paket Penitipan)
-- ============================================================================
CREATE TABLE packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description TEXT NOT NULL,
  price_per_day DECIMAL(10,2) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. Tabel bookings (Transaksi Pemesanan Penitipan)
-- ============================================================================
CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  pet_id INT NOT NULL,
  package_id INT NOT NULL,
  caretaker_id INT DEFAULT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  total_price DECIMAL(10,2) NOT NULL,
  status ENUM('pending', 'confirmed', 'ongoing', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
  notes TEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_owner
    FOREIGN KEY (owner_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_pet
    FOREIGN KEY (pet_id) REFERENCES pets(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_package
    FOREIGN KEY (package_id) REFERENCES packages(id)
    ON DELETE RESTRICT
    ON UPDATE CASCADE,
  CONSTRAINT fk_bookings_caretaker
    FOREIGN KEY (caretaker_id) REFERENCES users(id)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. Tabel daily_care_logs (Log Aktivitas Perawatan Terstruktur)
-- ============================================================================
CREATE TABLE daily_care_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  caretaker_id INT NOT NULL,
  log_date DATE NOT NULL,
  log_time TIME NOT NULL,
  activity_type ENUM('feeding', 'walking', 'medication', 'grooming', 'health_check', 'other') NOT NULL,
  description TEXT NOT NULL,
  photo_url VARCHAR(255) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_logs_booking
    FOREIGN KEY (booking_id) REFERENCES bookings(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT fk_logs_caretaker
    FOREIGN KEY (caretaker_id) REFERENCES users(id)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY REALISTIS
-- Password semua akun demo: password123
-- ============================================================================

INSERT INTO users (id, name, email, password, phone, role) VALUES
(1, 'Admin PawLog', 'admin@pawlog.test', '$2y$12$lVt2osSxUgtuKzEiVMqHK.HZmgOcHdMH.T78IsVcT5HRQh6eFdH7K', '081200000001', 'admin'),
(2, 'Budi Santoso', 'budi@pawlog.test', '$2y$12$lVt2osSxUgtuKzEiVMqHK.HZmgOcHdMH.T78IsVcT5HRQh6eFdH7K', '081200000002', 'caretaker'),
(3, 'Sari Wulandari', 'sari@pawlog.test', '$2y$12$lVt2osSxUgtuKzEiVMqHK.HZmgOcHdMH.T78IsVcT5HRQh6eFdH7K', '081200000003', 'caretaker'),
(4, 'Andi Pratama', 'andi@pawlog.test', '$2y$12$lVt2osSxUgtuKzEiVMqHK.HZmgOcHdMH.T78IsVcT5HRQh6eFdH7K', '081200000004', 'owner'),
(5, 'Rina Kusuma', 'rina@pawlog.test', '$2y$12$lVt2osSxUgtuKzEiVMqHK.HZmgOcHdMH.T78IsVcT5HRQh6eFdH7K', '081200000005', 'owner');

INSERT INTO packages (id, name, description, price_per_day) VALUES
(1, 'Basic Care', 'Penitipan harian standar dengan ruang bersih ber-AC, pemberian makan 2x sehari sesuai jadwal, air minum segar, dan laporan log aktivitas harian.', 75000.00),
(2, 'Premium Care', 'Layanan penitipan lengkap meliputi makan 3x sehari, sesi bermain & jalan pagi/sore, pemantauan kondisi harian, serta foto bukti aktivitas rutin.', 150000.00),
(3, 'VIP Full Care', 'Kamar privat ber-CCTV internal, perawatan intensif termasuk pemberian suplemen/obat, grooming ringan, jalan rutin, dan laporan log lengkap dengan dokumentasi foto.', 250000.00);

INSERT INTO pets (id, owner_id, name, species, breed, age_months, weight_kg, allergy_notes, medical_notes, photo_url) VALUES
(1, 4, 'Milo', 'Kucing', 'Persia', 18, 4.20, 'Alergi ikan tuna dan produk olahan susu sapi (menyebabkan gatal & diare).', 'Sudah vaksin lengkap F3. Rutin obat kutu bulanan setiap tanggal 1.', NULL),
(2, 4, 'Bruno', 'Anjing', 'Golden Retriever', 30, 26.50, 'Alergi daging ayam dan pewarna makanan buatan.', 'Pernah mengalami iritasi telinga kiri, perlu dicek kebersihannya setiap sore dan diberikan tetes telinga bila kemerahan.', NULL),
(3, 5, 'Luna', 'Kucing', 'Anggora', 12, 3.40, 'Tidak ada alergi makanan yang diketahui, hindari sampo beraroma menyengat.', 'Cukup pemalu terhadap hewan baru, lebih nyaman di kandang tenang.', NULL);

INSERT INTO care_instructions (id, pet_id, feeding_schedule, food_portion, medication_notes, special_notes) VALUES
(1, 1, 'Pagi 07:00, Siang 13:00, Malam 19:00', '50 gram dry food khusus salmon per porsi + air matang', 'Vitamin bulu 1 pompa dicampur di porsi makan pagi.', 'Jangan beri camilan rasa tuna. Sisir bulu perlahan 1x sehari.'),
(2, 2, 'Pagi 06:30 dan Sore 17:30', '200 gram kibble lamb & rice per porsi', 'Tetes telinga Otic 2 tetes di telinga kiri setelah jalan sore jika tampak kotor.', 'Wajib jalan santai minimal 20 menit di pagi dan sore hari. Gunakan harness biru.'),
(3, 2, 'Snack Siang 12:00', '2 potong biskuit anjing bebas ayam', 'Tidak ada obat tambahan pada jam siang.', 'Pastikan minum cukup setelah aktivitas luar ruang.'),
(4, 3, 'Pagi 07:30 dan Malam 18:30', '45 gram wet & dry food rasa ayam', 'Tidak ada obat rutin.', 'Suka tidur di selimut lembut; jangan digabungkan dengan anjing.');

INSERT INTO bookings (id, owner_id, pet_id, package_id, caretaker_id, start_date, end_date, total_price, status, notes) VALUES
(1, 4, 1, 2, 2, '2026-11-10', '2026-11-14', 600000.00, 'completed', 'Milo titip selama dinas luar kota 4 hari. Mohon update foto setiap makan.'),
(2, 4, 2, 3, 2, '2026-12-05', '2026-12-10', 1250000.00, 'ongoing', 'Bruno titip paket VIP. Mohon perhatikan alergi ayam dan kondisi telinga kiri.'),
(3, 5, 3, 1, NULL, '2026-12-20', '2026-12-23', 225000.00, 'pending', 'Luna baru pertama kali menginap, mohon ruangan yang tenang.');

INSERT INTO daily_care_logs (id, booking_id, caretaker_id, log_date, log_time, activity_type, description, photo_url) VALUES
(1, 2, 2, '2026-12-06', '07:15:00', 'feeding', 'Bruno menghabiskan seluruh porsi makan pagi (200g kibble lamb & rice) dengan lahap dan minum air cukup banyak.', NULL),
(2, 2, 2, '2026-12-06', '16:45:00', 'walking', 'Jalan sore 25 menit di area taman belakang. Energi aktif, feses normal dan padat.', NULL),
(3, 2, 2, '2026-12-07', '17:50:00', 'medication', 'Pembersihan telinga kiri dan pemberian 2 tetes Otic sesuai instruksi perawatan. Tidak ada kemerahan berlebih.', NULL),
(4, 2, 2, '2026-12-08', '09:00:00', 'health_check', 'Pemeriksaan kondisi pagi: nafsu makan baik, suhu tubuh normal, responsif, dan bulu bersih.', NULL);
