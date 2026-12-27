-- PERHATIAN: impor ulang akan menghapus isi tabel transaksi
CREATE DATABASE IF NOT EXISTS db_pencatatan_uang CHARACTER SET utf8mb4;
USE db_pencatatan_uang;

DROP TABLE IF EXISTS transaksi;
DROP TABLE IF EXISTS anggaran;
DROP TABLE IF EXISTS target;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL
);
-- Akun contoh: mahasiswa@kelompok4.test / Mahasiswa#123
INSERT INTO users VALUES (1, 'Mahasiswa Contoh', 'mahasiswa@kelompok4.test',
  '$2y$10$BL3Fn4upG0YWGIR5obpI4e/N7GD0mAImszBLTW/ozMPIMsOVGbnPm');

CREATE TABLE transaksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  keterangan VARCHAR(255) NOT NULL,
  nominal BIGINT UNSIGNED NOT NULL,
  jenis ENUM('pemasukan', 'pengeluaran') NOT NULL,
  kategori VARCHAR(50) NOT NULL DEFAULT 'Lainnya',
  tanggal DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO transaksi (user_id, keterangan, nominal, jenis, kategori, tanggal) VALUES
(1, 'Uang saku bulanan', 1500000, 'pemasukan', 'Uang Saku', '2026-12-01'),
(1, 'Makan siang', 20000, 'pengeluaran', 'Makan & Minum', '2026-12-02'),
(1, 'Bensin motor', 35000, 'pengeluaran', 'Transportasi', '2026-12-03');

CREATE TABLE anggaran (
  user_id INT UNSIGNED NOT NULL,
  bulan CHAR(7) NOT NULL,
  batas BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, bulan),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE target (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  nama VARCHAR(100) NOT NULL,
  nominal_target BIGINT UNSIGNED NOT NULL,
  terkumpul BIGINT UNSIGNED NOT NULL DEFAULT 0,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
