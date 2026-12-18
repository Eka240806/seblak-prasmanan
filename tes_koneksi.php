<?php
require_once 'config.php';

try {
    $db = new Database();

    echo "<h2>Koneksi database berhasil!</h2>";

} catch (Throwable $e) {
    echo "<h2>Koneksi gagal!</h2>";
    echo $e->getMessage();
}