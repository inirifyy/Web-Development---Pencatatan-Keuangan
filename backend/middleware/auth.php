<?php
// Middleware: hanya pengguna yang sudah login yang boleh lewat
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function middlewareAuth(): int
{
    if (empty($_SESSION['uid'])) {
        kirim(401, 'Silakan masuk terlebih dahulu.');
    }
    return (int) $_SESSION['uid'];
}
