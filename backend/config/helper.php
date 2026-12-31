<?php
// Respons JSON, penanganan kesalahan, dan validasi untuk semua endpoint
require_once __DIR__ . '/koneksi.php';
ini_set('display_errors', '0');
require_once __DIR__ . '/../middleware/log.php';
middlewareLog();

function kirim(int $status, string $pesan, $data = null): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['sukses' => $status < 400, 'pesan' => $pesan, 'data' => $data]);
    exit;
}

// Kesalahan tak terduga dicatat di log, pengguna menerima pesan umum
set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage());
    kirim(500, 'Terjadi kesalahan pada server.');
});

function cek_metode(array $boleh): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], $boleh, true)) {
        kirim(405, 'Metode tidak diizinkan.');
    }
}

// Membaca body JSON dari request
function ambil_input(): array
{
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        kirim(400, 'Data harus berformat JSON.');
    }
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        kirim(400, 'Data harus berformat JSON.');
    }
    return $data;
}

function validasi_id(array $input): int
{
    $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        kirim(400, 'ID kosong atau tidak valid.');
    }
    return $id;
}

const KATEGORI = [
    'pemasukan' => ['Uang Saku', 'Beasiswa', 'Gaji & Freelance', 'Usaha', 'Hadiah', 'Lainnya'],
    'pengeluaran' => ['Makan & Minum', 'Transportasi', 'Kos & Tagihan', 'Kuota & Internet', 'Kuliah',
        'Belanja', 'Kesehatan', 'Hiburan', 'Sosial & Donasi', 'Lainnya'],
];

function validasi_angka($nilai, string $label, int $min = 1): int
{
    $angka = filter_var($nilai, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => $min, 'max_range' => 999999999999]]);
    if ($angka === false) {
        kirim(400, "$label harus bilangan bulat, minimal $min.");
    }
    return $angka;
}

function validasi_bulan($bulan): string
{
    if (!is_string($bulan) || !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $bulan)) {
        kirim(400, 'Bulan tidak valid (format YYYY-MM).');
    }
    return $bulan;
}

function validasi_transaksi(array $input): array
{
    $keterangan = is_string($input['keterangan'] ?? null) ? trim($input['keterangan']) : '';
    if ($keterangan === '' || mb_strlen($keterangan) > 255) {
        kirim(400, 'Keterangan wajib diisi, maksimal 255 karakter.');
    }
    $nominal = filter_var($input['nominal'] ?? null, FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 999999999999]]);
    if ($nominal === false) {
        kirim(400, 'Nominal harus bilangan bulat positif.');
    }
    $jenis = $input['jenis'] ?? '';
    if (!in_array($jenis, ['pemasukan', 'pengeluaran'], true)) {
        kirim(400, 'Jenis harus pemasukan atau pengeluaran.');
    }
    $tanggal = $input['tanggal'] ?? '';
    $cek = is_string($tanggal) ? DateTime::createFromFormat('Y-m-d', $tanggal) : false;
    if (!$cek || $cek->format('Y-m-d') !== $tanggal) {
        kirim(400, 'Tanggal tidak valid (format YYYY-MM-DD).');
    }
    $kategori = $input['kategori'] ?? 'Lainnya';
    if (!in_array($kategori, KATEGORI[$jenis], true)) {
        kirim(400, 'Kategori tidak sesuai dengan jenis transaksi.');
    }
    return [$keterangan, $nominal, $jenis, $tanggal, $kategori];
}

function ringkasan_saldo(PDO $db, int $uid): array
{
    $stmt = $db->prepare("
        SELECT
            COALESCE(SUM(CASE
                WHEN jenis = 'pemasukan' THEN nominal
            END), 0) AS masuk,

            COALESCE(SUM(CASE
                WHEN jenis = 'pengeluaran' THEN nominal
            END), 0) AS keluar,

            (
                SELECT COALESCE(SUM(terkumpul), 0)
                FROM target
                WHERE user_id = ?
            ) AS tabungan

        FROM transaksi
        WHERE user_id = ?
    ");

    $stmt->execute([$uid, $uid]);
    $data = $stmt->fetch();

    $masuk = (int) $data['masuk'];
    $keluar = (int) $data['keluar'];
    $tabungan = (int) $data['tabungan'];

    return [
        'total_pemasukan' => $masuk,
        'total_pengeluaran' => $keluar,
        'total_tabungan' => $tabungan,
        'saldo_total' => $masuk - $keluar,
        'saldo' => $masuk - $keluar - $tabungan
    ];
}