
<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';

cek_metode(['GET', 'POST', 'PUT', 'DELETE']);

$uid = middlewareAuth();
$metode = $_SERVER['REQUEST_METHOD'];
$db = koneksi();

if ($metode === 'GET') {
    $q = $db->prepare("
        SELECT id, nama, nominal_target, terkumpul
        FROM target
        WHERE user_id = ?
        ORDER BY id DESC
    ");

    $q->execute([$uid]);
    $data = $q->fetchAll();

    foreach ($data as &$t) {
        $t['persen'] = min(100, (int) floor(
            $t['terkumpul'] * 100 / $t['nominal_target']
        ));
    }

    kirim(200, 'Daftar target.', $data);
}

$input = ambil_input();

if ($metode === 'DELETE') {
    $stmt = $db->prepare("
        DELETE FROM target
        WHERE id = ? AND user_id = ?
    ");

    $stmt->execute([validasi_id($input), $uid]);

    if (!$stmt->rowCount()) {
        kirim(404, 'Target tidak ditemukan.');
    }

    kirim(200, 'Target dihapus. Dana kembali ke saldo tersedia.');
}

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

$terkumpul = validasi_angka(
    $input['terkumpul'] ?? 0,
    'Uang terkumpul',
    0
);

$id = $metode === 'PUT' ? validasi_id($input) : null;

$db->beginTransaction();

// Mencegah alokasi tabungan bersamaan untuk pengguna yang sama
$lock = $db->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
$lock->execute([$uid]);
$lock->fetch();

$tabunganLama = 0;

if ($metode === 'PUT') {
    $cek = $db->prepare("
        SELECT terkumpul FROM target
        WHERE id = ? AND user_id = ?
        FOR UPDATE
    ");

    $cek->execute([$id, $uid]);
    $lama = $cek->fetch();

    if (!$lama) {
        $db->rollBack();
        kirim(404, 'Target tidak ditemukan.');
    }

    $tabunganLama = (int) $lama['terkumpul'];
}

$ringkasan = ringkasan_saldo($db, $uid);
$saldo = $ringkasan['saldo'];

// Hanya menghitung selisih tabungan baru dan lama
$tambahan = $terkumpul - $tabunganLama;

if ($tambahan > 0 && $tambahan > $saldo) {
    $db->rollBack();
    kirim(400, 'Saldo tidak mencukupi untuk menabung.');
}

if ($metode === 'POST') {
    $stmt = $db->prepare("
        INSERT INTO target
        (nama, nominal_target, terkumpul, user_id)
        VALUES (?, ?, ?, ?)
    ");

    $stmt->execute([$nama, $nominal, $terkumpul, $uid]);
    $id = (int) $db->lastInsertId();

    $db->commit();

    kirim(201, 'Target tabungan berhasil dibuat.', [
        'id' => $id
    ]);
}

$stmt = $db->prepare("
    UPDATE target
    SET nama = ?, nominal_target = ?, terkumpul = ?
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$nama, $nominal, $terkumpul, $id, $uid]);

$db->commit();

kirim(200, 'Target tabungan berhasil diperbarui.');
