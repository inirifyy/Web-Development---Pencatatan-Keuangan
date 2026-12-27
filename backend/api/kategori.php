<?php
require_once __DIR__ . '/../config/helper.php';
require_once __DIR__ . '/../middleware/auth.php';
// Daftar kategori untuk pilihan di formulir
cek_metode(['GET']);
$uid = middlewareAuth();
kirim(200, 'Daftar kategori.', KATEGORI);
