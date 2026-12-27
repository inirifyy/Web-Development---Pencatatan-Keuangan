<?php
require_once __DIR__ . '/../config/helper.php';
// Batas anggaran per bulan: lihat (GET), simpan (POST/PUT), hapus (DELETE)
cek_metode(['GET', 'POST', 'PUT', 'DELETE']);
$metode = $_SERVER['REQUEST_METHOD'];
$input = $metode === 'GET' ? $_GET : ambil_input();
$bulan = validasi_bulan($input['bulan'] ?? date('Y-m'));
$db = koneksi();

if ($metode === 'DELETE') {
    $stmt = $db->prepare('DELETE FROM anggaran WHERE bulan = ?');
    $stmt->execute([$bulan]);
    $stmt->rowCount() ? kirim(200, 'Anggaran dihapus.') : kirim(404, 'Anggaran tidak ditemukan.');
}
if ($metode !== 'GET') {
    $batas = validasi_angka($input['batas'] ?? null, 'Batas anggaran');
    $db->prepare('INSERT INTO anggaran (bulan, batas) VALUES (?, ?) ON DUPLICATE KEY UPDATE batas = ?')
        ->execute([$bulan, $batas, $batas]);
    kirim(200, 'Anggaran disimpan.');
}
$stmt = $db->prepare('SELECT batas FROM anggaran WHERE bulan = ?');
$stmt->execute([$bulan]);
$batas = (int) $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COALESCE(SUM(nominal), 0) FROM transaksi
    WHERE jenis = 'pengeluaran' AND DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmt->execute([$bulan]);
$terpakai = (int) $stmt->fetchColumn();

$persen = $batas ? (int) floor($terpakai * 100 / $batas) : 0;
$status = !$batas ? 'belum_diatur' : ($terpakai >= $batas ? 'habis' : ($persen >= 80 ? 'waspada' : 'aman'));
kirim(200, 'Data anggaran.', ['bulan' => $bulan, 'batas' => $batas, 'terpakai' => $terpakai,
    'sisa' => $batas ? $batas - $terpakai : 0, 'persen' => $persen, 'status' => $status]);
