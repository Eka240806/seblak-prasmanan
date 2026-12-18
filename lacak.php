<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesan = $_GET['pesan'] ?? '';
$pesanError = '';

if (!isset($_SESSION['pesanan_saya']) || !is_array($_SESSION['pesanan_saya'])) {
    $_SESSION['pesanan_saya'] = [];
}

// Mencari pesanan dengan kode pesanan dan No. HP yang dipakai saat memesan
if (isset($_POST['ccari'])) {

    $tkode = strtoupper(trim($_POST['tkode'] ?? ''));
    $thp = trim($_POST['thp'] ?? '');

    $ketemu = $db->get("orders", ['kode_pesanan' => $tkode, 'no_hp' => $thp]);

    if ($ketemu) {

        $_SESSION['pesanan_saya'][] = (int) $ketemu['id'];

        echo "<script>
            window.location.assign('./?page=lacak&id=" . (int) $ketemu['id'] . "');
        </script>";

        exit;

    } else {
        $pesanError = "Pesanan tidak ditemukan. Periksa kode pesanan dan No. HP Anda.";
    }
}

$idSaya = array_values(array_unique(array_map('intval', $_SESSION['pesanan_saya'])));

// Pesanan hanya bisa dibuka jika dipesan dari browser ini atau dicari dengan kode + No. HP
$o = false;

if ($id > 0) {
    if (in_array($id, $idSaya, true)) {
        $o = $db->get("orders", ['id' => $id]);
    }

    if (!$o) {
        $pesanError = "Pesanan tidak ditemukan.";
    }
}

// Daftar pesanan di browser ini
$daftarSaya = [];

if (!$o && !empty($idSaya)) {
    $tanda = implode(',', array_fill(0, count($idSaya), '?'));
    $daftarSaya = $db->sql("SELECT * FROM orders WHERE id IN ($tanda) ORDER BY id DESC", $idSaya);
}

