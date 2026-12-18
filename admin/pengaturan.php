<?php
require_once __DIR__ . '/auth.php';
$pesan = $_GET['pesan'] ?? '';

// Nama yang ditampilkan di form untuk setiap pengaturan
$label = [
    'nama_kedai'           => 'Nama Kedai',
    'jam_buka'             => 'Jam Buka (contoh: 10:00)',
    'jam_tutup'            => 'Jam Tutup (contoh: 21:00)',
    'ongkir_flat'          => 'Ongkos Kirim (Rp)',
    'nama_bank'            => 'Nama Bank (untuk transfer)',
    'no_rekening'          => 'Nomor Rekening',
    'atas_nama'            => 'Atas Nama Rekening',
    'maks_pesanan_per_jam' => 'Maksimal Pesanan per Jam'
];

if (isset($_POST['csimpan'])) {

    $isi = $_POST['tpengaturan'] ?? [];

    foreach ($isi as $kunci => $nilai) {

        // Hanya pengaturan yang memang ada di database yang boleh diubah
        if (isset($pengaturan[$kunci])) {
            $db->save(
                "pengaturan",
                ['nilai' => trim($nilai)],
                ['kunci' => $kunci]
            );
        }
    }

    echo "<script>
        window.location.assign('./?page=pengaturan&pesan=sukses');
    </script>";

    exit;
}
?>
<main class="app-main">
    <!-- Header -->
    <div class="app-content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="mb-0 fs-3">Pengaturan Kedai</h1>
                </div>
                <div class="col-sm-6">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb float-sm-end">
                            <li class="breadcrumb-item">
                                <a href="./">Home</a>
                            </li>
                            <li class="breadcrumb-item active">
                                Pengaturan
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
                    <h3 class="card-title">Pengaturan Umum</h3>
                </div>
                <div class="card-body">
                    <?php if ($pesan === 'sukses') { ?>
                        <div class="alert alert-success">Pengaturan berhasil disimpan.</div>
                    <?php } ?>

                    <form action="" method="post">
                        <?php foreach ($pengaturan as $kunci => $nilai) { ?>
                            <div class="mb-3">
                                <label class="form-label"><?= e($label[$kunci] ?? $kunci); ?></label>
                                <input type="text" name="tpengaturan[<?= e($kunci); ?>]"
                                    class="form-control" value="<?= e($nilai); ?>">
                            </div>
                        <?php } ?>

                        <button type="submit" name="csimpan" class="btn btn-success">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
