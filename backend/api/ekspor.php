<?php
require_once __DIR__ . '/../config/helper.php';
// Unduh riwayat transaksi sebagai CSV (opsional ?bulan=YYYY-MM)
cek_metode(['GET']);
$bulan = ($_GET['bulan'] ?? '') === '' ? '' : validasi_bulan($_GET['bulan']);
$stmt = koneksi()->prepare("SELECT tanggal, keterangan, jenis, kategori, nominal FROM transaksi
    WHERE ? = '' OR DATE_FORMAT(tanggal, '%Y-%m') = ? ORDER BY tanggal, id");
$stmt->execute([$bulan, $bulan]);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="transaksi' . ($bulan ? "_$bulan" : '') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8
fputcsv($out, ['Tanggal', 'Keterangan', 'Jenis', 'Kategori', 'Nominal'], ';', '"', '');
foreach ($stmt as $baris) {
    // Cegah teks dijalankan sebagai rumus Excel
    if (preg_match('/^[=+\-@\t\r]/', $baris['keterangan'])) {
        $baris['keterangan'] = "'" . $baris['keterangan'];
    }
    fputcsv($out, array_values($baris), ';', '"', '');
}
