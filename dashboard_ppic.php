<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}


$bulan  = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun  = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$search = isset($_GET['search']) ? $_GET['search'] : '';

if (!empty($search)) {
    $query = "SELECT * FROM po_masuk 
              WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? 
              AND (po_number LIKE ? OR supplier LIKE ? OR nama_barang LIKE ?) 
              ORDER BY created_at DESC";
    $like = "%" . $search . "%";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("sssss", $bulan, $tahun, $like, $like, $like);
} else {
    $query = "SELECT * FROM po_masuk 
              WHERE MONTH(tanggal) = ? AND YEAR(tanggal) = ? 
              ORDER BY created_at DESC";
    $stmt = $mysqli->prepare($query);
    $stmt->bind_param("ss", $bulan, $tahun);
}

$stmt->execute();
$result = $stmt->get_result();
$total_rows = $result->num_rows;

$notifQuery = "SELECT COUNT(*) AS new_po FROM po_masuk WHERE DATE(tanggal) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
$notifResult = $mysqli->query($notifQuery);
$notifCount = $notifResult->fetch_assoc()['new_po'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard PPIC</title>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>

<body class="ws-app">
<?php app_open('Dashboard PPIC');
app_heading('Dashboard PPIC', 'Tinjau status dan tanggapi purchase order pelanggan.');
$summary = $mysqli->execute_query("SELECT SUM(status_ppic = 'Belum Direspon') AS waiting, SUM(status_ppic = 'Diterima') AS approved, SUM(status_ppic = 'Tidak Diterima') AS rejected FROM po_masuk WHERE MONTH(tanggal)=? AND YEAR(tanggal)=?", [$bulan,$tahun])->fetch_assoc();
app_metrics(['Menunggu respons'=>(int) $summary['waiting'], 'Diterima'=>(int) $summary['approved'], 'Ditolak'=>(int) $summary['rejected']]);
?>

<div class="wrapper">


    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">

                <div class="alert alert-info mt-2">
                    <i class="fas fa-bell"></i> Notifikasi: <strong><?= $notifCount ?></strong> PO baru dalam 7 hari terakhir.
                </div>
            </div>
        </div>

        <div class="content">
            <div class="container-fluid">

                <br>
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">Filter Data</h3>
                    </div>
                    <div class="card-body">
                       <form method="GET" action="dashboard_ppic.php" class="form-inline">
                            <label class="mr-2">Bulan:</label>
                            <select name="bulan" class="form-control mr-2">
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= sprintf("%02d", $i) ?>" <?= ($bulan == sprintf("%02d", $i)) ? 'selected' : '' ?>>
                                        <?= date("F", mktime(0, 0, 0, $i, 1)) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                            <label class="mr-2">Tahun:</label>
                            <select name="tahun" class="form-control mr-2">
                                <?php for ($i = date('Y') - 5; $i <= date('Y'); $i++): ?>
                                    <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header d-flex justify-content-between">
                        <h3 class="card-title">Data PO Masuk</h3>
                        <div class="d-flex">
                            <!-- Form Search -->
                            <form method="GET" action="dashboard_ppic.php" class="form-inline mr-2">
                                <input type="hidden" name="bulan" value="<?= $bulan ?>">
                                <input type="hidden" name="tahun" value="<?= $tahun ?>">
                                <input type="text" name="search" class="form-control" placeholder="Cari PO / Barang" value="<?= htmlspecialchars($search) ?>">
                                <button type="submit" class="btn btn-secondary ml-2"><i class="fas fa-search"></i> Cari</button>
                            </form>
                            <!-- Tombol Export -->
                            <div>
                                <a href="export_po_masuk.php?type=excel&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-success">
                                    <i class="fas fa-file-excel"></i> Export Excel
                                </a>
                                <a href="export_po_masuk.php?type=pdf&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-danger">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($total_rows > 0): ?>
                            <table id="table_po_masuk" class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>PO Number</th>
                                        <th>Nama Customer</th>
                                        <th>Nama Barang</th>
                                        <th>Jumlah</th>
                                        <th>Tanggal</th>
                                        <th>Harga</th>
                                        <th>Status</th>
                                        <th>Catatan Penolakan</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                               <tbody>
<?php while ($row = $result->fetch_assoc()): ?>
    <tr> 
        <td></td> <!-- kosong, nanti diisi otomatis DataTables -->
        <td><?= htmlspecialchars($row['po_number']) ?></td>
        <td><?= htmlspecialchars($row['supplier']) ?></td>
        <td><?= htmlspecialchars($row['nama_barang']) ?></td>
        <td><?= htmlspecialchars($row['jumlah']) ?></td>
        <td><?= htmlspecialchars($row['tanggal']) ?></td>
        <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
        <td><?php if ($row['status_ppic'] == 'Diterima') : ?>
                                            <span class="badge badge-success">Diterima</span>
                                        <?php elseif ($row['status_ppic'] == 'Tidak Diterima') : ?>
                                            <span class="badge badge-danger">Tidak Diterima</span>
                                        <?php endif; ?></td>
        <td><?= $row['status_ppic'] == 'Tidak Diterima' ? htmlspecialchars($row['catatan_penolakan']) : '-' ?></td>
        <td>

            <a href="detail_po.php?id=<?= $row['id'] ?>" class="btn btn-info btn-sm">Detail</a>
        </td>
    </tr>
<?php endwhile; ?>
</tbody>

                            </table>
                        <?php else: ?>
                            <div class="alert alert-warning text-center">
                                <i class="fas fa-exclamation-triangle"></i> Tidak ada data PO untuk bulan <strong><?= date("F", mktime(0, 0, 0, $bulan, 1)) ?></strong> tahun <strong><?= $tahun ?></strong>.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>

<script>
$(document).ready(function() {
    var t = $('#table_po_masuk').DataTable({
        "paging": true,
        "lengthChange": true,
        "searching": true,
        "ordering": true,
        "info": true,
        "autoWidth": false,
        "responsive": true,
        "columnDefs": [{
            "searchable": false,
            "orderable": false,
            "targets": 0   // kolom pertama (No Urut)
        }],
        "order": [[1, 'desc']] // biar default tetap urut pakai kolom PO Number
    });

    // Nomor urut per halaman
    t.on('order.dt search.dt draw.dt', function() {
        let i = 1;
        t.cells(null, 0, { search: 'applied', order: 'applied' })
         .every(function(cell) {
            this.data(i++);
        });
    }).draw();
});
</script>

<?php app_close(); ?>
</body>
</html>
