<?php
require_once __DIR__ . '/auth.php';
// Mengambil kata kunci pencarian
$tcari = trim($_POST['tcari'] ?? '');
// Mengambil pesan dari URL
$pesan = $_GET['pesan'] ?? '';

// Mengambil data topping beserta nama kategorinya
if ($tcari !== '') {
    $data = $db->sql(
        "SELECT t.*, k.nama AS nama_kategori
         FROM toppings t
         JOIN kategori k ON k.id = t.kategori_id
         WHERE t.nama LIKE ?
         ORDER BY k.urutan, t.nama",
        ["%" . $tcari . "%"]
    );
} else {
    $data = $db->sql(
        "SELECT t.*, k.nama AS nama_kategori
         FROM toppings t
         JOIN kategori k ON k.id = t.kategori_id
         ORDER BY k.urutan, t.nama"
    );
}
?>
<script>
function konfirmasi(id) {
    if (confirm("Yakin topping ini akan dihapus?")) {
        window.location.href = "./?page=hapus-topping&id=" + id;
    }
}
</script>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Topping &amp; Stok</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Topping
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
                            <h3 class="card-title">Data Topping</h3>
                        </div>
                        <div class="card-body">
                            <?php if ($pesan === 'sukses') { ?>
                                <div class="alert alert-success">Topping berhasil disimpan.</div>
                            <?php } elseif ($pesan === 'hapus') { ?>
                                <div class="alert alert-success">Topping berhasil dihapus.</div>
                            <?php } elseif ($pesan === 'nonaktif') { ?>
                                <div class="alert alert-warning">
                                    Topping ini sudah pernah dipesan sehingga tidak bisa dihapus.
                                    Topping disembunyikan dari menu pembeli.
                                </div>
                            <?php } ?>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a href="./?page=tambah-topping" class="btn btn-primary">
                                    <i class="bi bi-plus-circle"></i> Tambah Topping
                                </a>
                                <form method="post" action="./?page=topping" class="d-flex gap-2">
                                    <input type="text" name="tcari" class="form-control" style="width: 220px;"
                                        placeholder="Cari nama topping" value="<?= e($tcari); ?>">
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
                                            <th>Gambar</th>
                                            <th>Nama</th>
                                            <th>Kategori</th>
                                            <th>Harga</th>
                                            <th>Stok</th>
                                            <th>Status</th>
                                            <th>Opsi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $n = 0;
                                        foreach ($data as $d) {
                                            $n++;
                                            $id = (int) $d['id'];
                                            $gambar = $d['gambar'] ?? '';
                                        ?>
                                            <tr>
                                                <td><?= $n; ?></td>
                                                <td class="text-center">
                                                    <?php if (!empty($gambar)) { ?>
                                                        <img src="../assets/img2/<?= rawurlencode($gambar); ?>"
                                                            alt="Gambar topping"
                                                            style="width: 70px; height: 50px; object-fit: cover; border-radius: 5px;">
                                                    <?php } else { ?>
                                                        <span class="text-muted">-</span>
                                                    <?php } ?>
                                                </td>
                                                <td><?= e($d['nama']); ?></td>
                                                <td><?= e($d['nama_kategori']); ?></td>
                                                <td><?= rupiah($d['harga']); ?></td>
                                                <td>
                                                    <?php if ((int) $d['stok'] <= 10) { ?>
                                                        <span class="badge text-bg-danger"><?= (int) $d['stok']; ?></span>
                                                    <?php } else { ?>
                                                        <?= (int) $d['stok']; ?>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <?= ((int) $d['aktif'] === 1)
                                                        ? '<span class="badge text-bg-success">Tampil</span>'
                                                        : '<span class="badge text-bg-secondary">Disembunyikan</span>'; ?>
                                                </td>
                                                <td>
                                                    <a href="./?page=tambah-topping&id=<?= $id; ?>" class="btn btn-warning btn-sm">
                                                        <i class="bi bi-pencil-square"></i> Edit
                                                    </a>
                                                    <button type="button" onclick="konfirmasi(<?= $id; ?>)" class="btn btn-danger btn-sm">
                                                        <i class="bi bi-trash"></i> Hapus
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php } ?>

                                        <?php if ($n === 0) { ?>
                                            <tr>
                                                <td colspan="8" class="text-center text-muted">Data topping tidak ditemukan.</td>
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
