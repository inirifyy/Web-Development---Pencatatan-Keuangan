<?php
require_once __DIR__ . '/../config/helper.php';
// DELETE: hapus transaksi berdasarkan ID
cek_metode(['DELETE', 'POST']);
$id = validasi_id(ambil_input());

$stmt = koneksi()->prepare('DELETE FROM transaksi WHERE id = ?');
$stmt->execute([$id]);
if ($stmt->rowCount() === 0) {
    kirim(404, 'Transaksi tidak ditemukan.');
}
kirim(200, 'Transaksi berhasil dihapus.');
