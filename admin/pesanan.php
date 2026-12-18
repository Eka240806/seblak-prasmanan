<?php
require_once __DIR__ . '/auth.php';
// Mengambil kata kunci pencarian dan filter status
$tcari = trim($_POST['tcari'] ?? '');
$status = $_GET['status'] ?? '';
// Mengambil pesan dari URL
$pesan = $_GET['pesan'] ?? '';

$daftarStatus = ['diterima', 'dimasak', 'siap', 'selesai', 'dibatalkan'];

$sql = "SELECT * FROM orders WHERE 1=1";
$param = [];

if ($tcari !== '') {
    $sql .= " AND (kode_pesanan LIKE ? OR nama_pembeli LIKE ?)";
    $param[] = "%" . $tcari . "%";
    $param[] = "%" . $tcari . "%";
}

if (in_array($status, $daftarStatus)) {
    $sql .= " AND status = ?";
    $param[] = $status;
}

$sql .= " ORDER BY id DESC";

$data = $db->sql($sql, $param);
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Pesanan Masuk</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Pesanan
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
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Data Pesanan</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($pesan === 'sukses') { ?>
                                <div class="alert alert-success">
                                    Status pesanan berhasil diperbarui.
                                </div>
                            <?php } ?>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a href="./?page=pesanan" class="btn btn-outline-secondary <?= ($status === '') ? 'active' : ''; ?>">Semua</a>
                                <?php foreach ($daftarStatus as $s) { ?>
                                    <a href="./?page=pesanan&status=<?= $s; ?>"
                                       class="btn btn-outline-secondary <?= ($status === $s) ? 'active' : ''; ?>">
                                        <?= e(labelStatus($s)); ?>
                                    </a>
                                <?php } ?>

                                <form method="post" action="./?page=pesanan<?= ($status !== '') ? '&status=' . e($status) : ''; ?>" class="d-flex gap-2 ms-auto">
                                    <input type="text" name="tcari" class="form-control" style="width: 220px;"
                                        placeholder="Cari kode / nama pembeli"
                                        value="<?= e($tcari); ?>">
                                    <button type="submit" name="ccari" class="btn btn-secondary">
                                        <i class="bi bi-search"></i> Cari
                                    </button>
                                </form>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-bordered">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Kode</th>
                                            <th>Pembeli</th>
                                            <th>Ambil/Antar</th>
                                            <th>Total</th>
                                            <th>Pembayaran</th>
                                            <th>Status</th>
                                            <th>Waktu</th>
                                            <th>Opsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $n = 0;
                                        foreach ($data as $d) {
                                            $n++;
                                        ?>
                                            <tr>
                                                <td><?= $n; ?></td>
                                                <td><?= e($d['kode_pesanan']); ?></td>
                                                <td>
                                                    <?= e($d['nama_pembeli']); ?><br>
                                                    <small class="text-muted"><?= e($d['no_hp']); ?></small>
                                                </td>
                                                <td><?= ($d['metode_ambil'] === 'antar') ? 'Antar' : 'Ambil'; ?></td>
                                                <td><?= rupiah($d['total']); ?></td>
                                                <td>
                                                    <?= e(labelBayar($d['metode_bayar'])); ?><br>
                                                    <?= badgeBayarPesanan($d); ?>
                                                </td>
                                                <td><?= badgeStatus($d['status']); ?></td>
                                                <td><?= e($d['created_at']); ?></td>
                                                <td>
                                                    <a href="./?page=detail-pesanan&id=<?= (int) $d['id']; ?>"
                                                       class="btn btn-primary btn-sm">
                                                        <i class="bi bi-eye"></i> Detail
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php } ?>

                                        <?php if ($n === 0) { ?>
                                            <tr>
                                                <td colspan="9" class="text-center text-muted">
                                                    Tidak ada pesanan.
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
