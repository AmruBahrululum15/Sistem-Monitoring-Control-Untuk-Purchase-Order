# Autentikasi Control PO

Sistem memakai PHP 8.2, MySQLi, dan MariaDB bawaan XAMPP. Gunakan ekstensi `mysqli` dan `mbstring`. Layout memakai render komponen stamping dari ImageGen dan logo asli dengan latar transparan. Prompt gambar ada di `assets/auth-background-prompt.txt`. Inter dilayani dari aset lokal dengan lisensi SIL Open Font License yang disertakan.

## Aktivasi di XAMPP

1. Cadangkan database. Pada database lama, pastikan `SELECT username, COUNT(*) FROM users GROUP BY username HAVING COUNT(*) > 1` menghasilkan nol baris. Selesaikan duplikasi sebelum migrasi.
2. Publikasikan environment variable di proses Apache dan shell PHP sesuai [.env.example](.env.example). Gunakan konfigurasi environment server di luar document root. Pada XAMPP lokal, salin `.env.example` ke `.env` jika belum tersedia. Variabel proses didahulukan jika nilainya juga tersedia di `.env`. Apache harus memblokir akses HTTP ke file ini. Pastikan PHP dapat menulis ke `session.save_path` di luar document root.
3. Jalankan `C:\xampp\php\php.exe auth/migrate.php` dari root proyek. Migrasi telah diuji pada MariaDB 10.4. Indeks unik mencegah registrasi duplikat, termasuk saat permintaan bersamaan. Jalankan sebelum membuka aplikasi yang diperbarui.
4. Pilih akun aktif yang berwenang. Jalankan `C:\xampp\php\php.exe auth/promote.php <username>`. Masuk kembali untuk membuka Account Requests. Akun hasil registrasi publik selalu dimulai sebagai Pending Approval.
5. Pastikan Apache menerapkan `.htaccess` untuk menyembunyikan dump SQL, skrip CLI, dan log. Produksi menggunakan HTTPS dengan `CONTROLPO_ENV=production` dan `CONTROLPO_BASE_URL` HTTPS. Untuk PHP built-in server, gunakan hanya di loopback dengan data pengujian karena server tersebut mengabaikan `.htaccess`.

Akun lama tetap aktif dengan role yang sudah dimiliki. Migrasi tidak membuat alamat email untuk akun lama. Reset lewat email tersedia setelah alamat akun diisi melalui proses administrasi database yang terverifikasi. Pegawai baru dapat masuk setelah superadmin menyetujui pengajuan dan menetapkan role. Email tetap diperlukan untuk pemulihan kata sandi. Periksa alamat email saat meninjau pengajuan. NIK divalidasi format dan keunikannya saat registrasi, lalu admin memverifikasi identitas saat review. Project tidak memiliki master pegawai. Master department ada di tabel `auth_departments`. Dua permission delegasi mengatur review permintaan dan pengelolaan akses. Permission tidak diturunkan dari department.

## Email

Untuk pengembangan gunakan `CONTROLPO_MAIL_MODE=log` dan isi `CONTROLPO_MAIL_LOG` dengan path absolut di luar web root yang hanya dapat diakses operator. Log pengembangan memuat tautan uji. Untuk produksi gunakan `CONTROLPO_MAIL_MODE=mail`, isi `CONTROLPO_MAIL_FROM`, lalu konfigurasi transport `mail()` PHP melalui SMTP relay atau sendmail yang dikelola server. Set `CONTROLPO_APPROVAL_EMAIL` ke kotak surat admin. Tanpa alamat tersebut, pengajuan tetap tampil di Account Requests. Pengiriman melalui transport produksi memerlukan pengujian di lingkungan tujuan.

Token reset memiliki masa berlaku 30 menit dan Remember me 14 hari. Database menyimpan hash token. Sesi interaktif memakai batas idle dua menit yang sudah digunakan proyek. Reset password dan perubahan akses mencabut sesi lama serta token Remember me. Akses lama berbasis role tetap dipertahankan, dan dashboard serta beberapa endpoint departemen yang sebelumnya terbuka kini dibatasi sesuai role.

## Pengujian

- Migrasi dijalankan dua kali terhadap salinan dump pada MariaDB 10.4.
- Jalankan `python auth/test_flow.py <base_url> <mail_log> <test_admin_username> <test_admin_password>` dengan database sekali pakai, admin fixture, dan mode log. Skrip membuat akun uji dan mengubah statusnya. Gunakan akun uji tersendiri.
- Tes HTTP mencakup CSRF, akses anonim dan pending, registrasi dan keunikan, persetujuan khusus superadmin, penolakan role admin dari formulir publik, login username/email, izin admin, resend cooldown, token sekali pakai, invalidasi sesi dan suspend.
- Login, registrasi, forgot password, account pending, check email, dan reset password diperiksa di browser pada 1440×900, 820×1180, dan 390×844. Tidak ditemukan luapan horizontal. Situs login diuji secara visual pada desktop dan ponsel.
