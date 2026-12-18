<?php
// Kalau ingin melihat pesan error saat belajar, ubah 0 menjadi E_ALL
error_reporting(0);
session_start();

// Halaman depan terbuka untuk semua pengunjung (tidak perlu login)

// Membuka http://localhost/seblak/ tanpa ?page= menampilkan halaman awal (landing).
// Menu pelanggan tetap di ?page=dashboard, ?page=builder, dst.
if (!isset($_GET['page'])) {
  require __DIR__ . '/landing.php';
  exit;
}

date_default_timezone_set("asia/jakarta");
require_once 'config.php';
$db=new Database();

// Mengambil pengaturan kedai (jam buka, ongkir, rekening bank, dll.)
$pengaturan=[];
foreach($db->show("pengaturan") as $p){
  $pengaturan[$p['kunci']]=$p['nilai'];
}

// Menu yang sedang dibuka (untuk menandai menu aktif di sidebar)
$menuAktif=$_GET['page'] ?? 'dashboard';

// Keranjang belanja disimpan di session (berisi daftar mangkuk seblak)
if(!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])){
  $_SESSION['keranjang']=[];
}
$jumlahKeranjang=count($_SESSION['keranjang']);

// Menghitung harga satu mangkuk seblak dari data menu di database.
// Harga selalu diambil dari database (bukan dari form) supaya tidak bisa diubah pembeli.
function hitungMangkuk($db, $m)
{
    $hasil = [
        'baris'       => [],
        'nama_level'  => '',
        'nama_kuah'   => '',
        'harga_level' => 0,
        'harga_kuah'  => 0,
        'subtotal'    => 0,
        'masalah'     => ''
    ];

    $total = 0;

    foreach ($m['items'] as $idTopping => $jumlah) {

        $t = $db->get("toppings", ['id' => (int) $idTopping]);

        if (!$t || (int) $t['aktif'] !== 1) {
            $hasil['masalah'] = 'Ada topping yang sudah tidak tersedia.';
            continue;
        }

        $hasil['baris'][] = [
            'topping_id' => (int) $t['id'],
            'nama'       => $t['nama'],
            'harga'      => (int) $t['harga'],
            'jumlah'     => (int) $jumlah,
            'stok'       => (int) $t['stok']
        ];

        $total += (int) $t['harga'] * (int) $jumlah;
    }

    $level = $db->get("level_pedas", ['level' => (int) $m['level']]);
    $kuah  = $db->get("kuah", ['id' => (int) $m['kuah_id']]);

    if ($level) {
        $hasil['nama_level']  = $level['nama'];
        $hasil['harga_level'] = (int) $level['harga_tambahan'];
    } else {
        $hasil['masalah'] = 'Level pedas tidak valid.';
    }

    if ($kuah) {
        $hasil['nama_kuah']  = $kuah['nama'];
        $hasil['harga_kuah'] = (int) $kuah['harga_tambahan'];
    } else {
        $hasil['masalah'] = 'Jenis kuah tidak valid.';
    }

    $hasil['subtotal'] = $total + $hasil['harga_level'] + $hasil['harga_kuah'];

    return $hasil;
}

