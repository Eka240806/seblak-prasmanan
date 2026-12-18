<?php

$no = isset($_GET['no']) ? (int) $_GET['no'] : -1;

if (isset($_SESSION['keranjang'][$no])) {

    unset($_SESSION['keranjang'][$no]);

    // Susun ulang nomor urut keranjang
    $_SESSION['keranjang'] = array_values($_SESSION['keranjang']);
}

echo "<script>
    window.location.href = './?page=keranjang';
</script>";

exit;

?>
