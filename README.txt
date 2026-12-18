SEBLAK PRASMANAN (struktur dan gaya kode mengikuti SIAKAD)

HALAMAN
- http://localhost/seblak/          -> website untuk pelanggan (tanpa login)
- http://localhost/seblak/login.php -> login admin (tombol "Login" di pojok kanan atas)
- http://localhost/seblak/admin/    -> dashboard admin (setelah login)

CARA PASANG
1. Kosongkan folder lama C:\xamppbaru\htdocs\seblak, lalu isi dengan semua isi folder "seblak" ini
   (index.php harus berada langsung di htdocs\seblak\index.php).
2. Nyalakan Apache dan MySQL di XAMPP.
3. phpMyAdmin -> tab Impor -> pilih database/update_admin.sql -> Kirim.
   Jika database dibuat dari versi sebelumnya: impor juga database/update_revisi.sql (SATU KALI saja).
   (Jangan impor ulang seblak_prasmanan.sql kalau database sudah berisi data.)
4. Buka http://localhost/seblak/tes_koneksi.php -> harus muncul "Koneksi database berhasil!"
5. Buka http://localhost/seblak/

AKUN ADMIN
admin@seblak.test / admin123   (segera ganti)
Pelanggan tidak perlu akun: cukup isi nama dan No. HP saat checkout.

Halaman membutuhkan internet (CSS/ikon Bootstrap dimuat dari CDN), sama seperti SIAKAD.
