<?php
require_once __DIR__ . '/auth.php';
$id = $_GET['id'] ?? '';

$data = [];

if (!empty($id)) {
    $data = $db->get("toppings", ['id' => $id]);
}

$dataKategori = $db->sql("SELECT * FROM kategori ORDER BY urutan");

$pesanError = '';

if (isset($_POST['csimpan'])) {

    $tkategori = (int) ($_POST['tkategori'] ?? 0);
    $tnama = trim($_POST['tnama'] ?? '');
    $tharga = (int) ($_POST['tharga'] ?? 0);
    $tstok = (int) ($_POST['tstok'] ?? 0);
    $taktif = (($_POST['taktif'] ?? '1') === '1') ? 1 : 0;

    // Gambar lama dipertahankan ketika edit
    $namaGambar = $data['gambar'] ?? '';

    // Lokasi penyimpanan gambar
    $folderGambar = __DIR__ . '/../assets/img2/';

    if (!is_dir($folderGambar)) {
        mkdir($folderGambar, 0777, true);
    }

    if ($tnama === '') {
        $pesanError = "Nama topping wajib diisi.";
    } elseif ($tharga < 0) {
        $pesanError = "Harga tidak boleh minus.";
    } elseif (!$db->get("kategori", ['id' => $tkategori])) {
        $pesanError = "Kategori tidak valid.";
    }

    // Jika admin memilih gambar baru
    if (
        empty($pesanError) &&
        isset($_FILES['gambar']) &&
        $_FILES['gambar']['error'] !== UPLOAD_ERR_NO_FILE
    ) {

        if ($_FILES['gambar']['error'] !== UPLOAD_ERR_OK) {
            $pesanError = "Gagal mengunggah gambar.";
        } elseif ($_FILES['gambar']['size'] > 2 * 1024 * 1024) {
            $pesanError = "Ukuran gambar maksimal 2 MB.";
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['gambar']['tmp_name']);

            $formatGambar = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            if (!isset($formatGambar[$mime])) {
                $pesanError = "Format gambar harus JPG, PNG, atau WEBP.";
            } else {

                $ekstensi = $formatGambar[$mime];

                $namaBaru = 'topping_' . bin2hex(random_bytes(8)) . '.' . $ekstensi;

                if (move_uploaded_file($_FILES['gambar']['tmp_name'], $folderGambar . $namaBaru)) {
                    $namaGambar = $namaBaru;
                } else {
                    $pesanError = "Gambar gagal disimpan ke folder.";
                }
            }
        }
    }

    // Simpan data jika tidak ada kesalahan
    if (empty($pesanError)) {

        $isiData = [
            'kategori_id' => $tkategori,
            'nama'        => $tnama,
            'harga'       => $tharga,
            'stok'        => $tstok,
            'aktif'       => $taktif,
            'gambar'      => $namaGambar
        ];

        if (empty($id)) {
            $hasil = $db->insert("toppings", $isiData);
        } else {
            $hasil = $db->save("toppings", $isiData, ['id' => $id]);
        }

        if ($hasil) {

            // Hapus gambar lama setelah gambar baru berhasil diunggah
            if (!empty($data['gambar']) && $namaGambar !== $data['gambar']) {
                $gambarLama = $folderGambar . $data['gambar'];
                if (is_file($gambarLama)) {
                    unlink($gambarLama);
                }
            }

            echo "<script>
                window.location.assign('./?page=topping&pesan=sukses');
            </script>";

            exit;

        } else {
            $pesanError = "Data topping gagal disimpan.";
        }
    }

    // Jika gagal, isi form tetap memakai data yang barusan diketik
    $data['kategori_id'] = $tkategori;
    $data['nama'] = $tnama;
    $data['harga'] = $tharga;
    $data['stok'] = $tstok;
    $data['aktif'] = $taktif;
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3"><?= empty($id) ? "Tambah Topping" : "Edit Topping"; ?></h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                <a href="./?page=topping">Topping</a> / Form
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
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Masukan Data Topping</h3>
                </div>
                <div class="card-body">
                    <?php if (!empty($pesanError)) { ?>
                        <div class="alert alert-danger"><?= e($pesanError); ?></div>
                    <?php } ?>

                    <form action="" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="tkategori" class="form-select" required>
                                <?php foreach ($dataKategori as $k) { ?>
                                    <option value="<?= (int) $k['id']; ?>"
                                        <?= ((int) ($data['kategori_id'] ?? 0) === (int) $k['id']) ? 'selected' : ''; ?>>
                                        <?= e($k['nama']); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nama Topping</label>
                            <input type="text" name="tnama" class="form-control"
                                value="<?= e($data['nama'] ?? ''); ?>" required>
                        </div>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Harga (Rp)</label>
                                <input type="number" name="tharga" class="form-control" min="0"
                                    value="<?= e($data['harga'] ?? 0); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Stok</label>
                                <input type="number" name="tstok" class="form-control"
                                    value="<?= e($data['stok'] ?? 0); ?>" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Status di Menu</label>
                                <select name="taktif" class="form-select">
                                    <option value="1" <?= ((int) ($data['aktif'] ?? 1) === 1) ? 'selected' : ''; ?>>Tampil</option>
                                    <option value="0" <?= ((int) ($data['aktif'] ?? 1) === 0) ? 'selected' : ''; ?>>Disembunyikan</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Gambar Topping</label>
                            <input type="file" name="gambar" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                            <small class="text-muted">Format JPG, PNG, WEBP. Maksimal 2 MB.</small>
                        </div>

                        <?php if (!empty($data['gambar'])) { ?>
                            <div class="mb-3">
                                <label class="form-label">Gambar Saat Ini</label>
                                <br>
                                <img src="../assets/img2/<?= rawurlencode($data['gambar']) ?>"
                                    style="width:200px; max-height:150px; object-fit:cover;"
                                    class="rounded border" alt="Gambar topping">
                            </div>
                        <?php } ?>

                        <button type="submit" name="csimpan" class="btn btn-success">Simpan</button>
                        <a href="./?page=topping" class="btn btn-secondary">Kembali</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
