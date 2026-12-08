# Control PO

Aplikasi internal PT. Namura Tehnik Sejahtera untuk purchase order, pembelian, PPIC, produksi, persediaan, pengiriman, dan administrasi akun. Aplikasi memakai PHP native 8.2+, MySQLi, MariaDB, Composer, serta JavaScript dan CSS.

## Menjalankan secara lokal

1. Siapkan PHP dengan ekstensi yang dipersyaratkan Composer, termasuk `mysqli`, `mbstring`, `gd`, dan `zip`. Jalankan `composer install` lalu `composer check-platform-reqs --no-dev`.
2. Salin `.env.example` menjadi `.env` untuk pengembangan. Gunakan database pengembangan terpisah. Untuk database kosong, impor `database/schema.sql`, lalu jalankan `php auth/migrate.php`. Schema tersebut hanya berisi definisi tabel. Migrasi autentikasi menyediakan tabel pendukung dan master departemen.
3. Gunakan web server PHP dengan konfigurasi yang memblokir akses publik ke konfigurasi, dump, dan direktori internal. Untuk XAMPP aktifkan aturan `.htaccess`. Baca [panduan autentikasi](AUTHENTICATION.md) untuk konfigurasi mailer dan provisioning admin.
4. Masuk melalui `login.php`. Akun baru menunggu persetujuan superadmin. Simpan log mailer pengembangan di luar document root.

## Environment

| Variabel | Penggunaan |
|---|---|
| `CONTROLPO_ENV` | `development` untuk lokal dan `production` untuk layanan HTTPS, termasuk preview yang memakai HTTPS. |
| `CONTROLPO_BASE_URL` | URL lengkap untuk tautan dalam email. Atur per lingkungan. |
| `CONTROLPO_DB_HOST`, `CONTROLPO_DB_PORT`, `CONTROLPO_DB_NAME` | Host dan database yang berbeda untuk lokal, preview, dan production. Host loopback ditolak pada Vercel dan mode production. |
| `CONTROLPO_DB_USER`, `CONTROLPO_DB_PASSWORD` | Kredensial database dari environment server. Gunakan akun aplikasi dengan hak minimal dan akun migrasi terpisah. |
| `CONTROLPO_DB_CONNECT_TIMEOUT`, `CONTROLPO_DB_SSL_CA` | Timeout koneksi dalam detik dan path sertifikat CA. Saat CA disediakan, koneksi memverifikasi sertifikat dan memeriksa bahwa TLS dinegosiasikan. |
| `CONTROLPO_SESSION_STORE` | Mode `database` menyimpan sesi lintas instance dan diwajibkan di Vercel. Jalankan migrasi sebelum mengaktifkannya. Mode lokal bawaan adalah `files`. |
| `CONTROLPO_MAIL_MODE`, `CONTROLPO_MAIL_FROM`, `CONTROLPO_APPROVAL_EMAIL` | Transport, pengirim, dan alamat admin. Mode `mail` memerlukan transport PHP yang dikonfigurasi. |
| `CONTROLPO_MAIL_LOG` | Path log privat untuk mode `log` di pengembangan. |

## Status rilis

Remote yang diperiksa adalah `origin`, repositori **AmruBahrululum15/Sistem-Monitoring-Control-Untuk-Purchase-Order**. Setelah fetch, `main` dan `origin/main` berada pada commit `14a9fe0`. Commit tersebut memuat dump SQL berisi data akun dan operasi serta 33 file dari direktori unggahan. Riwayat tetap memuat salinan tersebut meskipun file dihapus pada commit berikutnya. Rotasikan kredensial akun yang terkait, tinjau visibilitas serta akses repositori, dan koordinasikan pembersihan riwayat, clone, fork, dan cache dengan pemilik repositori. Pertahankan cadangan privat dan lakukan peninjauan admin sebelum menjalankan tindakan yang mengubah riwayat. Jangan push kandidat ini sampai risiko tersebut diselesaikan.

Aturan `.gitignore` dan `.vercelignore` melindungi file baru dan ekspor lokal. File lama yang sudah dilacak tetap terdeteksi pada audit indeks. Schema tanpa data tersedia sebagai pengganti dump pada proses instalasi. Composer harus membangun ulang vendor dari lockfile sebelum rilis.

## Kesiapan Vercel

