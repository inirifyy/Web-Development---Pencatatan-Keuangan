<?php
require_once __DIR__ . '/../config/helper.php';
// CREATE: tambah transaksi
cek_metode(['POST']);
$nilai = validasi_transaksi(ambil_input());

$db = koneksi();
$stmt = $db->prepare('INSERT INTO transaksi (keterangan, nominal, jenis, tanggal, kategori) VALUES (?, ?, ?, ?, ?)');
$stmt->execute($nilai);
kirim(201, 'Transaksi berhasil disimpan.', ['id' => (int) $db->lastInsertId()]);
