<?php
session_start();
error_reporting(0);

// Jika sudah login, langsung arahkan ke halaman sesuai peran
if(isset($_SESSION['admin'])){
  header("location: ./admin");
  exit;
}

$tuser='';
$galat='';

if(isset($_POST['clogin'])){

  $tuser=trim($_POST['tuser']);
  $tpass=$_POST['tpass'];

  require_once 'config.php';
  $db=new Database();

  // Pengguna boleh masuk memakai email atau nomor HP
  $hasil=$db->sql("SELECT * FROM users WHERE email = ? OR no_hp = ? LIMIT 1",[$tuser,$tuser]);

  // Password disimpan dalam bentuk hash (password_hash), jadi dicek dengan password_verify
  if(count($hasil)>0 && $hasil[0]['role']==='admin' && password_verify($tpass,$hasil[0]['password'])){
    $d=$hasil[0];
    $role=$d['role'];

    session_regenerate_id(true);
    $_SESSION[$role]=true;
    $_SESSION['id_user']=$d['id'];
    $_SESSION['nama']=$d['nama'];

    header("location: ./$role");
    exit;
  }else{
    $galat='Email/No. HP atau password admin salah. Silakan coba lagi.';
  }

}

?>

<!doctype html>
<html lang="id" data-lte-color-mode="off">
  <!--begin::Head-->
  <head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Seblak Prasmanan | Login Admin</title>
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
    <meta name="title" content="Seblak Prasmanan | Login Admin" />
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
    <link rel="stylesheet" href="./assets/css/seblak-login.css?v=2" />
  </head>
  <!--end::Head-->
  <!--begin::Body-->
  <body class="seblak-login-page">
    <main class="seblak-login">

      <!-- Kiri: foto seblak. Ganti foto dengan menimpa file assets/img/login-seblak.jpg -->
      <section class="seblak-login-visual" aria-label="Foto seblak">
        <img
          src="./assets/img/login-seblak.jpg"
          alt="Semangkuk seblak pedas dengan bakso, ceker, dan makaroni"
          class="seblak-login-photo"
          width="500"
          height="350"
        />
        <h2>Dapur Seblak Prasmanan</h2>
        <p>Kelola pesanan, topping, dan stok dalam satu tempat.</p>
      </section>

      <!-- Kanan: form login admin -->
      <section class="seblak-login-panel">
        <div class="seblak-login-card">
          <div class="seblak-login-head">
            <span class="sp-logo" aria-hidden="true">SP</span>
            <span class="seblak-login-brand">SEBLAK PRASMANAN</span>
          </div>
          <h1>Login Admin</h1>
          <p class="seblak-login-sub">Masuk untuk mengelola pesanan, topping, dan stok.</p>

          <?php if ($galat !== '') { ?>
            <div class="seblak-login-error" role="alert">
              <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($galat, ENT_QUOTES, 'UTF-8'); ?>
            </div>
          <?php } ?>

          <form action="" method="post" class="seblak-login-form">
            <div class="seblak-field">
              <label for="loginUser">Email atau No. HP</label>
              <input id="loginUser" type="text" name="tuser" value="<?= htmlspecialchars($tuser, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Email atau nomor HP" autocomplete="username" autofocus required />
            </div>

            <div class="seblak-field">
              <label for="loginPass">Password</label>
              <div class="seblak-pass">
                <input id="loginPass" type="password" name="tpass" placeholder="Masukkan password" autocomplete="current-password" required />
                <button type="button" class="seblak-pass-toggle" id="togglePass" aria-label="Tampilkan password" aria-pressed="false">
                  <i class="bi bi-eye" id="togglePassIcon"></i>
                </button>
              </div>
            </div>

            <button type="submit" name="clogin" value="Masuk" class="seblak-login-submit">
              <i class="bi bi-box-arrow-in-right"></i> Masuk
            </button>
          </form>

          <a href="./" class="seblak-login-back"><i class="bi bi-arrow-left"></i> Kembali ke website</a>
        </div>
      </section>

    </main>
    <script>
      // Tombol mata: tampilkan / sembunyikan password
      (function () {
        var tombol = document.getElementById('togglePass');
        var isian = document.getElementById('loginPass');
        var ikon = document.getElementById('togglePassIcon');
        if (!tombol || !isian) { return; }
        tombol.addEventListener('click', function () {
          var tampil = isian.type === 'password';
          isian.type = tampil ? 'text' : 'password';
          ikon.className = tampil ? 'bi bi-eye-slash' : 'bi bi-eye';
          tombol.setAttribute('aria-pressed', tampil ? 'true' : 'false');
          tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
          isian.focus();
        });
      })();
    </script>
  </body>
  <!--end::Body-->
</html>