Vercel mencantumkan runtime PHP komunitas. Kandidat yang ditinjau adalah `vercel-php@0.9.0` dengan PHP 8.5. Daftar ekstensi yang dipublikasikan tidak mencantumkan `gd`, sedangkan dependensi Composer proyek membutuhkannya. Runtime harus menyediakan ekstensi tersebut dan melewati `composer check-platform-reqs`. [Dokumentasi runtime Vercel](https://vercel.com/docs/functions/runtimes) · [Runtime PHP komunitas](https://github.com/vercel-community/php/blob/master/README.md).

Fungsi Vercel hanya menyediakan filesystem sementara yang dapat ditulis. Mode sesi database menggunakan tabel `auth_sessions` dengan locking MySQL per sesi. Login dan logout lintas dua instance PHP lokal serta rangkaian tes autentikasi lulus. Unggahan baru WIP dan konfirmasi pengiriman menggunakan tabel privat `private_documents` setelah migrasi dan diakses melalui endpoint berotorisasi. Batas unggahan 4 MB. Dokumen historis masih dibaca dari arsip lokal melalui endpoint yang sama dan harus disalin lewat jalur privat jika dibutuhkan pada hosting baru. Pastikan pembuatan PDF/Excel hanya memakai file sementara. Verifikasi transport email untuk reset password di lingkungan deployment. [.vercelignore](.vercelignore) mengecualikan data privat dari paket lokal, tetapi konfigurasi rute tetap harus mengizinkan aset CSS/JS/gambar yang diperlukan dan mengirim rute PHP yang diizinkan ke fungsi. Uji bahwa source PHP dan file internal tidak pernah dilayani sebagai aset statis. Karena prasyarat ini belum terbukti, konfigurasi `vercel.json` aktif dan proses deployment ditahan.

## Preview, production, dan rollback

Setelah riwayat bersih, audit dependensi lulus, dan prasyarat runtime tersedia, dorong branch `release/ui-redesign` ke repositori yang sama. Hubungkan branch preview ke proyek Vercel yang sudah ada dengan database serta object storage preview. Gunakan **Vercel → Project → Settings → Git** untuk memeriksa repository dan production branch, lalu **Settings → Environment Variables** untuk konfigurasi preview dan production secara terpisah. Jika akses belum terhubung, pemilik proyek perlu masuk ke akun Vercel dan memberi akses ke repositori atau proyek yang ada. Simpan kredensial di pengaturan server.

Uji preview dengan data sintetis dan periksa sesi lintas instance, approval, dokumen privat, ekspor, serta log runtime. Sebelum promosi production, buat cadangan database dan penyimpanan privat, uji pemulihan, dan jalankan perubahan schema dengan akun migrasi setelah meninjau DDL. Jika deployment gagal, alihkan deployment sebelumnya di Vercel. Pemulihan database dilakukan terpisah hanya jika perubahan schema atau data memang memerlukannya. Untuk gangguan koneksi, periksa host, port, hak akses jaringan, CA, serta scope environment. Untuk HTTP 500, periksa log dan ekstensi runtime tanpa menampilkan detail PHP ke pengguna.

## Pengujian lokal

Impor schema kosong dan migrasi berhasil pada database uji MariaDB. `auth/test_flow.py` dan `layouts/test_workspace.py` lulus dengan dependensi yang sudah terpasang di XAMPP. Pengujian mencakup registrasi, approval, reset, role, 36 kombinasi role dan halaman, serta tambah, edit, keputusan PPIC, hapus, dan ekspor PDF/Excel untuk PO. Dokumen unggahan dan sesi lintas instance belum diuji di Vercel. Tes sesi lintas instance lokal memakai satu database uji dan dua proses PHP.


Composer menemukan 20 advisori pada lockfile awal. Versi Dompdf, PhpSpreadsheet, dan FPDI diperbarui di lockfile. Audit instalasi bersih berikutnya tidak menemukan advisori. Pemeriksaan ekstensi dan pembuatan contoh XLSX serta PDF berhasil dengan vendor dari lockfile baru di direktori sementara. Vendor XAMPP yang sudah terpasang dipertahankan.

## Preview PHP dengan output publik terpisah

Branch `fix/vercel-php-runtime` menggunakan `vercel-php@0.9.0` untuk `api/index.php`. Daftar di `deploy/routes.php` menentukan halaman PHP yang boleh dipanggil. `node deploy/public-assets.cjs` menyalin daftar aset eksplisit ke `vercel-public`, satu-satunya direktori statis untuk Vercel. Jangan atur Output Directory ke root repo. Composer tetap dikelola oleh runtime PHP.

Gunakan root directory repo, Framework Preset Other, dan konfigurasi `vercel.json` dari branch preview. Pastikan database preview, URL HTTPS, koneksi TLS sesuai layanan, sesi database, dan tabel dokumen sudah tersedia. Runtime komunitas masih perlu membuktikan dukungan semua ekstensi paket, termasuk gd. Build yang gagal tidak boleh diganti dengan deployment statis dari root.

Sebelum melanjutkan, batasi deployment lama yang pernah menyajikan PHP mentah lewat Vercel Deployment Protection. Jika tidak dapat diproteksi, hapus deployment yang terdampak dari dashboard sebagai pemilik proyek setelah memastikan deployment yang dipilih dan dampaknya terhadap domain. Mengunggah build baru saja tidak otomatis memproteksi semua URL deployment lama. Auto-deploy `main` tetap nonaktif sampai preview tervalidasi.
