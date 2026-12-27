<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// CREATE: tambah transaksi
cek_metode(['POST']);
$uid = middlewareAuth();
$nilai = validasi_transaksi(ambil_input());

$db = koneksi();
$stmt = $db->prepare('INSERT INTO transaksi (keterangan, nominal, jenis, tanggal, kategori, user_id) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->execute([...$nilai, $uid]);
kirim(201, 'Transaksi berhasil disimpan.', ['id' => (int) $db->lastInsertId()]);
