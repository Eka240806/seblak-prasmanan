SEBLAK PRASMANAN - PROJECT GABUNGAN

ISI ZIP
- Project asli Seblak Prasmanan tetap dipertahankan.
- Dashboard pelanggan diperbarui dengan banner Seblak Blakan Prasmanan.
- CSS khusus pelanggan ditambahkan.
- Database, halaman admin, login, checkout, keranjang, dan file pendukung tetap disertakan.

CARA MEMASANG (WINDOWS + XAMPP)
1. Matikan Apache/MySQL tidak wajib untuk menyalin file, tetapi boleh dihentikan dahulu.
2. Buka C:\xamppbaru\htdocs\
3. Ubah nama folder project lama "seblak" menjadi "seblak_backup" sebagai cadangan.
4. Ekstrak ZIP ini. Di dalam ZIP ada satu folder bernama "seblak".
5. Salin folder "seblak" hasil ekstrak ke C:\xamppbaru\htdocs\
   Pastikan hasil akhirnya: C:\xamppbaru\htdocs\seblak\index.php
6. Nyalakan Apache dan MySQL.
7. Buka http://localhost/seblak/
8. Jika CSS/gambar belum berubah, tekan Ctrl+F5.

PENTING
- ZIP ini sudah berisi project lengkap. Jangan mengekstrak ke dalam folder seblak lama.
- Jangan menghapus folder seblak_backup sampai website berhasil diuji.
- Jangan impor ulang database SQL jika database lama sudah berisi data.
- Konfigurasi database tetap menggunakan database "seblak_prasmanan", user "root", password kosong, port 3306.
- Jika folder XAMPP kamu bukan C:\xamppbaru, sesuaikan lokasi tujuan dengan folder htdocs XAMPP yang benar.
- Untuk mengembalikan project lama: hapus/ubah nama folder seblak hasil baru, lalu ubah nama seblak_backup kembali menjadi seblak.

PEMBARUAN TAMPILAN (versi ini)
- Beranda pelanggan: banner diberi panel latar merah. Teks di kiri, gambar banner (assets/img2/banner-home.jpg) di kanan.
  Warna halaman krem, sidebar cokelat tua, menu aktif merah, huruf Poppins. File yang mengatur: assets/css/seblak-customer.css
- Login admin: foto seblak di sisi kiri (assets/img/login-seblak.jpg), form di kanan. File yang mengatur: login.php dan assets/css/seblak-login.css
- Mengganti foto login: timpa assets/img/login-seblak.jpg dengan foto lain (nama file sama).
- Mengganti banner: timpa assets/img2/banner-home.jpg (nama file sama).
- Tampilan pelanggan sekarang selalu mode terang; tombol mode gelap/terang dihapus dari sisi pelanggan.
- Hanya assets/css/seblak-customer.css yang dipakai beranda. File custom.css dan "custom - Salin.css" tidak dipakai (boleh dihapus).

PEMBARUAN TAMPILAN ADMIN (versi ini)
- Dashboard & seluruh halaman admin kini selaras dengan tampilan pelanggan: latar krem #FFF6E9, header putih,
  sidebar cokelat tua #2B1A12, menu aktif merah #C8321E, huruf Poppins, selalu mode terang.
- File yang berubah: admin/index.php (memuat CSS pelanggan + CSS admin, tombol mode gelap dihapus).
- File baru: assets/css/seblak-admin.css (kartu, kotak ringkasan, tabel, tombol, badge, formulir berwarna senada).
- Jika tampilan belum berubah, tekan Ctrl+F5.

OPSI HALAMAN AWAL "FOTO MEMENUHI LAYAR" (versi ini)
- Halaman baru: landing.php  ->  buka http://localhost/seblak/landing.php
- Tampilan lama (dashboard pelanggan) TIDAK diubah, tetap di http://localhost/seblak/
- Bandingkan keduanya, lalu pilih mana yang dijadikan halaman pertama.
- Ganti foto latar: timpa assets/img/landing-bg.jpg (nama file sama). Gaya: assets/css/seblak-landing.css

REVISI TERBARU (landing jadi halaman pertama, logo SP, profil admin)
- Membuka http://localhost/seblak/ sekarang menampilkan HALAMAN AWAL (landing.php).
  Dashboard pelanggan: http://localhost/seblak/?page=dashboard (tombol "Lihat Menu" atau menu "Beranda").
- Logo di sebelah tulisan SEBLAK PRASMANAN kini berupa lingkaran bertulisan "SP" (sidebar pelanggan, sidebar admin,
  halaman awal) dan ikon tab browser (assets/img/favicon-sp.svg).
- Foto profil admin diganti gambar perempuan: assets/img/avatar-admin.svg
  (ingin pakai foto sendiri? simpan sebagai avatar-admin.png lalu ganti nama file di admin/index.php, 2 tempat).
- File yang berubah: index.php, landing.php, login.php, admin/index.php, assets/css/seblak-customer.css,
  assets/css/seblak-admin.css, assets/css/seblak-landing.css. File baru: avatar-admin.svg, favicon-sp.svg, landing-bg.jpg.
- Database TIDAK berubah. Jika tampilan lama masih muncul, tekan Ctrl+F5.

REVISI TERAKHIR (Login Admin)
- Tombol "Dashboard Admin" diganti "Login Admin" di halaman awal dan di tampilan pelanggan.
- Hanya akun ber-role admin yang bisa login. Akun pembeli atau password salah ditolak.
- Semua file di folder admin kini dijaga admin/auth.php: dibuka tanpa login (termasuk lewat alamat langsung
  seperti admin/ubah-status.php) akan dialihkan ke halaman login.
- File berubah: index.php, landing.php, login.php, admin/*.php. File baru: admin/auth.php.
- Login admin awal: admin@seblak.test / admin123 (segera ganti setelah masuk).

PERBAIKAN HALAMAN LOGIN
- Formulir dalam kartu putih: label di atas kolom, kolom dan tombol selebar kartu, logo SP di atas.
- Tombol mata untuk melihat/menyembunyikan password.
- Pesan salah login tampil di dalam halaman (bukan kotak alert); isian email tetap terisi.
- Tampilan HP: foto di atas, kartu login di bawah.
- File berubah: login.php dan assets/css/seblak-login.css. Proses login & database tidak berubah.
