-- PERHATIAN: impor ulang akan menghapus isi tabel transaksi
CREATE DATABASE IF NOT EXISTS db_pencatatan_uang CHARACTER SET utf8mb4;
USE db_pencatatan_uang;

DROP TABLE IF EXISTS transaksi;
CREATE TABLE transaksi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  keterangan VARCHAR(255) NOT NULL,
  nominal BIGINT UNSIGNED NOT NULL,
  jenis ENUM('pemasukan', 'pengeluaran') NOT NULL,
  kategori VARCHAR(50) NOT NULL DEFAULT 'Lainnya',
  tanggal DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO transaksi (keterangan, nominal, jenis, kategori, tanggal) VALUES
('Uang saku bulanan', 1500000, 'pemasukan', 'Uang Saku', '2026-12-01'),
('Makan siang', 20000, 'pengeluaran', 'Makan & Minum', '2026-12-02'),
('Bensin motor', 35000, 'pengeluaran', 'Transportasi', '2026-12-03');

DROP TABLE IF EXISTS anggaran;
CREATE TABLE anggaran (
  bulan CHAR(7) PRIMARY KEY,
  batas BIGINT UNSIGNED NOT NULL
);

DROP TABLE IF EXISTS target;
CREATE TABLE target (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  nominal_target BIGINT UNSIGNED NOT NULL,
  terkumpul BIGINT UNSIGNED NOT NULL DEFAULT 0
);
