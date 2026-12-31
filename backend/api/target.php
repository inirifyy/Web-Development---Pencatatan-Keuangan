
<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';

cek_metode(['GET', 'POST', 'PUT', 'DELETE']);

$uid = middlewareAuth();
$metode = $_SERVER['REQUEST_METHOD'];
$aksi = $_GET['aksi'] ?? '';
$db = koneksi();

// Menampilkan daftar target tabungan
if ($metode === 'GET') {
    $stmt = $db->prepare("
        SELECT id, nama, nominal_target, terkumpul
        FROM target
        WHERE user_id = ?
        ORDER BY id DESC
    ");

    $stmt->execute([$uid]);
    $data = $stmt->fetchAll();

    foreach ($data as &$t) {
        $t['persen'] = min(100, (int) floor(
            $t['terkumpul'] * 100 / $t['nominal_target']
        ));
    }

    kirim(200, 'Daftar target tabungan.', $data);
}

$input = ambil_input();

// Menambahkan uang ke target tabungan
if ($metode === 'POST' && $aksi === 'nabung') {
    $id = validasi_id($input);
    $nominal = validasi_angka(
        $input['nominal'] ?? null,
        'Nominal tabungan'
    );

    $db->beginTransaction();

    $lock = $db->prepare("
        SELECT id FROM users
        WHERE id = ? FOR UPDATE
    ");

    $lock->execute([$uid]);
    $lock->fetch();

    $cek = $db->prepare("
        SELECT terkumpul FROM target
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");

    $cek->execute([$id, $uid]);
    $target = $cek->fetch();

    if (!$target) {
        $db->rollBack();
        kirim(404, 'Target tidak ditemukan.');
    }

    $ringkasan = ringkasan_saldo($db, $uid);

    if ($nominal > $ringkasan['saldo']) {
        $db->rollBack();
        kirim(400, 'Saldo tidak mencukupi untuk menabung.');
    }

    $stmt = $db->prepare("
        UPDATE target
        SET terkumpul = terkumpul + ?
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$nominal, $id, $uid]);

    $db->commit();

    kirim(200, 'Uang berhasil ditambahkan ke tabungan.');
}

// Menghapus target dan mengembalikan dana ke saldo tersedia
if ($metode === 'DELETE') {
    $id = validasi_id($input);

    $stmt = $db->prepare("
        DELETE FROM target
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([$id, $uid]);

    if (!$stmt->rowCount()) {
        kirim(404, 'Target tidak ditemukan.');
    }

    kirim(200, 'Target dihapus. Dana kembali ke saldo tersedia.');
}

// Validasi target
$nama = is_string($input['nama'] ?? null)
    ? trim($input['nama'])
    : '';

if ($nama === '' || mb_strlen($nama) > 100) {
    kirim(400, 'Nama target wajib diisi, maksimal 100 karakter.');
}

$nominal = validasi_angka(
    $input['nominal_target'] ?? null,
    'Nominal target'
);

// Membuat target baru dengan tabungan awal Rp0
if ($metode === 'POST') {
    $stmt = $db->prepare("
        INSERT INTO target
        (nama, nominal_target, terkumpul, user_id)
        VALUES (?, ?, 0, ?)
    ");

    $stmt->execute([$nama, $nominal, $uid]);

    kirim(201, 'Target tabungan berhasil dibuat.', [
        'id' => (int) $db->lastInsertId()
    ]);
}

// Mengubah informasi target tanpa mengubah uang terkumpul
$id = validasi_id($input);

$cek = $db->prepare("
    SELECT id FROM target
    WHERE id = ? AND user_id = ?
");

$cek->execute([$id, $uid]);

if (!$cek->fetch()) {
    kirim(404, 'Target tidak ditemukan.');
}

$stmt = $db->prepare("
    UPDATE target
    SET nama = ?, nominal_target = ?
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$nama, $nominal, $id, $uid]);

kirim(200, 'Target berhasil diperbarui.');
