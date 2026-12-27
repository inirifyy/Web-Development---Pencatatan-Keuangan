<?php
require_once __DIR__ . '/../config/helper.php';
// READ: daftar transaksi dan ringkasan saldo
cek_metode(['GET']);
$jenis = $_GET['jenis'] ?? '';
if (!in_array($jenis, ['', 'pemasukan', 'pengeluaran'], true)) {
    kirim(400, 'Filter jenis tidak valid.');
}

$bulan = ($_GET['bulan'] ?? '') === '' ? '' : validasi_bulan($_GET['bulan']);

$db = koneksi();
$stmt = $db->prepare("SELECT id, keterangan, nominal, jenis, kategori, tanggal FROM transaksi
    WHERE (? = '' OR jenis = ?) AND (? = '' OR DATE_FORMAT(tanggal, '%Y-%m') = ?) ORDER BY tanggal DESC, id DESC");
$stmt->execute([$jenis, $jenis, $bulan, $bulan]);
$transaksi = $stmt->fetchAll();

// Ringkasan dihitung dari seluruh data, tidak terpengaruh filter
$r = $db->query("SELECT
    COALESCE(SUM(CASE WHEN jenis = 'pemasukan' THEN nominal END), 0) AS masuk,
    COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal END), 0) AS keluar
    FROM transaksi")->fetch();

kirim(200, 'Data berhasil diambil.', [
    'transaksi' => $transaksi,
    'ringkasan' => [
        'total_pemasukan' => (int) $r['masuk'],
        'total_pengeluaran' => (int) $r['keluar'],
        'saldo' => (int) $r['masuk'] - (int) $r['keluar'],
    ],
]);
