CREATE DATABASE IF NOT EXISTS klinik_hewan CHARACTER SET utf8mb4;
USE klinik_hewan;

CREATE TABLE IF NOT EXISTS petugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);

CREATE TABLE IF NOT EXISTS hewan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  jenis VARCHAR(40) NOT NULL,
  umur_tahun DECIMAL(4,1) NULL,
  nama_pemilik VARCHAR(100) NOT NULL,
  hp_pemilik VARCHAR(20) NOT NULL,
  INDEX idx_nama (nama),
  INDEX idx_hp (hp_pemilik)
);

CREATE TABLE IF NOT EXISTS kunjungan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  hewan_id INT NOT NULL,
  waktu_datang DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  keluhan TEXT NOT NULL,
  ringkasan_ai VARCHAR(300) NULL,
  urgensi ENUM('rendah','sedang','darurat') NOT NULL,
  urgensi_dari_ai ENUM('rendah','sedang','darurat') NULL,
  status ENUM('menunggu','diperiksa','selesai','batal') NOT NULL DEFAULT 'menunggu',
  FOREIGN KEY (hewan_id) REFERENCES hewan(id),
  INDEX idx_status (status)
);
-- Tidak ada perintah DELETE untuk kunjungan: kunjungan hanya ditandai 'batal'.
