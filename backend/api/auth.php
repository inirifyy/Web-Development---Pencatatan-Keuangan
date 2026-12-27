<?php
// Daftar, masuk, keluar, dan cek sesi
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';

$aksi = $_GET['aksi'] ?? '';
$db = koneksi();

if ($aksi === 'sesi') {
    cek_metode(['GET']);
    $stmt = $db->prepare('SELECT id, nama, email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['uid'] ?? 0]);
    kirim(200, 'Status sesi.', ['user' => $stmt->fetch() ?: null]);
}

cek_metode(['POST']);
$input = ambil_input();

if ($aksi === 'keluar') {
    $_SESSION = [];
    session_destroy();
    kirim(200, 'Anda telah keluar.');
}
if ($aksi !== 'daftar' && $aksi !== 'masuk') {
    kirim(404, 'Aksi tidak ditemukan.');
}

$email = is_string($input['email'] ?? null) ? strtolower(trim($input['email'])) : '';
$sandi = is_string($input['password'] ?? null) ? $input['password'] : '';
$stmt = $db->prepare('SELECT id, password_hash FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($aksi === 'daftar') {
    $nama = is_string($input['nama'] ?? null) ? trim($input['nama']) : '';
    if ($nama === '' || mb_strlen($nama) > 100 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        kirim(400, 'Nama atau email tidak valid.');
    }
    if (strlen($sandi) < 8 || strlen($sandi) > 72) {
        kirim(400, 'Kata sandi harus 8 sampai 72 karakter.');
    }
    if ($user) {
        kirim(400, 'Email sudah terdaftar.');
    }
    $db->prepare('INSERT INTO users (nama, email, password_hash) VALUES (?, ?, ?)')
        ->execute([$nama, $email, password_hash($sandi, PASSWORD_DEFAULT)]);
    $id = (int) $db->lastInsertId();
} else {
    if (!$user || !password_verify($sandi, $user['password_hash'])) {
        kirim(401, 'Email atau kata sandi salah.');
    }
    $id = (int) $user['id'];
}

session_regenerate_id(true); // mencegah pencurian ID sesi
$_SESSION['uid'] = $id;
kirim($aksi === 'daftar' ? 201 : 200, $aksi === 'daftar' ? 'Pendaftaran berhasil.' : 'Berhasil masuk.');
