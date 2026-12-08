<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'function.php';
require 'cek.php';

// Koneksi ke database
$conn = auth_db(false);

// Memeriksa koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Mendapatkan bulan dan tahun yang dipilih dari form (jika ada)
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('m');
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Laporan Barang Masuk Per Bulan</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@7.1.2/dist/style.min.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Laporan Barang Masuk Per Bulan'); ?>


    <div class="ws-legacy-layout">

        <div class="ws-legacy-content">
            <main>
                <div class="container-fluid px-4">
                    <h1 class="mt-4">Laporan Barang Masuk Per Bulan</h1>

                    <!-- Form untuk Memilih Bulan dan Tahun -->
                    <form method="GET" action="">
                        <div class="mb-3">
                            <label for="month" class="form-label">Pilih Bulan:</label>
                            <select name="month" id="month" class="form-select" required>
                                <option value="">--Pilih Bulan--</option>
                                <?php
                                for ($m = 1; $m <= 12; $m++) {
                                    $selected = ($m == $selectedMonth) ? 'selected' : '';
                                    echo "<option value='$m' $selected>" . date('F', mktime(0, 0, 0, $m, 1)) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="year" class="form-label">Pilih Tahun:</label>
                            <select name="year" id="year" class="form-select" required>
                                <?php
                                $currentYear = date('Y');
                                for ($y = $currentYear; $y >= $currentYear - 5; $y--) {
                                    $selected = ($y == $selectedYear) ? 'selected' : '';
                                    echo "<option value='$y' $selected>$y</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">Tampilkan Data</button>
                        <a href="exportperbulan.php" class="btn btn-info">Export Data</a>
                    </form>

                    <!-- Tabel Laporan Barang Masuk -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <i class="fas fa-table me-1"></i>
                            Rekap Laporan Barang Masuk Bulanan
                        </div>
                        <div class="card-body">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>No PO</th>
                                        <th>Tanggal</th>
                                        <th>Nama Perusahaan</th>
                                        <th>Nama Barang</th>
                                        <th>Jumlah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Mengambil data barang masuk selama bulan dan tahun yang dipilih
                                    $query = "
                                        SELECT m.no_po, m.tanggal, m.nama_perusahaan, s.namabarang, m.qty
                                        FROM masuk m
                                        JOIN stock s ON m.id_barang = s.id_barang
                                        WHERE MONTH(m.tanggal) = $selectedMonth AND YEAR(m.tanggal) = $selectedYear
                                    ";
                                    $result = mysqli_query($conn, $query);

                                    // Memeriksa apakah query berhasil dieksekusi
                                    if (!$result) {
                                        die("Query gagal dijalankan: " . mysqli_error($conn));
                                    }

                                    // Mengecek jika ada data yang ditemukan
                                    if (mysqli_num_rows($result) > 0) {
                                        while ($data = mysqli_fetch_array($result)) {
                                            $no_po = $data['no_po'];
                                            $tanggal = $data['tanggal'];
                                            $nama_perusahaan = $data['nama_perusahaan'];
                                            $namabarang = $data['namabarang'];
                                            $qty = $data['qty'];

                                            ?>
                                            <tr>
                                                <td><?=$no_po;?></td>
                                                <td><?=$tanggal;?></td>
                                                <td><?=$nama_perusahaan;?></td>
                                                <td><?=$namabarang;?></td>
                                                <td><?=$qty;?></td>
                                            </tr>
                                            <?php
                                        }
                                    } else {
                                        echo "<tr><td colspan='5' class='text-center'>Tidak ada data untuk bulan ini.</td></tr>";
                                    }
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>

        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<?php app_close(); ?>
</body>
</html>
