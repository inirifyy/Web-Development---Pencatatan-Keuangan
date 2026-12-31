
<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';

cek_metode(['GET']);
$uid = middlewareAuth();

$jenis = $_GET['jenis'] ?? '';

if (!in_array($jenis, ['', 'pemasukan', 'pengeluaran'], true)) {
    kirim(400, 'Filter jenis tidak valid.');
}

$bulan = ($_GET['bulan'] ?? '') === ''
    ? ''
    : validasi_bulan($_GET['bulan']);

$db = koneksi();

$stmt = $db->prepare("
    SELECT id, keterangan, nominal, jenis, kategori, tanggal
    FROM transaksi
    WHERE user_id = ?
    AND (? = '' OR jenis = ?)
    AND (? = '' OR DATE_FORMAT(tanggal, '%Y-%m') = ?)
    ORDER BY tanggal DESC, id DESC
");

$stmt->execute([$uid, $jenis, $jenis, $bulan, $bulan]);

$transaksi = $stmt->fetchAll();
$ringkasan = ringkasan_saldo($db, $uid);

// Menghitung batas aman pengeluaran harian
$hariIni = new DateTime('now', new DateTimeZone('Asia/Makassar'));
$bulanIni = $hariIni->format('Y-m');
$sisaHari = (int) $hariIni->format('t') -
            (int) $hariIni->format('j') + 1;

$q = $db->prepare("
    SELECT batas FROM anggaran
    WHERE user_id = ? AND bulan = ?
");

$q->execute([$uid, $bulanIni]);
$batas = (int) $q->fetchColumn();

$q = $db->prepare("
    SELECT COALESCE(SUM(nominal), 0)
    FROM transaksi
    WHERE user_id = ?
    AND jenis = 'pengeluaran'
    AND DATE_FORMAT(tanggal, '%Y-%m') = ?
");

$q->execute([$uid, $bulanIni]);
$terpakai = (int) $q->fetchColumn();

$dana = max(0, $ringkasan['saldo']);

if ($batas > 0) {
    $dana = min($dana, max(0, $batas - $terpakai));
}

$ringkasan['jatah_harian'] = (int) floor($dana / $sisaHari);

kirim(200, 'Data berhasil diambil.', [
    'transaksi' => $transaksi,
    'ringkasan' => $ringkasan
]);
