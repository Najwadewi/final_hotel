-- ========================================================
-- SKRIP DATABASE UTUH: GRAND IMPERIAL HOTEL
-- ========================================================

-- 1. MATIKAN pengecekan foreign key agar import berjalan mulus
SET FOREIGN_KEY_CHECKS = 0;

-- 2. Bersihkan tabel lama jika ada sisa-sisa
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `users`;

-- 3. buat TABEL USERS (Untuk akun Login Admin & Tamu)
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('Admin', 'Tamu') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. buat TABEL ROOMS (Untuk CRUD Kelola Kamar)
CREATE TABLE `rooms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nomor_kamar` VARCHAR(10) NOT NULL UNIQUE,
  `tipe_kamar` VARCHAR(50) NOT NULL,
  `harga_kamar` INT NOT NULL,
  `status_kamar` ENUM('Available', 'Booked', 'Maintenance') NOT NULL DEFAULT 'Available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. buat TABEL BOOKINGS (Untuk transaksi/riwayat reservasi)
CREATE TABLE `bookings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `room_id` INT NOT NULL,
  `nama_tamu` VARCHAR(100) NOT NULL,
  `check_in` DATE NOT NULL,
  `check_out` DATE NOT NULL,
  `total_bayar` INT NOT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. ISI DATA AWAL (DUMMY SEEDER)
INSERT INTO `users` (`email`, `password`, `role`) VALUES
('admin@hotel.com', 'admin123', 'Admin'),
('tamu@gmail.com', 'tamu123', 'Tamu');

INSERT INTO `rooms` (`nomor_kamar`, `tipe_kamar`, `harga_kamar`, `status_kamar`) VALUES
('101', 'Standard', 350000, 'Available'),
('202', 'Deluxe', 600000, 'Available'),
('303', 'Suite', 1200000, 'Available'),
('404', 'Family', 950000, 'Available'),
('505', 'Suite', 1500000, 'Maintenance');

-- 7. NYALAKAN KEMBALI pengecekan foreign key
SET FOREIGN_KEY_CHECKS = 1;