if ($o) {

    // Waktu setiap tahap (dicatat otomatis oleh trigger di database)
    $waktu = [];
    foreach ($db->sql("SELECT status, waktu FROM riwayat_status WHERE order_id = ? ORDER BY id", [$id]) as $r) {
        $waktu[$r['status']] = $r['waktu'];
    }

    $tahap = [
        'diterima' => 'Pesanan diterima',
        'dimasak'  => 'Sedang dimasak',
        'siap'     => ($o['metode_ambil'] === 'antar') ? 'Siap diantar' : 'Siap diambil',
        'selesai'  => 'Selesai'
    ];

    $mangkuk = $db->sql("
        SELECT os.*, k.nama AS nama_kuah
        FROM order_seblak os
        JOIN kuah k ON k.id = os.kuah_id
        WHERE os.order_id = ?
        ORDER BY os.id
    ", [$id]);

}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3"><?= $o ? "Lacak Pesanan " . e($o["kode_pesanan"]) : "Lacak Pesanan"; ?></h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Beranda</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Lacak Pesanan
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
            <?php if (!empty($pesanError)) { ?>
                <div class="alert alert-danger"><?= e($pesanError); ?></div>
            <?php } ?>

            <?php if ($o) { ?>

                <?php if ($pesan === 'sukses') { ?>
                    <div class="alert alert-success">
                        Pesanan berhasil dibuat. Catat kode pesanan Anda: <b><?= e($o['kode_pesanan']); ?></b>.
                        Kedai akan segera memprosesnya.
                    </div>
                <?php } ?>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Status Pesanan</h3>
                            </div>
                            <div class="card-body">
                                <?php if ($o['status'] === 'dibatalkan') { ?>
                                    <div class="alert alert-danger mb-0">
                                        Pesanan ini dibatalkan.
                                    </div>
                                <?php } else { ?>
                                    <?php foreach ($tahap as $kode => $nama) { ?>
                                        <?php $sudah = isset($waktu[$kode]); ?>
                                        <div class="d-flex align-items-center mb-3">
                                            <i class="bi <?= $sudah ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted'; ?> fs-3 me-3"></i>
                                            <div>
                                                <div class="fw-semibold <?= $sudah ? '' : 'text-muted'; ?>"><?= e($nama); ?></div>
                                                <small class="text-muted"><?= $sudah ? e($waktu[$kode]) : 'Menunggu'; ?></small>
                                            </div>
                                        </div>
                                    <?php } ?>
                                <?php } ?>
                                <p class="mb-0">Pembayaran: <?= badgeBayarPesanan($o); ?> (<?= e(labelBayar($o['metode_bayar'])); ?>)</p>
                            </div>
                            <div class="card-footer">
                                <a href="./?page=lacak" class="btn btn-secondary">Kembali</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Isi Pesanan <?= e($o['kode_pesanan']); ?></h3>
                            </div>
                            <div class="card-body">
                                <?php $no = 0; foreach ($mangkuk as $m) { $no++; ?>
                                    <p class="fw-bold mb-1">Seblak #<?= $no; ?></p>
                                    <table class="table table-sm">
                                        <?php foreach ($db->getWhere("order_items", ['order_seblak_id' => $m['id']]) as $i) { ?>
                                            <tr>
                                                <td><?= e($i['nama_topping']); ?></td>
                                                <td class="text-end"><?= (int) $i['jumlah']; ?> x <?= rupiah($i['harga_satuan']); ?></td>
                                            </tr>
                                        <?php } ?>
                                        <tr>
                                            <td>Pedas level <?= (int) $m['level_pedas']; ?>, kuah <?= e($m['nama_kuah']); ?></td>
                                            <td class="text-end"><?= rupiah($m['harga_level'] + $m['harga_kuah']); ?></td>
                                        </tr>
                                        <tr class="fw-bold">
                                            <td>Subtotal</td>
                                            <td class="text-end"><?= rupiah($m['subtotal']); ?></td>
                                        </tr>
                                    </table>
                                <?php } ?>

                                <table class="table table-sm mb-0">
                                    <tr><td>Ongkir</td><td class="text-end"><?= rupiah($o['ongkir']); ?></td></tr>
                                    <tr class="fw-bold fs-5"><td>Total</td><td class="text-end"><?= rupiah($o['total']); ?></td></tr>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (in_array($o['status'], ['diterima', 'dimasak', 'siap'])) { ?>
                    <script>
                    // Halaman dimuat ulang otomatis agar status selalu terbaru
                    setTimeout(function () { window.location.reload(); }, 30000);
                    </script>
                <?php } ?>

            <?php } else { ?>

                <div class="row">
                    <div class="col-lg-5">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Cari Pesanan</h3>
                            </div>
                            <div class="card-body">
                                <p class="text-muted">
                                    Masukkan kode pesanan (contoh: SB-0001) dan No. HP yang dipakai saat memesan.
                                </p>
                                <form action="./?page=lacak" method="post">
                                    <div class="mb-3">
                                        <label class="form-label">Kode Pesanan</label>
                                        <input type="text" name="tkode" class="form-control" placeholder="SB-0001" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">No. HP</label>
                                        <input type="text" name="thp" class="form-control" required>
                                    </div>
                                    <button type="submit" name="ccari" class="btn btn-danger">
                                        <i class="bi bi-search"></i> Lacak
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Pesanan dari Perangkat Ini</h3>
                            </div>
                            <div class="card-body table-responsive">
                                <table class="table table-striped table-hover table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Waktu</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Opsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($daftarSaya as $d) { ?>
                                            <tr>
                                                <td><?= e($d['kode_pesanan']); ?></td>
                                                <td><?= e($d['created_at']); ?></td>
                                                <td><?= rupiah($d['total']); ?></td>
                                                <td><?= badgeStatus($d['status']); ?></td>
                                                <td>
                                                    <a href="./?page=lacak&id=<?= (int) $d['id']; ?>" class="btn btn-primary btn-sm">
                                                        <i class="bi bi-geo-alt"></i> Lacak
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php } ?>

                                        <?php if (empty($daftarSaya)) { ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">
                                                    Belum ada pesanan dari perangkat ini.
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            <?php } ?>
        </div>
    </div>
</main>
