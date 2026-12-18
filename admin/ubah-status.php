<?php
require_once __DIR__ . '/auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$o = ($id > 0) ? $db->get("orders", ['id' => $id]) : false;

if (!$o || !isset($_POST['cubah'])) {

    echo "<script>
        alert('Data pesanan tidak valid');
        window.location.href = './?page=pesanan';
    </script>";

    exit;
}

$status = $_POST['tstatus'] ?? '';
$bayar = $_POST['tbayar'] ?? '';

$statusValid = ['diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'];
$bayarValid = ['belum_bayar', 'lunas'];

// Pesanan yang sudah dibatalkan tidak boleh dibuka lagi
// (karena stok topping sudah dikembalikan)
if (
    !in_array($status, $statusValid) ||
    !in_array($bayar, $bayarValid) ||
    ($o['status'] === 'dibatalkan' && $status !== 'dibatalkan')
) {

    echo "<script>
        window.location.href = './?page=detail-pesanan&id=$id&pesan=gagal';
    </script>";

    exit;
}

// Jika pesanan baru saja dibatalkan, stok topping dikembalikan
if ($status === 'dibatalkan' && $o['status'] !== 'dibatalkan') {

    $items = $db->sql("
        SELECT oi.topping_id, oi.jumlah
        FROM order_items oi
        JOIN order_seblak os ON os.id = oi.order_seblak_id
        WHERE os.order_id = ?
    ", [$id]);

    foreach ($items as $i) {

        $t = $db->get("toppings", ['id' => $i['topping_id']]);

        if ($t) {
            $db->save(
                "toppings",
                ['stok' => (int) $t['stok'] + (int) $i['jumlah']],
                ['id' => $t['id']]
            );
        }
    }
}

// Riwayat status dicatat otomatis oleh trigger di database
$db->save(
    "orders",
    ['status' => $status, 'status_bayar' => $bayar],
    ['id' => $id]
);

echo "<script>
    window.location.href = './?page=pesanan&pesan=sukses';
</script>";

exit;

?>
