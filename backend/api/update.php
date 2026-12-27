<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// UPDATE: ubah transaksi berdasarkan ID
cek_metode(['PUT', 'POST']);
$uid = middlewareAuth();
$input = ambil_input();
$id = validasi_id($input);

$db = koneksi();
// Dicek dulu karena rowCount bernilai 0 jika data tidak berubah
$cek = $db->prepare('SELECT kategori FROM transaksi WHERE id = ? AND user_id = ?');
$cek->execute([$id, $uid]);
$lama = $cek->fetch();
if (!$lama) {
    kirim(404, 'Transaksi tidak ditemukan.');
}
// Kategori lama dipertahankan jika tidak dikirim
$input['kategori'] ??= $lama['kategori'];
$nilai = validasi_transaksi($input);
$stmt = $db->prepare('UPDATE transaksi SET keterangan = ?, nominal = ?, jenis = ?, tanggal = ?, kategori = ? WHERE id = ?');
$stmt->execute([...$nilai, $id]);
kirim(200, 'Transaksi berhasil diubah.');
