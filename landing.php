<?php
// HALAMAN AWAL (opsi tampilan "foto memenuhi layar").
// Halaman pertama website (dibuka lewat http://localhost/seblak/ ; juga bisa lewat /landing.php)
// Sekarang menjadi halaman pertama saat membuka http://localhost/seblak/
// Dashboard pelanggan ada di: http://localhost/seblak/?page=dashboard
error_reporting(0);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set("asia/jakarta");

// Ambil pengaturan kedai (jam buka, ongkir). Jika database bermasalah, halaman tetap tampil.
$pengaturan = [];
try {
    require_once 'config.php';
    $db = new Database();
    foreach ($db->show("pengaturan") as $p) {
        $pengaturan[$p['kunci']] = $p['nilai'];
    }
} catch (Throwable $ex) {
    $pengaturan = [];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#2B1A12">
    <title>Seblak Prasmanan | Racik Seblak Suka-Suka</title>
    <link rel="icon" type="image/svg+xml" href="./assets/img/favicon-sp.svg" />
    <meta name="description" content="Seblak Prasmanan: pilih topping sesukamu, bayar hanya yang kamu makan.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="./assets/css/seblak-landing.css?v=2">
</head>
<body class="landing">

    <!-- Foto latar memenuhi layar (ganti dengan menimpa assets/img/landing-bg.jpg) -->
    <div class="landing-bg" aria-hidden="true"></div>
    <div class="landing-overlay" aria-hidden="true"></div>

    <header class="landing-nav">
        <a href="./" class="landing-brand">
            <span class="sp-logo" aria-hidden="true">SP</span>
            <span>SEBLAK PRASMANAN</span>
        </a>
        <nav class="landing-actions" aria-label="Navigasi utama">
            <a href="./?page=lacak" class="landing-link d-none-sm">Lacak Pesanan</a>
            <a href="./login.php" class="landing-btn landing-btn-ghost">Login Admin</a>
        </nav>
    </header>

    <main class="landing-hero">
        <span class="landing-pill"><i class="bi bi-fire"></i> Selamat datang di Seblak Prasmanan</span>
        <h1>Racik Seblak <span>Suka-Suka</span></h1>
        <p>Pilih topping sesukamu, atur level pedasnya, dan bayar hanya yang kamu makan. Pesan online tanpa perlu membuat akun.</p>

        <div class="landing-cta">
            <a href="./?page=builder" class="landing-btn landing-btn-solid"><i class="bi bi-fire"></i> Pesan Sekarang</a>
            <a href="./?page=dashboard" class="landing-btn landing-btn-outline">Lihat Menu</a>
        </div>

        <ul class="landing-info" aria-label="Informasi kedai">
            <li><i class="bi bi-clock"></i> <?= htmlspecialchars(($pengaturan['jam_buka'] ?? '-') . ' - ' . ($pengaturan['jam_tutup'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></li>
            <li><i class="bi bi-bicycle"></i> Ongkir <?= 'Rp ' . number_format((float) ($pengaturan['ongkir_flat'] ?? 0), 0, ',', '.'); ?></li>
            <li><i class="bi bi-wallet2"></i> Transfer / Tunai</li>
        </ul>
    </main>

    <footer class="landing-foot">
        &copy; 2026 Seblak Prasmanan. Bayar hanya yang kamu makan.
    </footer>

</body>
</html>
