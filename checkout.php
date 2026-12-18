<?php
// Keranjang kosong tidak bisa checkout
if (empty($_SESSION['keranjang'])) {
    echo "<script>
        window.location.href = './?page=keranjang';
    </script>";
    exit;
}

$cek = periksaKeranjang($db, $_SESSION['keranjang']);

$ongkirFlat = (int) ($pengaturan['ongkir_flat'] ?? 0);

// Data rekening kedai (diatur admin di menu Pengaturan)
$namaBank = $pengaturan['nama_bank'] ?? '-';
$noRekening = $pengaturan['no_rekening'] ?? '-';
$atasNama = $pengaturan['atas_nama'] ?? '-';

// Isi awal form
// Mengisi otomatis dengan data pesanan sebelumnya (jika ada)
$tnama = $_SESSION['nama_terakhir'] ?? '';
$thp = $_SESSION['hp_terakhir'] ?? '';
$tmetode = 'ambil';
$talamat = '';
$tbayar = 'cod';
$tcatatan = '';

$pesanError = '';

if (isset($_POST['csimpan'])) {

    $tnama = trim($_POST['tnama'] ?? '');
    $thp = trim($_POST['thp'] ?? '');
    $tmetode = ($_POST['tmetode'] ?? 'ambil') === 'antar' ? 'antar' : 'ambil';
    $talamat = trim($_POST['talamat'] ?? '');
    $tbayar = $_POST['tbayar'] ?? 'cod';
    $tcatatan = trim($_POST['tcatatan'] ?? '');

    if (!in_array($tbayar, ['transfer', 'cod'])) {
        $tbayar = 'cod';
    }

    $ongkir = ($tmetode === 'antar') ? $ongkirFlat : 0;

    // Jika memilih transfer, bukti transfer wajib diunggah sebelum pesanan dikirim
    $errBukti = '';
    $ekstBukti = '';

    if ($tbayar === 'transfer') {

        if (!isset($_FILES['bukti']) || $_FILES['bukti']['error'] === UPLOAD_ERR_NO_FILE) {
            $errBukti = "Unggah bukti transfer terlebih dahulu.";
        } elseif ($_FILES['bukti']['error'] !== UPLOAD_ERR_OK) {
            $errBukti = "Bukti transfer gagal diunggah.";
        } elseif ($_FILES['bukti']['size'] > 2 * 1024 * 1024) {
            $errBukti = "Ukuran bukti transfer maksimal 2 MB.";
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['bukti']['tmp_name']);

            $formatBukti = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatBukti[$mime])) {
                $errBukti = "Bukti transfer harus berupa gambar JPG, PNG, atau WEBP.";
            } else {
                $ekstBukti = $formatBukti[$mime];
            }
        }
    }

    // Dapur dibatasi jumlah pesanan per jam
    $maks = (int) ($pengaturan['maks_pesanan_per_jam'] ?? 0);
    $pesananJamIni = 0;

    if ($maks > 0) {
        $pesananJamIni = (int) $db->sql("
            SELECT COUNT(*) AS n FROM orders
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            AND status <> 'dibatalkan'
        ")[0]['n'];
    }

    if ($tnama === '') {
        $pesanError = "Nama wajib diisi.";
    } elseif (!preg_match('/^[0-9+]{8,15}$/', $thp)) {
        $pesanError = "No. HP harus berupa angka (8-15 digit).";
    } elseif ($tmetode === 'antar' && $talamat === '') {
        $pesanError = "Alamat pengantaran wajib diisi.";
    } elseif ($errBukti !== '') {
        $pesanError = $errBukti;
    } elseif (!empty($cek['masalah'])) {
        $pesanError = "Periksa kembali keranjang Anda.";
    } elseif ($maks > 0 && $pesananJamIni >= $maks) {
        $pesanError = "Dapur sedang penuh. Silakan pesan lagi beberapa saat lagi.";
    } else {

        $namaBukti = null;
        $folderBukti = __DIR__ . '/assets/bukti/';

        // Semua data pesanan disimpan dalam satu transaksi
        $db->mulai();

        try {

            $subtotal = $cek['total'];

            // Simpan file bukti transfer (jika memilih transfer)
            if ($tbayar === 'transfer') {

                if (!is_dir($folderBukti)) {
                    mkdir($folderBukti, 0777, true);
                }

                $namaBukti = 'bukti_' . bin2hex(random_bytes(8)) . '.' . $ekstBukti;

                if (!move_uploaded_file($_FILES['bukti']['tmp_name'], $folderBukti . $namaBukti)) {
                    $namaBukti = null;
                    throw new Exception("Bukti transfer gagal disimpan.");
                }
            }

            // Kode sementara, nanti diganti menjadi SB-0001 dst. setelah ID diketahui
            $ok = $db->insert("orders", [
                'kode_pesanan' => 'TMP' . bin2hex(random_bytes(6)),
                'user_id'      => null,   // pelanggan memesan tanpa akun
                'nama_pembeli' => $tnama,
                'no_hp'        => $thp,
                'metode_ambil' => $tmetode,
                'alamat'       => ($tmetode === 'antar') ? $talamat : null,
                'metode_bayar' => $tbayar,
                'status_bayar' => 'belum_bayar',
                'bukti_bayar'  => $namaBukti,
                'status'       => 'diterima',
                'subtotal'     => $subtotal,
                'ongkir'       => $ongkir,
                'total'        => $subtotal + $ongkir,
                'catatan'      => ($tcatatan === '') ? null : $tcatatan
            ]);

            if (!$ok) {
                throw new Exception("Pesanan gagal disimpan.");
            }

            $idOrder = $db->lastId();
            $kode = 'SB-' . str_pad($idOrder, 4, '0', STR_PAD_LEFT);

            $db->save("orders", ['kode_pesanan' => $kode], ['id' => $idOrder]);

            // Simpan tiap mangkuk seblak beserta topping-nya
            foreach ($_SESSION['keranjang'] as $no => $m) {

                $h = $cek['rincian'][$no];

                $ok = $db->insert("order_seblak", [
                    'order_id'    => $idOrder,
                    'level_pedas' => (int) $m['level'],
                    'kuah_id'     => (int) $m['kuah_id'],
                    'harga_level' => $h['harga_level'],
                    'harga_kuah'  => $h['harga_kuah'],
                    'subtotal'    => $h['subtotal'],
                    'catatan'     => ($m['catatan'] === '') ? null : $m['catatan']
                ]);

                if (!$ok) {
                    throw new Exception("Data seblak gagal disimpan.");
                }

                $idSeblak = $db->lastId();

                foreach ($h['baris'] as $b) {

                    // Nama dan harga disalin agar riwayat tidak berubah saat menu diubah.
                    // Stok topping berkurang otomatis lewat trigger di database.
                    $ok = $db->insert("order_items", [
                        'order_seblak_id' => $idSeblak,
                        'topping_id'      => $b['topping_id'],
                        'nama_topping'    => $b['nama'],
                        'harga_satuan'    => $b['harga'],
                        'jumlah'          => $b['jumlah']
                    ]);

                    if (!$ok) {
                        throw new Exception("Data topping gagal disimpan.");
                    }
                }
            }

            $db->selesai();

            // Keranjang dikosongkan setelah pesanan berhasil
            $_SESSION['keranjang'] = [];

            // Pesanan diingat di browser ini agar pelanggan bisa melacaknya
            $_SESSION['pesanan_saya'][] = $idOrder;
            $_SESSION['nama_terakhir'] = $tnama;
            $_SESSION['hp_terakhir'] = $thp;

            echo "<script>
                window.location.assign('./?page=lacak&id=$idOrder&pesan=sukses');
            </script>";

            exit;

        } catch (Throwable $e) {

            $db->batal();

            // Bukti transfer dihapus lagi kalau pesanan gagal disimpan
            if (!empty($namaBukti) && is_file($folderBukti . $namaBukti)) {
                unlink($folderBukti . $namaBukti);
            }

            $pesanError = "Pesanan gagal disimpan, silakan coba lagi.";
        }
    }
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Checkout</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Beranda</a>
                            </li>
                            <li class="breadcrumb-item active">
                                <a href="./?page=keranjang">Keranjang</a> / Checkout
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
            <?php foreach ($cek['masalah'] as $m) { ?>
                <div class="alert alert-warning"><?= e($m); ?></div>
            <?php } ?>

            <?php if (!empty($pesanError)) { ?>
                <div class="alert alert-danger">
                    <?= e($pesanError); ?>
                    <?php if ($tbayar === 'transfer') { ?>
                        <br><small>Pilih ulang file bukti transfer sebelum mengirim lagi.</small>
                    <?php } ?>
                </div>
            <?php } ?>

            <div class="row">
                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Data Pemesanan</h3>
                        </div>
                        <div class="card-body">
                            <form action="" method="post" id="formCheckout" enctype="multipart/form-data">
                                <div class="mb-3">
                                    <label class="form-label">Nama</label>
                                    <input type="text" name="tnama" class="form-control" value="<?= e($tnama); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">No. HP</label>
                                    <input type="text" name="thp" class="form-control" value="<?= e($thp); ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label d-block">Ambil atau Antar</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tmetode" id="mAmbil" value="ambil"
                                            <?= ($tmetode === 'ambil') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="mAmbil">Ambil di tempat</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tmetode" id="mAntar" value="antar"
                                            <?= ($tmetode === 'antar') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="mAntar">
                                            Antar (+<?= rupiah($ongkirFlat); ?>)
                                        </label>
                                    </div>
                                </div>

                                <div class="mb-3" id="boxAlamat">
                                    <label class="form-label">Alamat Pengantaran</label>
                                    <textarea name="talamat" class="form-control" rows="2"><?= e($talamat); ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label d-block">Metode Pembayaran</label>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tbayar" id="bCod" value="cod"
                                            <?= ($tbayar === 'cod') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="bCod">Bayar di tempat</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="tbayar" id="bTransfer" value="transfer"
                                            <?= ($tbayar === 'transfer') ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="bTransfer">Transfer bank</label>
                                    </div>
                                    <small class="text-muted d-block mt-1">
                                        Bayar di tempat: bayar tunai saat mengambil atau saat pesanan diantar.
                                    </small>
                                </div>

                                <div class="mb-3" id="boxTransfer">
                                    <div class="callout callout-danger">
                                        <p class="mb-1">Transfer ke rekening kedai:</p>
                                        <p class="mb-1 fs-5 fw-bold"><?= e($namaBank); ?> - <?= e($noRekening); ?></p>
                                        <p class="mb-1">a.n. <?= e($atasNama); ?></p>
                                        <p class="mb-0">Jumlah yang harus ditransfer: <b id="tampilTransfer">Rp 0</b></p>
                                    </div>
                                    <label class="form-label">Unggah Bukti Transfer</label>
                                    <input type="file" name="bukti" id="inputBukti" class="form-control"
                                        accept=".jpg,.jpeg,.png,.webp">
                                    <small class="text-muted">
                                        Format JPG, PNG, atau WEBP, maksimal 2 MB.
                                        Pesanan baru bisa dikirim setelah bukti transfer diunggah.
                                    </small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Catatan untuk Kedai</label>
                                    <input type="text" name="tcatatan" class="form-control" value="<?= e($tcatatan); ?>">
                                </div>

                                <button type="submit" name="csimpan" class="btn btn-danger"
                                    <?= !empty($cek['masalah']) ? 'disabled' : ''; ?>>
                                    Pesan Sekarang
                                </button>
                                <a href="./?page=keranjang" class="btn btn-secondary">Kembali</a>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Ringkasan Pesanan</h3>
                        </div>
                        <div class="card-body">
                            <table class="table table-sm">
                                <?php foreach ($cek['rincian'] as $no => $h) { ?>
                                    <tr>
                                        <td>
                                            Seblak #<?= $no + 1; ?><br>
                                            <small class="text-muted">
                                                <?php
                                                $nama = [];
                                                foreach ($h['baris'] as $b) {
                                                    $nama[] = $b['nama'] . ' x' . $b['jumlah'];
                                                }
                                                echo e(implode(', ', $nama));
                                                ?>
                                            </small>
                                        </td>
                                        <td class="text-end"><?= rupiah($h['subtotal']); ?></td>
                                    </tr>
                                <?php } ?>
                                <tr>
                                    <td>Subtotal</td>
                                    <td class="text-end"><?= rupiah($cek['total']); ?></td>
                                </tr>
                                <tr>
                                    <td>Ongkir</td>
                                    <td class="text-end" id="tampilOngkir">Rp 0</td>
                                </tr>
                                <tr class="fw-bold fs-5">
                                    <td>Total</td>
                                    <td class="text-end" id="tampilTotal"><?= rupiah($cek['total']); ?></td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <script>
            // Menampilkan alamat dan ongkir hanya jika memilih "Antar"
            var subtotal = <?= (int) $cek['total']; ?>;
            var ongkirFlat = <?= (int) $ongkirFlat; ?>;

            function aturCheckout() {
                var antar = document.getElementById('mAntar').checked;
                var ongkir = antar ? ongkirFlat : 0;

                document.getElementById('boxAlamat').style.display = antar ? 'block' : 'none';
                document.getElementById('tampilOngkir').textContent = 'Rp ' + ongkir.toLocaleString('id-ID');
                document.getElementById('tampilTotal').textContent = 'Rp ' + (subtotal + ongkir).toLocaleString('id-ID');

                // Kotak rekening dan unggah bukti hanya muncul jika memilih transfer
                var transfer = document.getElementById('bTransfer').checked;

                document.getElementById('boxTransfer').style.display = transfer ? 'block' : 'none';
                document.getElementById('inputBukti').required = transfer;
                document.getElementById('tampilTransfer').textContent = 'Rp ' + (subtotal + ongkir).toLocaleString('id-ID');
            }

            document.getElementById('formCheckout').addEventListener('change', aturCheckout);
            aturCheckout();
            </script>
        </div>
    </div>
</main>
