<?php
// Mengambil data menu dari database
$dataKategori = $db->sql("SELECT * FROM kategori ORDER BY urutan");
$dataTopping = $db->sql("SELECT * FROM toppings WHERE aktif = 1 ORDER BY nama");
$dataLevel = $db->sql("SELECT * FROM level_pedas ORDER BY level");
$dataKuah = $db->sql("SELECT * FROM kuah WHERE aktif = 1 ORDER BY id");

// Peta topping berdasarkan ID, dan tipe pilihan tiap kategori (satu / banyak)
$peta = [];
foreach ($dataTopping as $t) {
    $peta[(int) $t['id']] = $t;
}

$tipeKategori = [];
foreach ($dataKategori as $k) {
    $tipeKategori[(int) $k['id']] = $k['tipe_pilihan'];
}

// Pilihan awal (kosong, atau terisi dari paket yang dipilih)
$pilihItem = [];
$pilihLevel = 1;
$pilihKuah = !empty($dataKuah) ? (int) $dataKuah[0]['id'] : 0;
$pilihCatatan = '';

$idPaket = isset($_GET['paket']) ? (int) $_GET['paket'] : 0;

if ($idPaket > 0) {

    $paket = $db->get("paket", ['id' => $idPaket, 'aktif' => 1]);

    if ($paket) {

        $pilihLevel = (int) $paket['level_pedas'];
        $pilihKuah = (int) $paket['kuah_id'];

        foreach ($db->getWhere("paket_items", ['paket_id' => $idPaket]) as $pi) {
            $pilihItem[(int) $pi['topping_id']] = (int) $pi['jumlah'];
        }
    }
}

$pesanError = '';

