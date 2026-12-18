-- Menetapkan password akun admin awal.
-- Login: email admin@seblak.test  |  password admin123
-- Segera ganti setelah berhasil masuk (ubah dengan password_hash di PHP).
USE seblak_prasmanan;
UPDATE users SET password = '$2y$10$stJIMnpo1F2xsf7lUrR6C.pYmh0FqDg7YwYsGy1nmn0b0gfn2TKsm' WHERE email = 'admin@seblak.test';
