<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

// Koneksi ke database
$controlpo = auth_db(false);
if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// Hak akses
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'purchasing') {
    header("Location: login.php");
    exit();
}

$bulan = auth_input('bulan', $_GET);
$tahun = auth_input('tahun', $_GET);
$search = trim(auth_input('search', $_GET));
$clauses = [];
$params = [];
if ($bulan !== '') {
    $clauses[] = 'MONTH(tanggal) = ?';
    $params[] = (int) $bulan;
}
if ($tahun !== '') {
    $clauses[] = 'YEAR(tanggal) = ?';
    $params[] = (int) $tahun;
}
if ($search !== '') {
    $clauses[] = '(no_pembelian LIKE ? OR supplier LIKE ?)';
    array_push($params, '%' . $search . '%', '%' . $search . '%');
}
$where = $clauses ? ' WHERE ' . implode(' AND ', $clauses) : '';
$data = $controlpo->execute_query('SELECT * FROM pembelian' . $where . ' ORDER BY id DESC', $params);

// Fungsi menghitung total amount dari detail pembelian
function getTotalAmount($id_pembelian, $conn) {
    $result = mysqli_query($conn, "SELECT SUM(amount) AS total FROM pembelian_detail WHERE id_pembelian = $id_pembelian");
    $data = mysqli_fetch_assoc($result);
    return $data['total'] ?? 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Purchasing</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free/css/all.min.css">

    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Daftar Pembelian'); ?>
<div class="wrapper">

    <!-- Navbar -->




    <!-- Content -->
    <div class="content-wrapper p-4">
        <div class="container-fluid">
            <h3>Daftar Pembelian</h3>

            <!-- Filter Form -->
            <form method="GET" class="mb-4">
                <div class="row">
                    <div class="col-md-3">
                        <label>Bulan</label>
                        <select name="bulan" class="form-control">
                            <option value="">Semua</option>
                            <?php for ($b = 1; $b <= 12; $b++): ?>
                                <option value="<?= $b ?>" <?= ($bulan == $b) ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0, 0, 0, $b, 10)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Tahun</label>
                        <select name="tahun" class="form-control">
                            <option value="">Semua</option>
                            <?php for ($t = 2022; $t <= date('Y'); $t++): ?>
                                <option value="<?= $t ?>" <?= ($tahun == $t) ? 'selected' : '' ?>>
                                    <?= $t ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label>Cari</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="No Pembelian / Supplier">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary mr-2">Filter</button>
                        <a href="pembelian_list.php" class="btn btn-secondary">Reset</a>
                    </div>
                </div>
            </form>

            <!-- Export -->
            <a href="export_pembelian_filter.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&search=<?= urlencode($search) ?>" class="btn btn-danger mb-3" target="_blank">Export laporan PDF</a>

            <!-- Table -->
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>No Pembelian</th>
                        <th>Tanggal</th>
                        <th>Supplier</th>
                        <th>Total Amount</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1; 
                    $grand_total = 0;
                    while ($row = $data->fetch_assoc()): 
                        $id_pembelian = $row['id'];
                        $total = getTotalAmount($id_pembelian, $controlpo);
                        $grand_total += $total;
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= $row['no_pembelian'] ?></td>
                        <td><?= $row['tanggal'] ?></td>
                        <td><?= $row['supplier'] ?></td>
                        <td>Rp <?= number_format($total, 0, ',', '.') ?></td>
                        <td>
                            <a href="export_pembelian.php?no=<?= $row['no_pembelian'] ?>" class="btn btn-primary btn-sm" target="_blank">Export PDF</a>
                            <a href="pembelian_edit.php?no=<?= $row['no_pembelian'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <a href="hapus_pembelian.php?no=<?= $row['no_pembelian'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus data?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-right">Total Keseluruhan:</th>
                        <th colspan="2">Rp <?= number_format($grand_total, 0, ',', '.') ?></th>
                    </tr>
                </tfoot>
            </table>

            <a href="pembelian.php" class="btn btn-success">+ Tambah Pembelian</a>
        </div>
    </div>
</div>
<?php app_close(); ?>
</body>
</html>
