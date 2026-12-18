<?php
require_once __DIR__ . '/auth.php';
// Tanggal hari ini
$hariIni = date("Y-m-d");

// Ringkasan pesanan hari ini (pesanan yang dibatalkan tidak dihitung)
$ringkas = $db->sql("
    SELECT COUNT(*) AS jumlah, COALESCE(SUM(total), 0) AS omzet
    FROM orders
    WHERE DATE(created_at) = ? AND status <> 'dibatalkan'
", [$hariIni])[0];

// Jumlah pesanan menurut status
$totalBaru  = $db->countWhere("orders", ['status' => 'diterima']);
$totalMasak = $db->countWhere("orders", ['status' => 'dimasak']);

// 5 pesanan terbaru
$pesananTerbaru = $db->sql("SELECT * FROM orders ORDER BY id DESC LIMIT 5");

// 5 topping terlaris
$terlaris = $db->sql("SELECT * FROM v_topping_terlaris LIMIT 5");

// Topping yang stoknya hampir habis
$stokMenipis = $db->sql("
    SELECT nama, stok FROM toppings
    WHERE aktif = 1 AND stok <= 10
    ORDER BY stok ASC LIMIT 5
");
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Dashboard Admin</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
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
            <!-- Informasi Total -->
            <div class="row">
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-primary">
                        <div class="inner">
                            <h3><?= (int) $ringkas['jumlah']; ?></h3>
                            <p>Pesanan Hari Ini</p>
                        </div>
                        <div class="icon"><i class="bi bi-receipt"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?= rupiah($ringkas['omzet']); ?></h3>
                            <p>Penjualan Hari Ini</p>
                        </div>
                        <div class="icon"><i class="bi bi-cash-stack"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-secondary">
                        <div class="inner">
                            <h3><?= $totalBaru; ?></h3>
                            <p>Menunggu Diproses</p>
                        </div>
                        <div class="icon"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?= $totalMasak; ?></h3>
                            <p>Sedang Dimasak</p>
                        </div>
                        <div class="icon"><i class="bi bi-fire"></i></div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Pesanan terbaru -->
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Pesanan Terbaru</h3>
                        </div>
                        <div class="card-body table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Pembeli</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($pesananTerbaru)) { ?>
                                        <?php foreach ($pesananTerbaru as $d) { ?>
                                            <tr>
                                                <td>
                                                    <a href="./?page=detail-pesanan&id=<?= (int) $d['id']; ?>">
                                                        <?= e($d['kode_pesanan']); ?>
                                                    </a>
                                                </td>
                                                <td><?= e($d['nama_pembeli']); ?></td>
                                                <td><?= rupiah($d['total']); ?></td>
                                                <td><?= badgeStatus($d['status']); ?></td>
                                            </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">
                                                Belum ada pesanan.
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Topping terlaris dan stok menipis -->
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Topping Terlaris</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($terlaris)) { ?>
                                <ol class="mb-0">
                                    <?php foreach ($terlaris as $t) { ?>
                                        <li>
                                            <?= e($t['nama_topping']); ?>
                                            <span class="text-muted">
                                                (<?= (int) $t['total_terjual']; ?> porsi)
                                            </span>
                                        </li>
                                    <?php } ?>
                                </ol>
                            <?php } else { ?>
                                <span class="text-muted">Belum ada data penjualan.</span>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Stok Hampir Habis</h3>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($stokMenipis)) { ?>
                                <ul class="mb-0">
                                    <?php foreach ($stokMenipis as $s) { ?>
                                        <li>
                                            <?= e($s['nama']); ?> -
                                            <span class="text-danger fw-bold">
                                                sisa <?= (int) $s['stok']; ?>
                                            </span>
                                        </li>
                                    <?php } ?>
                                </ul>
                            <?php } else { ?>
                                <span class="text-muted">Semua stok aman.</span>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
