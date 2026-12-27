<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// DELETE: hapus transaksi berdasarkan ID
cek_metode(['DELETE', 'POST']);
$uid = middlewareAuth();
$id = validasi_id(ambil_input());

$stmt = koneksi()->prepare('DELETE FROM transaksi WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $uid]);
if ($stmt->rowCount() === 0) {
    kirim(404, 'Transaksi tidak ditemukan.');
}
kirim(200, 'Transaksi berhasil dihapus.');
