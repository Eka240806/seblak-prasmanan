<?php
// Menu yang sedang tersedia, dikelompokkan per kategori.
$semuaMenu = $db->sql("
    SELECT t.nama, t.harga, t.stok, t.gambar, k.nama AS nama_kategori
    FROM toppings t
    JOIN kategori k ON k.id = t.kategori_id
    WHERE t.aktif = 1
    ORDER BY k.urutan, t.nama
");

$perKategori = [];
foreach ($semuaMenu as $m) {
    $perKategori[$m['nama_kategori']][] = $m;
}
?>
<main class="app-main seblak-customer">
    <div class="app-content">
        <div class="container-fluid seblak-page-wrap">

            <!-- Banner utama pelanggan: latar merah, teks di kiri, gambar banner di kanan -->
            <section class="seblak-hero" aria-label="Banner Seblak Blakan Prasmanan">
                <div class="seblak-hero-caption">
                    <span class="seblak-eyebrow">SEBLAK PRASMANAN</span>
                    <h1>Racik Seblak Favoritmu!</h1>
                    <p>Pilih topping sesukamu, nikmati seblak sesuai seleramu.</p>
                    <div class="seblak-hero-actions">
                        <a href="./?page=builder" class="btn seblak-btn-primary">
                            <i class="bi bi-fire"></i> Racik Sekarang
                        </a>
                        <a href="./?page=paket" class="btn seblak-btn-outline">
                            Lihat Paket
                        </a>
                    </div>
                </div>
                <div class="seblak-hero-media">
                    <img
                        src="./assets/img2/banner-home.jpg"
                        alt="Seblak Blakan Prasmanan - Pilih topping suka-suka"
                        class="seblak-hero-image"
                        width="975"
                        height="655"
                    >
                </div>
            </section>

            <!-- Informasi kedai -->
            <section class="seblak-info-grid" aria-label="Informasi kedai">
                <article class="seblak-info-card">
                    <span class="seblak-info-icon"><i class="bi bi-clock"></i></span>
                    <div>
                        <small>Jam Operasional</small>
                        <strong><?= e($pengaturan['jam_buka'] ?? '-'); ?> - <?= e($pengaturan['jam_tutup'] ?? '-'); ?></strong>
                    </div>
                </article>
                <article class="seblak-info-card">
                    <span class="seblak-info-icon"><i class="bi bi-bicycle"></i></span>
                    <div>
                        <small>Ongkos Antar</small>
                        <strong><?= rupiah($pengaturan['ongkir_flat'] ?? 0); ?></strong>
                    </div>
                </article>
                <article class="seblak-info-card">
                    <span class="seblak-info-icon"><i class="bi bi-wallet2"></i></span>
                    <div>
                        <small>Pembayaran</small>
                        <strong>Transfer / Tunai</strong>
                    </div>
                </article>
            </section>

            <!-- Keunggulan -->
            <section class="seblak-section">
                <div class="seblak-section-heading">
                    <div>
                        <span class="seblak-eyebrow">KENAPA PILIH KAMI?</span>
                        <h2>Seblak sesuai seleramu</h2>
                    </div>
                    <p>Lebih bebas memilih, lebih puas menikmati.</p>
                </div>
                <div class="seblak-feature-grid">
                    <article class="seblak-feature-card">
                        <span><i class="bi bi-pepper-hot"></i></span>
                        <h3>Rasa Pedas Menggoda</h3>
                        <p>Tentukan tingkat kepedasan sesuai selera.</p>
                    </article>
                    <article class="seblak-feature-card">
                        <span><i class="bi bi-egg-fried"></i></span>
                        <h3>Topping Beragam</h3>
                        <p>Pilih berbagai topping favoritmu sendiri.</p>
                    </article>
                    <article class="seblak-feature-card">
                        <span><i class="bi bi-hand-thumbs-up"></i></span>
                        <h3>Racik Sendiri</h3>
                        <p>Atur isi mangkuk sesuai keinginanmu.</p>
                    </article>
                    <article class="seblak-feature-card">
                        <span><i class="bi bi-lightning-charge"></i></span>
                        <h3>Mudah dan Praktis</h3>
                        <p>Pesan online tanpa perlu membuat akun.</p>
                    </article>
                </div>
            </section>

            <!-- Menu dari database -->
            <section class="seblak-section" id="menu-hari-ini">
                <div class="seblak-section-heading">
                    <div>
                        <span class="seblak-eyebrow">PILIHAN MENU</span>
                        <h2>Menu Hari Ini</h2>
                    </div>
                    <a href="./?page=builder" class="seblak-text-link">Lihat semua menu <i class="bi bi-arrow-right"></i></a>
                </div>

                <?php if (!empty($perKategori)) { ?>
                    <?php foreach ($perKategori as $namaKategori => $daftar) { ?>
                        <h3 class="seblak-category-title"><?= e($namaKategori); ?></h3>
                        <div class="seblak-menu-grid">
                            <?php foreach ($daftar as $m) { ?>
                                <article class="seblak-menu-card <?= ((int) $m['stok'] <= 0) ? 'is-empty' : ''; ?>">
                                    <?php if (!empty($m['gambar'])) { ?>
                                        <img
                                            src="./assets/img2/<?= rawurlencode($m['gambar']); ?>"
                                            alt="<?= e($m['nama']); ?>"
                                            class="seblak-menu-image"
                                            loading="lazy"
                                        >
                                    <?php } else { ?>
                                        <div class="seblak-menu-placeholder"><i class="bi bi-egg-fried"></i></div>
                                    <?php } ?>
                                    <div class="seblak-menu-detail">
                                        <strong><?= e($m['nama']); ?></strong>
                                        <span><?= rupiah($m['harga']); ?></span>
                                        <?php if ((int) $m['stok'] <= 0) { ?>
                                            <small class="seblak-stock-empty">Stok habis</small>
                                        <?php } ?>
                                    </div>
                                </article>
                            <?php } ?>
                        </div>
                    <?php } ?>
                <?php } else { ?>
                    <div class="seblak-empty-menu">
                        Menu belum tersedia. Silakan kembali lagi nanti.
                    </div>
                <?php } ?>
            </section>

            <!-- Cara memesan -->
            <section class="seblak-howto">
                <div>
                    <span class="seblak-eyebrow">GAMPANG BANGET</span>
                    <h2>Bagaimana cara memesan?</h2>
                    <p>Ikuti langkah sederhana berikut untuk menikmati seblak racikanmu.</p>
                </div>
                <ol>
                    <li><span>1</span> Pilih dasar dan topping seblak.</li>
                    <li><span>2</span> Atur level pedas dan jenis kuah.</li>
                    <li><span>3</span> Masukkan ke keranjang dan checkout.</li>
                    <li><span>4</span> Isi data pemesanan dan pilih pembayaran.</li>
                    <li><span>5</span> Pantau pesanan melalui menu Lacak Pesanan.</li>
                </ol>
            </section>
        </div>
    </div>
</main>
