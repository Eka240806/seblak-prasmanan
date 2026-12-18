<?php
$dataPaket = $db->sql("SELECT * FROM paket WHERE aktif = 1 ORDER BY id");

// Menyiapkan isi dan harga tiap paket
$daftar = [];

foreach ($dataPaket as $pk) {

    $items = $db->sql("
        SELECT t.nama, t.harga, t.stok, pi.jumlah
        FROM paket_items pi
        JOIN toppings t ON t.id = pi.topping_id
        WHERE pi.paket_id = ?
    ", [$pk['id']]);

    $level = $db->get("level_pedas", ['level' => $pk['level_pedas']]);
    $kuah = $db->get("kuah", ['id' => $pk['kuah_id']]);

    // Harga paket dihitung dari harga topping, level pedas, dan kuah
    $harga = 0;
    $tersedia = true;

    foreach ($items as $i) {
        $harga += (int) $i['harga'] * (int) $i['jumlah'];
        if ((int) $i['stok'] < (int) $i['jumlah']) {
            $tersedia = false;
        }
    }

    $harga += (int) ($level['harga_tambahan'] ?? 0) + (int) ($kuah['harga_tambahan'] ?? 0);

    $daftar[] = [
        'paket'    => $pk,
        'items'    => $items,
        'level'    => $level,
        'kuah'     => $kuah,
        'harga'    => $harga,
        'tersedia' => $tersedia
    ];
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Paket Siap Pesan</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Beranda</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Paket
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
            <p class="text-muted">
                Malas memilih? Pilih paket, lalu ubah sesuka hati di Seblak Builder.
            </p>
            <div class="row">
                <?php foreach ($daftar as $d) { ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100">
                            <div class="card-header">
                                <h3 class="card-title"><?= e($d['paket']['nama']); ?></h3>
                            </div>
                            <div class="card-body">
                                <p class="text-muted"><?= e($d['paket']['deskripsi']); ?></p>
                                <ul>
                                    <?php foreach ($d['items'] as $i) { ?>
                                        <li><?= e($i['nama']); ?> x<?= (int) $i['jumlah']; ?></li>
                                    <?php } ?>
                                </ul>
                                <p class="mb-1">Pedas level <?= (int) $d['paket']['level_pedas']; ?></p>
                                <p class="mb-0">Kuah <?= e($d['kuah']['nama'] ?? '-'); ?></p>
                            </div>
                            <div class="card-footer d-flex justify-content-between align-items-center">
                                <span class="fw-bold fs-5"><?= rupiah($d['harga']); ?></span>
                                <?php if ($d['tersedia']) { ?>
                                    <a href="./?page=builder&paket=<?= (int) $d['paket']['id']; ?>" class="btn btn-danger">
                                        Pesan Paket
                                    </a>
                                <?php } else { ?>
                                    <span class="badge text-bg-secondary">Stok habis</span>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <?php if (empty($daftar)) { ?>
                    <div class="col-12 text-muted">Belum ada paket.</div>
                <?php } ?>
            </div>
        </div>
    </div>
</main>
