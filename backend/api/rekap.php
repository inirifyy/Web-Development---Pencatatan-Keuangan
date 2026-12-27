<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// Rekap satu bulan dan tren 6 bulan untuk grafik
cek_metode(['GET']);
$uid = middlewareAuth();
$bulan = validasi_bulan($_GET['bulan'] ?? date('Y-m'));
$db = koneksi();

$stmt = $db->prepare("SELECT jenis, kategori, SUM(nominal) AS total FROM transaksi
    WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') = ? GROUP BY jenis, kategori ORDER BY total DESC");
$stmt->execute([$uid, $bulan]);
$total = ['pemasukan' => 0, 'pengeluaran' => 0];
$kategori = [];
foreach ($stmt->fetchAll() as $b) {
    $total[$b['jenis']] += (int) $b['total'];
    $kategori[] = ['jenis' => $b['jenis'], 'kategori' => $b['kategori'], 'total' => (int) $b['total']];
}

$awal = new DateTime("$bulan-01");
$awal->modify('-5 months');
$tren = [];
for ($i = 0; $i < 6; $i++) {
    $kunci = $awal->format('Y-m');
    $tren[$kunci] = ['bulan' => $kunci, 'pemasukan' => 0, 'pengeluaran' => 0];
    $awal->modify('+1 month');
}
$stmt = $db->prepare("SELECT DATE_FORMAT(tanggal, '%Y-%m') AS bln, jenis, SUM(nominal) AS total
    FROM transaksi WHERE user_id = ? AND DATE_FORMAT(tanggal, '%Y-%m') BETWEEN ? AND ? GROUP BY bln, jenis");
$stmt->execute([$uid, array_key_first($tren), $bulan]);
foreach ($stmt->fetchAll() as $b) {
    $tren[$b['bln']][$b['jenis']] = (int) $b['total'];
}

kirim(200, 'Rekap bulanan.', ['bulan' => $bulan, 'total_pemasukan' => $total['pemasukan'],
    'total_pengeluaran' => $total['pengeluaran'], 'selisih' => $total['pemasukan'] - $total['pengeluaran'],
    'per_kategori' => $kategori, 'tren' => array_values($tren)]);
