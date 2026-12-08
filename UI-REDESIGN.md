# Redesain workspace Control PO

## Cakupan

- Administrator dan account approval memakai shell bersama dengan notifikasi pengajuan dan audit yang sudah tersedia.
- Purchasing mencakup dashboard, Data PO Masuk, pembelian, daftar dan detail pembelian, serta master barang.
- PPIC mencakup dashboard dan monitoring, detail dan keputusan PO, barang keluar, konfirmasi pengiriman, serta surat jalan.
- Produksi mencakup dashboard, indikator status, filter periodik, dan kontrol status yang sudah ada.
- Warehouse mencakup dashboard, finish good, inventaris consumable, barang keluar consumable, serta pengiriman dan halaman edit terkait.
- Finance mencakup invoice dan pemilihan barang. Invoice menampilkan kolom yang benar-benar tersedia di database, dengan detail serta unduhan PDF dan Excel.
- Laporan WIP mencakup dashboard lama, stok, barang masuk, barang keluar, laporan per bulan, dan halaman ekspornya.

## Implementasi

- `layouts/app.php` menentukan shell, navigasi per role, breadcrumb, profil, dan footer. Sidebar, modal native untuk Data PO Masuk, dan dropdown menggunakan `js/workspace.js`. Token serta komponen ada di `css/workspace.css`.
- Referensi stylesheet dan script AdminLTE dihapus dari halaman operasional yang aktif. Bootstrap masih menyediakan grid dan mekanisme modal pada modul warisan. DataTables, Chart.js, dan plugin ekspor yang masih dipakai tetap tersedia. File backup yang diblokir Apache tidak dimigrasikan.
- Data PO Masuk dan ekspornya memakai filter yang sama dari `layouts/po-filters.php`. Total nilai adalah penjumlahan kolom harga yang tersimpan. Urutan dan jumlah baris per halaman berlaku pada tampilan.
- Perubahan data PO Masuk dan keputusan di detail PPIC memeriksa role dan CSRF. Beberapa halaman lama yang membuka koneksi terpisah kini memakai konfigurasi koneksi yang sudah ada, termasuk saat pengujian pada database terpisah.
- Aplikasi tetap memakai PHP Native dan MySQLi. Redesign ini tidak membutuhkan migrasi database. Data uji untuk operasi tulis hanya dibuat pada salinan lokal terpisah.
- Profil di topbar menampilkan identitas akun dan menautkan pemulihan kata sandi saat email tersedia. Pengaturan profil mandiri dan global search belum memiliki backend.

## Hasil pengujian

- Workspace dipasang pada 46 halaman interaktif. Smoke test HTTP membuka 36 kombinasi role dan halaman dengan shell baru di enam role.
- Tes integrasi pada salinan database meliputi login, penolakan akses lintas role, pencarian PO, filter customer, tambah/edit/hapus PO, keputusan PPIC, ekspor PO Excel/PDF, dan ekspor Invoice Excel/PDF.
- Browser memeriksa Data PO Masuk pada 360, 390, 768, 1024, 1366, 1440, dan 1920 px. Pagination, sidebar collapse dan persistensi, drawer off-canvas, serta dialog Tambah dan Detail PO diuji secara interaktif. Halaman utama setiap role juga dibuka pada ukuran ponsel dan desktop.
- Pemeriksaan ini belum mencakup seluruh operasi tulis di modul pembelian, stok, dan pengiriman. Beberapa form, tabel, dan dialog lama memakai adaptor visual workspace dengan mekanisme Bootstrap atau DataTables yang sudah ada.

Jalankan ulang smoke test dengan `python layouts/test_workspace.py <test-base-url> <test-password-file>`. Jalankan hanya pada salinan database. Buat fixture aktif `ui_purchasing`, `ui_ppic`, `ui_produksi`, `ui_gudang`, `ui_finance`, dan `ui_admin` dengan role masing-masing serta sandi uji yang sama.