if (isset($_POST['csimpan'])) {

    $tdasar = (int) ($_POST['tdasar'] ?? 0);
    $ttopping = (array) ($_POST['ttopping'] ?? []);
    $tjumlah = (array) ($_POST['tjumlah'] ?? []);
    $tlevel = (int) ($_POST['tlevel'] ?? -1);
    $tkuah = (int) ($_POST['tkuah'] ?? 0);
    $tcatatan = trim($_POST['tcatatan'] ?? '');

    $items = [];

    // 1. Dasar seblak (wajib, pilih satu)
    if (
        isset($peta[$tdasar]) &&
        ($tipeKategori[(int) $peta[$tdasar]['kategori_id']] ?? '') === 'satu'
    ) {
        $items[$tdasar] = 1;
    } else {
        $pesanError = "Pilih dasar seblak terlebih dahulu.";
    }

    // 2. Topping tambahan (boleh banyak, jumlah 1-9)
    foreach ($ttopping as $idTopping) {

        $idTopping = (int) $idTopping;

        if (
            !isset($peta[$idTopping]) ||
            ($tipeKategori[(int) $peta[$idTopping]['kategori_id']] ?? '') === 'satu'
        ) {
            continue;
        }

        $jumlah = (int) ($tjumlah[$idTopping] ?? 1);
        $jumlah = max(1, min(9, $jumlah));

        $items[$idTopping] = $jumlah;
    }

    // 3. Stok harus cukup
    if (empty($pesanError)) {
        foreach ($items as $idTopping => $jumlah) {
            if ($jumlah > (int) $peta[$idTopping]['stok']) {
                $pesanError = "Stok " . $peta[$idTopping]['nama']
                    . " hanya tersisa " . (int) $peta[$idTopping]['stok'] . ".";
                break;
            }
        }
    }

    // 4. Level pedas dan kuah harus valid
    if (empty($pesanError)) {

        $levelValid = array_map('intval', array_column($dataLevel, 'level'));
        $kuahValid = array_map('intval', array_column($dataKuah, 'id'));

        if (!in_array($tlevel, $levelValid, true)) {
            $pesanError = "Pilih level pedas.";
        } elseif (!in_array($tkuah, $kuahValid, true)) {
            $pesanError = "Pilih jenis kuah.";
        }
    }

    if (empty($pesanError)) {

        $_SESSION['keranjang'][] = [
            'items'   => $items,
            'level'   => $tlevel,
            'kuah_id' => $tkuah,
            'catatan' => $tcatatan
        ];

        echo "<script>
            window.location.assign('./?page=keranjang&pesan=tambah');
        </script>";

        exit;
    }

    // Jika gagal, pilihan pembeli tetap ditampilkan
    $pilihItem = $items;
    $pilihLevel = $tlevel;
    $pilihKuah = $tkuah;
    $pilihCatatan = $tcatatan;
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Seblak Builder</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Beranda</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Racik Seblak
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

            <form action="" method="post">
                <div class="row">

                    <!-- Kiri: pilihan dasar dan topping -->
                    <div class="col-lg-8">
                        <?php foreach ($dataKategori as $k) { ?>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <?= e($k['nama']); ?>
                                        <small class="text-muted">
                                            (<?= ($k['tipe_pilihan'] === 'satu') ? 'pilih satu' : 'boleh lebih dari satu'; ?>)
                                        </small>
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <?php
                                        foreach ($dataTopping as $t) {

                                            if ((int) $t['kategori_id'] !== (int) $k['id']) {
                                                continue;
                                            }

                                            $idT = (int) $t['id'];
                                            $habis = ((int) $t['stok'] <= 0);
                                            $terpilih = isset($pilihItem[$idT]);
                                        ?>
                                            <div class="col-md-6 mb-3">
                                                <div class="d-flex align-items-center border rounded p-2 <?= $habis ? 'opacity-50' : ''; ?>">

                                                    <?php if ($k['tipe_pilihan'] === 'satu') { ?>
                                                        <input class="form-check-input me-2" type="radio"
                                                            name="tdasar" id="topping<?= $idT; ?>"
                                                            value="<?= $idT; ?>"
                                                            data-harga="<?= (int) $t['harga']; ?>"
                                                            <?= $terpilih ? 'checked' : ''; ?>
                                                            <?= $habis ? 'disabled' : ''; ?>>
                                                    <?php } else { ?>
                                                        <input class="form-check-input me-2 cek-topping" type="checkbox"
                                                            name="ttopping[]" id="topping<?= $idT; ?>"
                                                            value="<?= $idT; ?>"
                                                            data-harga="<?= (int) $t['harga']; ?>"
                                                            <?= $terpilih ? 'checked' : ''; ?>
                                                            <?= $habis ? 'disabled' : ''; ?>>
                                                    <?php } ?>

                                                    <?php if (!empty($t['gambar'])) { ?>
                                                        <img src="./assets/img2/<?= rawurlencode($t['gambar']); ?>"
                                                            alt="<?= e($t['nama']); ?>"
                                                            style="width: 44px; height: 44px; object-fit: cover; border-radius: 6px;"
                                                            class="me-2">
                                                    <?php } ?>

                                                    <label class="flex-grow-1" for="topping<?= $idT; ?>">
                                                        <span class="fw-semibold"><?= e($t['nama']); ?></span><br>
                                                        <small class="text-muted"><?= rupiah($t['harga']); ?></small>
                                                        <?php if ($habis) { ?>
                                                            <span class="badge text-bg-secondary">Habis</span>
                                                        <?php } ?>
                                                    </label>

                                                    <?php if ($k['tipe_pilihan'] !== 'satu') { ?>
                                                        <input type="number" class="form-control form-control-sm"
                                                            style="width: 64px;"
                                                            name="tjumlah[<?= $idT; ?>]" id="jumlah<?= $idT; ?>"
                                                            min="1" max="<?= max(1, min(9, (int) $t['stok'])); ?>"
                                                            value="<?= (int) ($pilihItem[$idT] ?? 1); ?>"
                                                            title="Jumlah">
                                                    <?php } ?>
                                                </div>
                                            </div>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <!-- Kanan: pedas, kuah, catatan, dan total -->
                    <div class="col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Level Pedas</h3>
                            </div>
                            <div class="card-body">
                                <?php foreach ($dataLevel as $lv) { ?>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tlevel"
                                            id="level<?= (int) $lv['level']; ?>"
                                            value="<?= (int) $lv['level']; ?>"
                                            data-harga="<?= (int) $lv['harga_tambahan']; ?>"
                                            <?= ((int) $lv['level'] === (int) $pilihLevel) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="level<?= (int) $lv['level']; ?>">
                                            <?= (int) $lv['level']; ?>
                                        </label>
                                    </div>
                                <?php } ?>
                                <br><small class="text-muted">0 = tidak pedas, 5 = paling pedas</small>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Jenis Kuah</h3>
                            </div>
                            <div class="card-body">
                                <?php foreach ($dataKuah as $ku) { ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="tkuah"
                                            id="kuah<?= (int) $ku['id']; ?>"
                                            value="<?= (int) $ku['id']; ?>"
                                            data-harga="<?= (int) $ku['harga_tambahan']; ?>"
                                            <?= ((int) $ku['id'] === (int) $pilihKuah) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="kuah<?= (int) $ku['id']; ?>">
                                            <?= e($ku['nama']); ?>
                                            <?php if ((int) $ku['harga_tambahan'] > 0) { ?>
                                                <small class="text-muted">(+<?= rupiah($ku['harga_tambahan']); ?>)</small>
                                            <?php } ?>
                                        </label>
                                    </div>
                                <?php } ?>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Catatan</h3>
                            </div>
                            <div class="card-body">
                                <textarea name="tcatatan" class="form-control" rows="2"
                                    placeholder="Contoh: jangan terlalu asin"><?= e($pilihCatatan); ?></textarea>
                            </div>
                        </div>

                        <div class="card border-danger">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>Total sementara</span>
                                    <span class="fs-4 fw-bold" id="total">Rp 0</span>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" name="csimpan" class="btn btn-danger">
                                        <i class="bi bi-cart-plus"></i> Tambah ke Keranjang
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <script>
            // Menghitung total harga secara langsung saat pilihan berubah
            function hitung() {
                var total = 0;

                // Dasar seblak
                var dasar = document.querySelector('input[name=tdasar]:checked');
                if (dasar) {
                    total += parseInt(dasar.dataset.harga);
                }

                // Topping tambahan x jumlah
                document.querySelectorAll('.cek-topping').forEach(function (cek) {
                    var jumlah = document.getElementById('jumlah' + cek.value);
                    jumlah.disabled = !cek.checked;

                    if (cek.checked) {
                        total += parseInt(cek.dataset.harga) * Math.max(1, parseInt(jumlah.value) || 1);
                    }
                });

                // Level pedas dan kuah (jika ada harga tambahan)
                ['tlevel', 'tkuah'].forEach(function (nama) {
                    var pilihan = document.querySelector('input[name=' + nama + ']:checked');
                    if (pilihan) {
                        total += parseInt(pilihan.dataset.harga);
                    }
                });

                document.getElementById('total').textContent = 'Rp ' + total.toLocaleString('id-ID');
            }

            document.addEventListener('change', hitung);
            document.addEventListener('input', hitung);
            hitung();
            </script>
        </div>
    </div>
</main>
