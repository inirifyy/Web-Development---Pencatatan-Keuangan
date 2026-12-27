<?php
// Koneksi database (default XAMPP/Laragon)
function koneksi(): PDO
{
    return new PDO('mysql:host=localhost;dbname=db_pencatatan_uang;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}
