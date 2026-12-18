<?php
require_once __DIR__ . '/auth.php';
// Laporan penjualan per hari (30 hari terakhir yang ada transaksi)
$harian = $db->sql("SELECT * FROM v_laporan_harian ORDER BY tanggal DESC LIMIT 30");

// Topping terlaris
$terlaris = $db->sql("SELECT * FROM v_topping_terlaris LIMIT 10");

// Total keseluruhan
$jumlahPesanan = 0;
$jumlahPenjualan = 0;

foreach ($harian as $h) {
    $jumlahPesanan += (int) $h['jumlah_pesanan'];
    $jumlahPenjualan += (int) $h['total_penjualan'];
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Laporan Penjualan</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Laporan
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
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Penjualan Harian</h3>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Tanggal</th>
                                        <th>Jumlah Pesanan</th>
                                        <th>Total Penjualan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $n = 0;
                                    foreach ($harian as $h) {
                                        $n++;
                                    ?>
                                        <tr>
                                            <td><?= $n; ?></td>
                                            <td><?= e($h['tanggal']); ?></td>
                                            <td><?= (int) $h['jumlah_pesanan']; ?></td>
                                            <td><?= rupiah($h['total_penjualan']); ?></td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($n === 0) { ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">Belum ada data penjualan.</td>
                                        </tr>
                                    <?php } else { ?>
                                        <tr class="fw-bold">
                                            <td colspan="2">Jumlah</td>
                                            <td><?= $jumlahPesanan; ?></td>
                                            <td><?= rupiah($jumlahPenjualan); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                            <small class="text-muted">Pesanan yang dibatalkan tidak dihitung.</small>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Topping Terlaris</h3>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-striped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Topping</th>
                                        <th>Terjual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $n = 0;
                                    foreach ($terlaris as $t) {
                                        $n++;
                                    ?>
                                        <tr>
                                            <td><?= $n; ?></td>
                                            <td><?= e($t['nama_topping']); ?></td>
                                            <td><?= (int) $t['total_terjual']; ?></td>
                                        </tr>
                                    <?php } ?>

                                    <?php if ($n === 0) { ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted">Belum ada data.</td>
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
</main>
