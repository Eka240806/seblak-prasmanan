<?php
// Kalau ingin melihat pesan error saat belajar, ubah 0 menjadi E_ALL
error_reporting(0);
session_start();

// Hanya admin yang sudah login yang boleh membuka halaman ini
if(!isset($_SESSION['admin'])){
  header("location: ../login.php");
  exit;
}

date_default_timezone_set("asia/jakarta");
require_once '../config.php';
$db=new Database();

// Mengambil pengaturan kedai (jam buka, ongkir, rekening bank, dll.)
$pengaturan=[];
foreach($db->show("pengaturan") as $p){
  $pengaturan[$p['kunci']]=$p['nilai'];
}

// Menu yang sedang dibuka (untuk menandai menu aktif di sidebar)
$menuAktif=$_GET['page'] ?? 'dashboard';

// Jumlah pesanan baru (untuk lencana merah di menu Pesanan)
$jumlahBaru=$db->countWhere("orders",['status'=>'diterima']);
$namaUser=$_SESSION['nama'] ?? 'Admin';
?>
<!doctype html>
<html lang="id" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Seblak Prasmanan | Admin</title>
    <link rel="icon" type="image/svg+xml" href="../assets/img/favicon-sp.svg" />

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
    <meta name="theme-color" content="#2B1A12" />
    <!--end::Accessibility Meta Tags-->

    <!--begin::Primary Meta Tags-->
    <meta name="title" content="Seblak Prasmanan | Admin" />
    <meta name="author" content="Seblak Prasmanan" />
    <meta name="description" content="Panel admin Seblak Prasmanan: pesanan, topping &amp; stok, laporan, dan pengaturan kedai." />
    <!--end::Primary Meta Tags-->

    <!--begin::Accessibility Features-->
    <!-- Skip links will be dynamically added by accessibility.js -->
    <meta name="supported-color-schemes" content="light dark" />
    <link rel="preload" href="../assets/css/adminlte.css" as="style" />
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
    <link rel="stylesheet" href="../assets/css/adminlte.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" />
    <!-- Palet & latar yang sama dengan dashboard pelanggan -->
    <link rel="stylesheet" href="../assets/css/seblak-customer.css?v=4" />
    <!-- Penyesuaian komponen khusus admin (kartu, tabel, tombol, kotak ringkasan) -->
    <link rel="stylesheet" href="../assets/css/seblak-admin.css?v=1" />
    <!--end::Required Plugin(AdminLTE)-->
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="layout-fixed sidebar-expand-lg bg-body-tertiary seblak-admin">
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

            <!--begin::User Menu Dropdown-->
            <li class="nav-item dropdown user-menu">
              <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown">
                <img
                  src="../assets/img/avatar-admin.svg"
                  class="user-image rounded-circle shadow"
                  alt="avatar"
                />
                <span class="d-none d-xl-inline"><?= e($namaUser); ?></span>
              </a>
              <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                <!--begin::User Image-->
                <li class="user-header text-bg-danger">
                  <img
                    src="../assets/img/avatar-admin.svg"
                    class="rounded-circle shadow"
                    alt="avatar"
                  />
                  <p>
                    <?= e($namaUser); ?> - Admin Seblak Prasmanan
                    <small>Pengguna Seblak Prasmanan</small>
                  </p>
                </li>
                <!--end::User Image-->
                <!--begin::Menu Footer-->
                <li class="user-footer">
                  <a href="../logout.php" class="btn btn-outline-danger float-end">Sign out</a>
                </li>
                <!--end::Menu Footer-->
              </ul>
            </li>
            <!--end::User Menu Dropdown-->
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
        <p>Dashboard</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=pesanan" class="nav-link <?= ($menuAktif === 'pesanan') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-receipt"></i>
        <p>Pesanan</p>
        <?php if ($jumlahBaru > 0) { ?>
            <span class="nav-badge badge text-bg-danger me-3"><?= $jumlahBaru; ?></span>
        <?php } ?>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=topping" class="nav-link <?= ($menuAktif === 'topping') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-basket"></i>
        <p>Topping &amp; Stok</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=laporan" class="nav-link <?= ($menuAktif === 'laporan') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-graph-up"></i>
        <p>Laporan</p>
    </a>
</li>

              <li class="nav-item">
    <a href="./?page=pengaturan" class="nav-link <?= ($menuAktif === 'pengaturan') ? 'active' : ''; ?>">
        <i class="nav-icon bi bi-gear"></i>
        <p>Pengaturan</p>
    </a>
</li>

              <li class="nav-item">
    <a href="../?page=dashboard" class="nav-link">
        <i class="nav-icon bi bi-shop"></i>
        <p>Kembali ke Pelanggan</p>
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
    <script src="../assets/js/adminlte.js"></script>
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
