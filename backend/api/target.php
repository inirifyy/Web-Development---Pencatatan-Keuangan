<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// CRUD target tabungan
cek_metode(['GET', 'POST', 'PUT', 'DELETE']);
$uid = middlewareAuth();
$metode = $_SERVER['REQUEST_METHOD'];
$db = koneksi();

if ($metode === 'GET') {
    $q = $db->prepare('SELECT id, nama, nominal_target, terkumpul FROM target WHERE user_id = ? ORDER BY id DESC');
    $q->execute([$uid]);
    $data = $q->fetchAll();
    foreach ($data as &$t) {
        $t['persen'] = min(100, (int) floor($t['terkumpul'] * 100 / $t['nominal_target']));
    }
    kirim(200, 'Daftar target.', $data);
}

$input = ambil_input();
if ($metode === 'DELETE') {
    $stmt = $db->prepare('DELETE FROM target WHERE id = ? AND user_id = ?');
    $stmt->execute([validasi_id($input), $uid]);
    $stmt->rowCount() ? kirim(200, 'Target dihapus.') : kirim(404, 'Target tidak ditemukan.');
}

$nama = is_string($input['nama'] ?? null) ? trim($input['nama']) : '';
if ($nama === '' || mb_strlen($nama) > 100) {
    kirim(400, 'Nama target wajib diisi, maksimal 100 karakter.');
}
$nilai = [$nama, validasi_angka($input['nominal_target'] ?? null, 'Nominal target'),
    validasi_angka($input['terkumpul'] ?? 0, 'Uang terkumpul', 0)];

if ($metode === 'POST') {
    $db->prepare('INSERT INTO target (nama, nominal_target, terkumpul, user_id) VALUES (?, ?, ?, ?)')->execute([...$nilai, $uid]);
    kirim(201, 'Target dibuat.', ['id' => (int) $db->lastInsertId()]);
}
$id = validasi_id($input);
$cek = $db->prepare('SELECT id FROM target WHERE id = ? AND user_id = ?');
$cek->execute([$id, $uid]);
if (!$cek->fetch()) {
    kirim(404, 'Target tidak ditemukan.');
}
$db->prepare('UPDATE target SET nama = ?, nominal_target = ?, terkumpul = ? WHERE id = ?')
    ->execute([...$nilai, $id]);
kirim(200, 'Target diubah.');
