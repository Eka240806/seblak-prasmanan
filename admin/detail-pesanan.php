<?php
require_once __DIR__ . '/auth.php';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesan = $_GET['pesan'] ?? '';

$o = ($id > 0) ? $db->get("orders", ['id' => $id]) : false;

if (!$o) {
    echo "<script>
        alert('Pesanan tidak ditemukan');
        window.location.href = './?page=pesanan';
    </script>";
    exit;
}

// Mangkuk seblak dalam pesanan ini
$mangkuk = $db->sql("
    SELECT os.*, k.nama AS nama_kuah
    FROM order_seblak os
    JOIN kuah k ON k.id = os.kuah_id
    WHERE os.order_id = ?
    ORDER BY os.id
", [$id]);

// Riwayat perubahan status
$riwayat = $db->sql("SELECT * FROM riwayat_status WHERE order_id = ? ORDER BY id", [$id]);
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Detail Pesanan <?= e($o["kode_pesanan"]); ?></h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                <a href="./?page=pesanan">Pesanan</a> / Detail
                            </li>
                        </ol>
                    </nav>
                </div>
            </div>
        </div>
    </div>
    <!-- Content -->
    <div class="app-content">
        <div class="container-fluid">
            <?php if ($pesan === 'gagal') { ?>
                <div class="alert alert-danger">
                    Status tidak dapat diubah. Pesanan yang sudah dibatalkan tidak bisa dibuka kembali.
                </div>
            <?php } ?>

            <div class="row">
                <div class="col-lg-7">
                    <?php $no = 0; foreach ($mangkuk as $m) { $no++; ?>
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Seblak #<?= $no; ?></h3>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm">
                                    <?php
                                    $items = $db->getWhere("order_items", ['order_seblak_id' => $m['id']]);
                                    foreach ($items as $i) {
                                    ?>
                                        <tr>
                                            <td><?= e($i['nama_topping']); ?></td>
                                            <td class="text-end"><?= (int) $i['jumlah']; ?> x <?= rupiah($i['harga_satuan']); ?></td>
                                        </tr>
                                    <?php } ?>
                                    <tr>
                                        <td>Pedas level <?= (int) $m['level_pedas']; ?></td>
                                        <td class="text-end"><?= rupiah($m['harga_level']); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Kuah <?= e($m['nama_kuah']); ?></td>
                                        <td class="text-end"><?= rupiah($m['harga_kuah']); ?></td>
                                    </tr>
                                    <tr class="fw-bold">
                                        <td>Subtotal</td>
                                        <td class="text-end"><?= rupiah($m['subtotal']); ?></td>
                                    </tr>
                                </table>
                                <?php if (!empty($m['catatan'])) { ?>
                                    <small class="text-muted">Catatan: <?= e($m['catatan']); ?></small>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>

                    <div class="card">
                        <div class="card-body">
                            <table class="table table-sm mb-0">
                                <tr><td>Subtotal</td><td class="text-end"><?= rupiah($o['subtotal']); ?></td></tr>
                                <tr><td>Ongkir</td><td class="text-end"><?= rupiah($o['ongkir']); ?></td></tr>
                                <tr class="fw-bold fs-5"><td>Total</td><td class="text-end"><?= rupiah($o['total']); ?></td></tr>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Data Pembeli</h3>
                        </div>
                        <div class="card-body">
                            <p class="mb-1"><b><?= e($o['nama_pembeli']); ?></b></p>
                            <p class="mb-1">No. HP: <?= e($o['no_hp']); ?></p>
                            <p class="mb-1">
                                <?= ($o['metode_ambil'] === 'antar') ? 'Diantar ke:' : 'Diambil di tempat'; ?>
                                <?= ($o['metode_ambil'] === 'antar') ? e($o['alamat']) : ''; ?>
                            </p>
                            <p class="mb-1">Pembayaran: <?= e(labelBayar($o['metode_bayar'])); ?> <?= badgeBayarPesanan($o); ?></p>
                            <?php if (!empty($o['bukti_bayar'])) { ?>
                                <p class="mb-1">Bukti transfer:</p>
                                <a href="../assets/bukti/<?= rawurlencode($o['bukti_bayar']); ?>" target="_blank">
                                    <img src="../assets/bukti/<?= rawurlencode($o['bukti_bayar']); ?>"
                                        alt="Bukti transfer" class="img-fluid rounded border mb-2"
                                        style="max-height: 260px;">
                                </a>
                                <small class="text-muted d-block mb-2">
                                    Klik gambar untuk memperbesar. Cocokkan dengan mutasi rekening,
                                    lalu ubah Status Pembayaran menjadi Lunas.
                                </small>
                            <?php } elseif ($o['metode_bayar'] === 'transfer') { ?>
                                <p class="mb-1 text-danger">Bukti transfer belum ada.</p>
                            <?php } ?>
                            <?php if (!empty($o['catatan'])) { ?>
                                <p class="mb-0">Catatan: <?= e($o['catatan']); ?></p>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Ubah Status</h3>
                        </div>
                        <div class="card-body">
                            <p>Status saat ini: <?= badgeStatus($o['status']); ?></p>
                            <form method="post" action="./?page=ubah-status&id=<?= (int) $o['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Status Pesanan</label>
                                    <select name="tstatus" class="form-select">
                                        <?php foreach (['diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'] as $s) { ?>
                                            <option value="<?= $s; ?>" <?= ($o['status'] === $s) ? 'selected' : ''; ?>>
                                                <?= e(labelStatus($s)); ?>
                                            </option>
                                        <?php } ?>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Status Pembayaran</label>
                                    <select name="tbayar" class="form-select">
                                        <option value="belum_bayar" <?= ($o['status_bayar'] === 'belum_bayar') ? 'selected' : ''; ?>>Belum bayar</option>
                                        <option value="lunas" <?= ($o['status_bayar'] === 'lunas') ? 'selected' : ''; ?>>Lunas</option>
                                    </select>
                                </div>
                                <button type="submit" name="cubah" class="btn btn-success">Simpan</button>
                                <a href="./?page=pesanan" class="btn btn-secondary">Kembali</a>
                            </form>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Riwayat Status</h3>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <?php foreach ($riwayat as $r) { ?>
                                    <li><?= e(labelStatus($r['status'])); ?> <span class="text-muted">- <?= e($r['waktu']); ?></span></li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
