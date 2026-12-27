<?php
require_once __DIR__ . '/../config/helper.php';
// Daftar kategori untuk pilihan di formulir
cek_metode(['GET']);
kirim(200, 'Daftar kategori.', KATEGORI);
