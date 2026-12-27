<?php
// Middleware: catat setiap request ke backend/log.txt
function middlewareLog(): void
{
    date_default_timezone_set('Asia/Makassar');
    $baris = date('d-m-Y H:i') . ' - ' . $_SERVER['REQUEST_METHOD']
        . ' - ' . basename($_SERVER['SCRIPT_NAME']) . "\n";
    file_put_contents(__DIR__ . '/../log.txt', $baris, FILE_APPEND);
}