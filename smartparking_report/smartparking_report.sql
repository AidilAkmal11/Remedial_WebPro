-- Database: smartparking_report
CREATE DATABASE IF NOT EXISTS smartparking_report CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smartparking_report;

-- Tabel users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel laporan
CREATE TABLE IF NOT EXISTS laporan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lokasi VARCHAR(255) NOT NULL,
    waktu_laporan DATETIME NOT NULL,
    jumlah_kendaraan INT NOT NULL,
    status_pelanggaran ENUM('ringan', 'sedang', 'berat') NOT NULL,
    deskripsi TEXT NOT NULL,
    foto_bukti VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
