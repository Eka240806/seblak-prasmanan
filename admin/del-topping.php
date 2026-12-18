<?php
require_once __DIR__ . '/auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id > 0) {

    $t = $db->get("toppings", ['id' => $id]);

    try {

        // Coba hapus permanen (hanya berhasil kalau topping belum pernah dipesan)
        $db->del("toppings", ['id' => $id]);

        // Hapus juga file gambarnya
        if ($t && !empty($t['gambar'])) {
            $file = __DIR__ . '/../assets/img2/' . $t['gambar'];
            if (is_file($file)) {
                unlink($file);
            }
        }

        $pesan = 'hapus';

    } catch (Throwable $e) {

        // Topping sudah ada di riwayat pesanan, jadi cukup disembunyikan dari menu
        $db->save("toppings", ['aktif' => 0], ['id' => $id]);

        $pesan = 'nonaktif';
    }

    echo "<script>
        window.location.href = './?page=topping&pesan=$pesan';
    </script>";

    exit;

} else {

    echo "<script>
        alert('ID topping tidak valid');
        window.location.href = './?page=topping';
    </script>";

    exit;

}

?>
