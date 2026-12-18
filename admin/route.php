<?php
require_once __DIR__ . '/auth.php';

$p = $_GET['page'] ?? '';

switch ($p) {

    // Daftar pesanan masuk
    case 'pesanan':

        require_once 'pesanan.php';

        break;

    // Detail satu pesanan
    case 'detail-pesanan':

        require_once 'detail-pesanan.php';

        break;

    // Proses ubah status pesanan
    case 'ubah-status':

        require_once 'ubah-status.php';

        break;

    // Daftar topping dan stok
    case 'topping':

        require_once 'topping.php';

        break;

    // Form tambah dan edit topping
    case 'tambah-topping':

        require_once 'form-topping.php';

        break;

    // Proses hapus topping
    case 'hapus-topping':

        require_once 'del-topping.php';

        break;

    // Laporan penjualan
    case 'laporan':

        require_once 'laporan.php';

        break;

    // Pengaturan kedai
    case 'pengaturan':

        require_once 'pengaturan.php';

        break;

    // Halaman dashboard
    default:

        require_once 'dashboard.php';

        break;
}

?>
