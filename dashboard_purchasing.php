<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

// Ambil bulan yang dipilih dari GET, default bulan sekarang
$selected_month = isset($_GET['bulan']) ? (int)$_GET['bulan'] : date('n');

// TAMBAHAN: Ambil tahun yang dipilih dari GET, default tahun sekarang
$selected_year = isset($_GET['tahun']) ? (int)$_GET['tahun'] : date('Y');

$customerOrders = $mysqli->execute_query(
    'SELECT supplier, COUNT(*) AS total FROM po_masuk WHERE MONTH(tanggal)=? AND YEAR(tanggal)=? GROUP BY supplier ORDER BY total DESC, supplier',
    [$selected_month, $selected_year]
)->fetch_all(MYSQLI_ASSOC);
$maxOrders = (int) ($customerOrders[0]['total'] ?? 1);

// === Data Tabel PO (filter bulan dan tahun) ===
$query = "SELECT * FROM po_masuk 
          WHERE status_ppic != 'Belum Direspon' 
          AND MONTH(tanggal) = $selected_month
          AND YEAR(tanggal) = $selected_year
          ORDER BY created_at DESC";
$result = $mysqli->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Purchasing</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@5.15.4/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs4@1.11.3/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Dashboard Purchasing');
app_heading('Dashboard Purchasing', 'Pantau order pelanggan dan respons PPIC pada periode terpilih.');
$summary = $mysqli->execute_query("SELECT COUNT(*) AS total, COALESCE(SUM(jumlah),0) AS quantity, SUM(status_ppic = 'Belum Direspon') AS waiting FROM po_masuk WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?", [$selected_month,$selected_year])->fetch_assoc();
app_metrics(['PO periode ini'=>(int) $summary['total'], 'Quantity dipesan'=>(int) $summary['quantity'], 'Menunggu respons PPIC'=>(int) $summary['waiting']]);
?>
<div class="wrapper">

    <!-- Navbar -->


    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content pt-4">
            <div class="container-fluid">


                <!-- Filter Bulan dan Tahun -->
                <form method="GET" class="mb-3">
                    <div class="form-inline">
                        <label for="bulan" class="mr-2">Pilih Bulan:</label>
                        <select name="bulan" id="bulan" class="form-control mr-2">
                            <?php
                            $nama_bulan = [
                                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                            ];
                            foreach ($nama_bulan as $num => $name) {
                                $selected = ($num == $selected_month) ? 'selected' : '';
                                echo "<option value='$num' $selected>$name</option>";
                            }
                            ?>
                        </select>

                        <!-- TAMBAHAN: Filter Tahun -->
                        <label for="tahun" class="mr-2 ml-3">Tahun:</label>
                        <select name="tahun" id="tahun" class="form-control mr-2">
                            <?php
                            // Ambil tahun dari database untuk pilihan dropdown
                            $query_tahun = "SELECT DISTINCT YEAR(tanggal) as tahun FROM po_masuk ORDER BY tahun DESC";
                            $result_tahun = $mysqli->query($query_tahun);

                            // Tambahkan tahun sekarang jika belum ada
                            $tahun_options = [];
                            while ($row_tahun = $result_tahun->fetch_assoc()) {
                                $tahun_options[] = $row_tahun['tahun'];
                            }

                            // Jika tahun sekarang belum ada di database, tambahkan
                            if (!in_array(date('Y'), $tahun_options)) {
                                $tahun_options[] = date('Y');
                                sort($tahun_options);
                            }

                            // Tampilkan opsi tahun
                            foreach ($tahun_options as $tahun) {
                                $selected = ($tahun == $selected_year) ? 'selected' : '';
                                echo "<option value='$tahun' $selected>$tahun</option>";
                            }
                            ?>
                        </select>

                        <button type="submit" class="btn btn-primary">Filter</button>
                    </div>
                </form>

                <!-- Diagram Garis -->
                <div class="card card-primary card-outline mb-4">
                    <div class="card-header">
                        <h3 class="card-title">Jumlah PO Masuk pada <?= $nama_bulan[$selected_month] ?> <?= $selected_year ?> per Customer</h3>
                    </div>
                    <div class="card-body">
                        <?php if (!$customerOrders): ?>
                            <div class="ws-empty"><?= app_icon('file') ?><p>Belum ada order pelanggan pada periode ini.</p></div>
                        <?php else: ?>
                            <ul class="ws-bar-chart" aria-label="Jumlah PO per pelanggan">
                                <?php foreach ($customerOrders as $customer): ?>
                                    <li><span><?= auth_e($customer['supplier']) ?></span><meter min="0" max="<?= $maxOrders ?>" value="<?= (int) $customer['total'] ?>" aria-label="<?= auth_e($customer['supplier']) ?>"></meter><strong><?= (int) $customer['total'] ?></strong></li>
                                <?php endforeach ?>
                            </ul>
                        <?php endif ?>
                    </div>
                </div>

                <!-- Data Table -->
                <div class="card card-primary card-outline">
                    <div class="card-header">
                        <h3 class="card-title">Data PO Masuk (Sudah Direspon PPIC) - <?= $nama_bulan[$selected_month] ?> <?= $selected_year ?></h3>
                    </div>
                    <div class="card-body">
                        <table id="poTable" class="table table-bordered table-hover">
                            <thead class="thead-dark">
                                <tr>
                                    <th>No</th>
                                    <th>PO Number</th>
                                    <th>Customer</th>
                                    <th>Nama Barang</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal</th>
                                    <th>Status PPIC</th>
                                    <th>Catatan PPIC</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($row = $result->fetch_assoc()) : ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['po_number']) ?></td>
                                    <td><?= htmlspecialchars($row['supplier']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                                    <td><?= $row['jumlah'] ?></td>
                                    <td><?= date('d-m-Y', strtotime($row['tanggal'])) ?></td>
                                    <td>
                                        <?php if ($row['status_ppic'] == 'Diterima') : ?>
                                            <span class="badge badge-success">Diterima</span>
                                        <?php elseif ($row['status_ppic'] == 'Tidak Diterima') : ?>
                                            <span class="badge badge-danger">Tidak Diterima</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= nl2br(htmlspecialchars($row['catatan_penolakan'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>


</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/datatables.net@1.10.25/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs4@1.11.3/js/dataTables.bootstrap4.min.js"></script>

<script>
$(document).ready(function () {
    $('#poTable').DataTable({
        "responsive": true,
        "autoWidth": false,
    });
});

</script>
<?php app_close(); ?>
</body>
</html>