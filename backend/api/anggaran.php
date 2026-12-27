<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// Batas anggaran per bulan: lihat (GET), simpan (POST/PUT), hapus (DELETE)
cek_metode(['GET', 'POST', 'PUT', 'DELETE']);
$uid = middlewareAuth();
$metode = $_SERVER['REQUEST_METHOD'];
$input = $metode === 'GET' ? $_GET : ambil_input();
$bulan = validasi_bulan($input['bulan'] ?? date('Y-m'));
$db = koneksi();

if ($metode === 'DELETE') {
    $stmt = $db->prepare('DELETE FROM anggaran WHERE user_id = ? AND bulan = ?');
    $stmt->execute([$uid, $bulan]);
    $stmt->rowCount() ? kirim(200, 'Anggaran dihapus.') : kirim(404, 'Anggaran tidak ditemukan.');
}
if ($metode !== 'GET') {
    $batas = validasi_angka($input['batas'] ?? null, 'Batas anggaran');
    $db->prepare('INSERT INTO anggaran (user_id, bulan, batas) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE batas = ?')
        ->execute([$uid, $bulan, $batas, $batas]);
    kirim(200, 'Anggaran disimpan.');
}
$stmt = $db->prepare('SELECT batas FROM anggaran WHERE user_id = ? AND bulan = ?');
$stmt->execute([$uid, $bulan]);
$batas = (int) $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COALESCE(SUM(nominal), 0) FROM transaksi
    WHERE user_id = ? AND jenis = 'pengeluaran' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmt->execute([$uid, $bulan]);
$terpakai = (int) $stmt->fetchColumn();

$persen = $batas ? (int) floor($terpakai * 100 / $batas) : 0;
$status = !$batas ? 'belum_diatur' : ($terpakai >= $batas ? 'habis' : ($persen >= 80 ? 'waspada' : 'aman'));
kirim(200, 'Data anggaran.', ['bulan' => $bulan, 'batas' => $batas, 'terpakai' => $terpakai,
    'sisa' => $batas ? $batas - $terpakai : 0, 'persen' => $persen, 'status' => $status]);
