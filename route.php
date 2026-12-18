<?php

$page = $_GET['page'] ?? 'dashboard';

switch ($page) {

    case 'dashboard':
        require_once 'dashboard.php';
        break;

    // Seblak Builder: memilih dasar, topping, pedas, dan kuah
    case 'builder':
        require_once 'builder.php';
        break;

    case 'paket':
        require_once 'paket.php';
        break;

    case 'keranjang':
        require_once 'keranjang.php';
        break;

    // Proses hapus isi keranjang
    case 'hapus-keranjang':
        require_once 'del-keranjang.php';
        break;

    case 'checkout':
        require_once 'checkout.php';
        break;

    // Melacak status pesanan
    case 'lacak':
        require_once 'lacak.php';
        break;

    default:
        require_once 'dashboard.php';
        break;
}
?>
