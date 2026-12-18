<?php
// Penjaga akses admin: hanya admin yang sudah login yang boleh membuka halaman di folder admin.
// Dipanggil di awal setiap file admin, jadi file seperti ubah-status.php atau del-topping.php
// juga tidak bisa dibuka langsung lewat alamat URL oleh orang yang belum login.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header("location: ../login.php");
    exit;
}
