<?php
require_once __DIR__ . '/../config/helper.php';
// UPDATE: ubah transaksi berdasarkan ID
cek_metode(['PUT', 'POST']);
$input = ambil_input();
$id = validasi_id($input);
$nilai = validasi_transaksi($input);

$db = koneksi();
// Dicek dulu karena rowCount bernilai 0 jika data tidak berubah
$cek = $db->prepare('SELECT id FROM transaksi WHERE id = ?');
$cek->execute([$id]);
if (!$cek->fetch()) {
    kirim(404, 'Transaksi tidak ditemukan.');
}
$stmt = $db->prepare('UPDATE transaksi SET keterangan = ?, nominal = ?, jenis = ?, tanggal = ?, kategori = ? WHERE id = ?');
$stmt->execute([...$nilai, $id]);
kirim(200, 'Transaksi berhasil diubah.');
