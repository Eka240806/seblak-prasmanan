<?php
$pesan = $_GET['pesan'] ?? '';

$cek = periksaKeranjang($db, $_SESSION['keranjang']);
?>
<script>
function konfirmasi(no) {
    if (confirm("Hapus seblak ini dari keranjang?")) {
        window.location.href = "./?page=hapus-keranjang&no=" + no;
    }
}
</script>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Keranjang</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Beranda</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Keranjang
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
            <?php if ($pesan === 'tambah') { ?>
                <div class="alert alert-success">Seblak berhasil ditambahkan ke keranjang.</div>
            <?php } ?>

            <?php foreach ($cek['masalah'] as $m) { ?>
                <div class="alert alert-warning"><?= e($m); ?></div>
            <?php } ?>

            <?php if (empty($_SESSION['keranjang'])) { ?>
                <div class="card">
                    <div class="card-body text-center">
                        <p class="text-muted">Keranjang masih kosong.</p>
                        <a href="./?page=builder" class="btn btn-danger">Racik Seblakmu</a>
                    </div>
                </div>
            <?php } else { ?>

                <?php foreach ($cek['rincian'] as $no => $h) { ?>
                    <div class="card">
                        <div class="card-header d-flex justify-content-between">
                            <h3 class="card-title">Seblak #<?= $no + 1; ?></h3>
                            <button type="button" onclick="konfirmasi(<?= (int) $no; ?>)" class="btn btn-danger btn-sm">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm mb-2">
                                <?php foreach ($h['baris'] as $b) { ?>
                                    <tr>
                                        <td><?= e($b['nama']); ?></td>
                                        <td class="text-end"><?= (int) $b['jumlah']; ?> x <?= rupiah($b['harga']); ?></td>
                                    </tr>
                                <?php } ?>
                                <tr>
                                    <td>Pedas level <?= (int) $_SESSION['keranjang'][$no]['level']; ?></td>
                                    <td class="text-end"><?= rupiah($h['harga_level']); ?></td>
                                </tr>
                                <tr>
                                    <td>Kuah <?= e($h['nama_kuah']); ?></td>
                                    <td class="text-end"><?= rupiah($h['harga_kuah']); ?></td>
                                </tr>
                                <tr class="fw-bold">
                                    <td>Subtotal</td>
                                    <td class="text-end"><?= rupiah($h['subtotal']); ?></td>
                                </tr>
                            </table>
                            <?php if (!empty($_SESSION['keranjang'][$no]['catatan'])) { ?>
                                <small class="text-muted">Catatan: <?= e($_SESSION['keranjang'][$no]['catatan']); ?></small>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>

                <div class="card">
                    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="text-muted">Total belanja</span><br>
                            <span class="fs-4 fw-bold"><?= rupiah($cek['total']); ?></span>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="./?page=builder" class="btn btn-outline-secondary">
                                <i class="bi bi-plus-circle"></i> Tambah Seblak Lain
                            </a>
                            <?php if (empty($cek['masalah'])) { ?>
                                <a href="./?page=checkout" class="btn btn-danger">
                                    Lanjut ke Checkout <i class="bi bi-arrow-right"></i>
                                </a>
                            <?php } else { ?>
                                <button type="button" class="btn btn-danger" disabled>Perbaiki keranjang dulu</button>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>
</main>