// Memeriksa seluruh isi keranjang: harga, topping yang tidak tersedia, dan kecukupan stok
function periksaKeranjang($db, $keranjang)
{
    $hasil = ['rincian' => [], 'total' => 0, 'masalah' => []];

    $butuh = [];
    $info = [];

    foreach ($keranjang as $no => $m) {

        $h = hitungMangkuk($db, $m);

        $hasil['rincian'][$no] = $h;
        $hasil['total'] += $h['subtotal'];

        if ($h['masalah'] !== '') {
            $hasil['masalah'][] = 'Seblak #' . ($no + 1) . ': ' . $h['masalah'];
        }

        foreach ($h['baris'] as $b) {
            $butuh[$b['topping_id']] = ($butuh[$b['topping_id']] ?? 0) + $b['jumlah'];
            $info[$b['topping_id']] = $b;
        }
    }

    // Jumlah topping dari semua mangkuk tidak boleh melebihi stok
    foreach ($butuh as $idTopping => $jumlah) {
        if ($jumlah > $info[$idTopping]['stok']) {
            $hasil['masalah'][] = 'Stok ' . $info[$idTopping]['nama']
                . ' tidak cukup (sisa ' . $info[$idTopping]['stok'] . ').';
        }
    }

    return $hasil;
}
?>
<!doctype html>
<html lang="id" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Seblak Prasmanan | Pesan Online</title>
    <link rel="icon" type="image/svg+xml" href="./assets/img/favicon-sp.svg" />

    <!--begin::Theme Init (prevents flash of incorrect theme on load, #6043)-->
    <script>
      (() => {
        'use strict';
        const root = document.documentElement;

        // Applications with their own theming opt out of AdminLTE's color mode
        // entirely, here as well as in the bundle.
        if (root.getAttribute('data-lte-color-mode') === 'off') {
          return;
        }

        const STORAGE_KEY = 'lte-theme';
        let stored = null;
        try {
          stored = localStorage.getItem(STORAGE_KEY);
        } catch {
          // localStorage may be unavailable (private mode, sandboxed iframe).
        }
        // Mirror the precedence in color-mode.ts: the visitor's stored choice
        // wins, then a theme this page declared itself, then the OS preference.
        const authored = root.getAttribute('data-bs-theme');
        let resolved = 'light';
        if (stored === 'dark' || stored === 'light') {
          resolved = stored;
        } else if (authored === 'dark' || authored === 'light') {
          resolved = authored;
        } else if (globalThis.matchMedia('(prefers-color-scheme: dark)').matches) {
          resolved = 'dark';
        }
        root.setAttribute('data-bs-theme', resolved);
        root.style.colorScheme = resolved;
        // Flag values computed here, so the bundle does not mistake them for a
        // theme the page declared and stop following the OS preference.
        if (resolved !== authored) {
          root.setAttribute('data-lte-theme-resolved', '');
        }
      })();
    </script>
    <!--end::Theme Init-->

    <!--begin::Accessibility Meta Tags-->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes" />
    <meta name="color-scheme" content="light dark" />
    <meta name="theme-color" content="#007bff" media="(prefers-color-scheme: light)" />
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Seblak Prasmanan | Pesan Online" />
    <meta name="author" content="ColorlibHQ" />
    <meta
      name="description"
      content="AdminLTE is a free Bootstrap 5 admin dashboard template with almost 50 example pages, built with vanilla JS and designed with accessibility in mind."
    />
    <meta
      name="keywords"
      content="bootstrap 5, bootstrap, bootstrap 5 admin dashboard, bootstrap 5 dashboard, bootstrap 5 charts, bootstrap 5 calendar, bootstrap 5 datepicker, bootstrap 5 tables, bootstrap 5 datatable, vanilla js datatable, colorlibhq, colorlibhq dashboard, colorlibhq admin dashboard, accessible admin panel"
    />
    <!--end::Primary Meta Tags-->

    <!--begin::Accessibility Features-->
    <!-- Skip links will be dynamically added by accessibility.js -->
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="preload" href="./assets/css/adminlte.css" as="style" />
    <!--end::Accessibility Features-->

    <!--begin::Fonts-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.3.0/index.css"
      integrity="sha256-5UwXtC6TaPHCAbVQ59waEAqOssHyhn/twyuLRRWszzo="
      crossorigin="anonymous"
      media="print"
      onload="this.media = 'all'"
    />
    <!--end::Fonts-->

    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/styles/overlayscrollbars.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(OverlayScrollbars)-->

    <!--begin::Third Party Plugin(Bootstrap Icons)-->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
      crossorigin="anonymous"
    />
    <!--end::Third Party Plugin(Bootstrap Icons)-->

    <!--begin::Required Plugin(AdminLTE)-->
    <link rel="stylesheet" href="./assets/css/adminlte.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" />
    <link rel="stylesheet" href="./assets/css/seblak-customer.css?v=4" />

    <!--end::Required Plugin(AdminLTE)-->
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <!--begin::App Wrapper-->
    <div class="app-wrapper">
      <!--begin::Header-->
      <nav class="app-header navbar navbar-expand bg-body">
        <!--begin::Container-->
        <div class="container-fluid">
          <!--begin::Start Navbar Links-->
          <ul class="navbar-nav">
            <li class="nav-item">
              <a
                class="nav-link"
                data-lte-toggle="sidebar"
                href="#"
                role="button"
                aria-label="Toggle sidebar"
              >
                <i class="bi bi-list"></i>
              </a>
            </li>
          </ul>
          <!--end::Start Navbar Links-->

          <!--begin::End Navbar Links-->
          <ul class="navbar-nav ms-auto">
            <!--begin::Fullscreen Toggle-->
            <li class="nav-item">
              <a
                class="nav-link"
                href="#"
                data-lte-toggle="fullscreen"
                aria-label="Toggle fullscreen"
              >
                <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit d-none"></i>
              </a>
            </li>
            <!--end::Fullscreen Toggle-->


            <!--begin::Login Button-->
            <li class="nav-item d-flex align-items-center ms-2">
              <a href="login.php" class="btn btn-danger btn-sm">
                <i class="bi bi-box-arrow-in-right"></i> Login Admin
              </a>
            </li>
            <!--end::Login Button-->
          </ul>
          <!--end::End Navbar Links-->
        </div>
        <!--end::Container-->
      </nav>
      <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <!--begin::Sidebar Brand-->
        <div class="sidebar-brand">
          <!--begin::Brand Link-->
          <a href="./" class="brand-link">
            <!--begin::Brand Image-->
            <span class="sp-logo" aria-label="Logo Seblak Prasmanan">SP</span>
            <!--end::Brand Image-->
            <!--begin::Brand Text-->
            <span class="brand-text fw-light">SEBLAK PRASMANAN</span>
            <!--end::Brand Text-->
          </a>
          <!--end::Brand Link-->
        </div>
        <!--end::Sidebar Brand-->

        <!--begin::Sidebar Wrapper-->
        <div class="sidebar-wrapper">
          <nav class="mt-2" aria-label="Main navigation">
            <!--begin::Sidebar Menu-->
            <ul
              class="nav sidebar-menu flex-column"
              data-lte-toggle="treeview"
              data-accordion="false"
              id="navigation"
            >

              <li class="nav-item">
    <a href="./?page=dashboard" class="nav-link <?= ($menuAktif === 'dashboard') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-speedometer2"></i>
        <p>Beranda</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=builder" class="nav-link <?= ($menuAktif === 'builder') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-fire"></i>
        <p>Racik Seblak</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=paket" class="nav-link <?= ($menuAktif === 'paket') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-box-seam"></i>
        <p>Paket Siap Pesan</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=keranjang" class="nav-link <?= ($menuAktif === 'keranjang') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-cart3"></i>
        <p>Keranjang</p>
        <?php if ($jumlahKeranjang > 0) { ?>
            <span class="nav-badge badge text-bg-danger me-3"><?= $jumlahKeranjang; ?></span>
        <?php } ?>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=lacak" class="nav-link <?= ($menuAktif === 'lacak') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-geo-alt"></i>
        <p>Lacak Pesanan</p>
    </a>
</li>

            </ul>
            <!--end::Sidebar Menu-->

            <div class="p-3 mt-3 border-top border-secondary border-opacity-25">
              <label style="color: white">Ver 1.0</label>
            </div>
          </nav>
        </div>
        <!--end::Sidebar Wrapper-->
      </aside>
      <!--end::Sidebar-->
      <!--begin::App Main-->
      <?php
      require_once 'route.php';
      ?>
      <!--end::App Main-->
      <!--begin::Footer-->
      <footer class="app-footer">
        <div class="float-end d-none d-sm-inline">Bayar hanya yang kamu makan</div>
        <strong>
          Copyright &copy; 2026&nbsp;
          <span class="text-decoration-none">Seblak Prasmanan</span>.
        </strong>
        All rights reserved.
      </footer>
      <!--end::Footer-->
    </div>
    <!--end::App Wrapper-->
    <!--begin::Script-->
    <!--begin::Third Party Plugin(OverlayScrollbars)-->
    <script
      src="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.16.0/browser/overlayscrollbars.browser.es6.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Third Party Plugin(OverlayScrollbars)--><!--begin::Required Plugin(popperjs for Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(popperjs for Bootstrap 5)--><!--begin::Required Plugin(Bootstrap 5)-->
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.min.js"
      crossorigin="anonymous"
    ></script>
    <!--end::Required Plugin(Bootstrap 5)--><!--begin::Required Plugin(AdminLTE)-->
    <script src="./assets/js/adminlte.js"></script>
    <!--end::Required Plugin(AdminLTE)-->
    <!--begin::OverlayScrollbars Configure-->
    <script>
      const SELECTOR_SIDEBAR_WRAPPER = '.sidebar-wrapper';
      const Default = {
        scrollbarTheme: 'os-theme-light',
        scrollbarAutoHide: 'leave',
        scrollbarClickScroll: true,
      };
      document.addEventListener('DOMContentLoaded', function () {
        const sidebarWrapper = document.querySelector(SELECTOR_SIDEBAR_WRAPPER);

        // Disable OverlayScrollbars on mobile devices to prevent touch interference
        const isMobile = window.innerWidth <= 992;

        if (
          sidebarWrapper &&
          globalThis.OverlayScrollbarsGlobal?.OverlayScrollbars !== undefined &&
          !isMobile
        ) {
          OverlayScrollbarsGlobal.OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
              theme: Default.scrollbarTheme,
              autoHide: Default.scrollbarAutoHide,
              clickScroll: Default.scrollbarClickScroll,
            },
          });
        }
      });
    </script>
    <!--end::OverlayScrollbars Configure-->

    <!--begin::Color Mode Toggle-->
    <!-- The light/dark/auto switcher ships in adminlte.js as the ColorMode
     module (since 4.1) — no page script needed. Only the no-flash snippet
     in <head> stays inline, because it must run before first paint. -->
    <!--end::Color Mode Toggle-->

    <!--end::Script-->
  </body>
  <!--end::Body-->
</html>
