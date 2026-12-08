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

// Ambil bulan & tahun dari filter
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Proses approve/reject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $status = $_POST['status'];
    $alasan = !empty($_POST['alasan']) ? $_POST['alasan'] : null;

    $stmt = $mysqli->prepare("UPDATE barang_pengiriman SET status = ?, reason_rejected = ? WHERE id = ?");
    $stmt->bind_param("ssi", $status, $alasan, $id);
    $stmt->execute();

    header("Location: approve_konfirmasi_pengiriman.php?bulan=$bulan&tahun=$tahun");
    exit;
}

// Ambil data sesuai bulan & tahun
$result = $controlpo->query("
    SELECT *
    FROM barang_pengiriman
    WHERE MONTH(tanggal) = '$bulan'
      AND YEAR(tanggal) = '$tahun'
    ORDER BY tanggal DESC
");

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Konfirmasi Pengiriman - PPIC</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">

    <style>
        /* Supaya tabel bisa discroll horizontal */
        .table-responsive {
            overflow-x: auto;
        }

        /* Batasi lebar kolom aksi */
        #tabelPPIC td:last-child, 
        #tabelPPIC th:last-child {
            max-width: 200px;
            white-space: normal;
            word-wrap: break-word;
        }

        /* Input alasan biar kecil */
        .form-control {
            font-size: 12px;
            padding: 2px 4px;
        }

        .btn-sm {
            margin-bottom: 2px;
        }

        /* 🔹 Perbesar dropdown "Show entries" */
        .dataTables_length select {
            width: 100px !important;   /* ubah sesuai kebutuhan, misalnya 100px */
            height: 35px !important;
            font-size: 14px;
        }
    </style>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Konfirmasi Pengiriman - PPIC'); ?>
<div class="wrapper">

    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid"><h4>Konfirmasi Pengiriman</h4></div>
        </section>

        <section class="content">
            <div class="container-fluid">

                <!-- Filter -->
                <div class="card">
                    <div class="card-body">
                        <form method="GET" class="form-inline mb-3">
                            <label class="mr-2">Bulan:</label>
                            <select name="bulan" class="form-control mr-2">
                                <?php for ($i = 1; $i <= 12; $i++): ?>
                                    <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" <?= ($bulan == str_pad($i, 2, '0', STR_PAD_LEFT)) ? 'selected' : '' ?>>
                                        <?= date('F', mktime(0, 0, 0, $i, 10)) ?>
                                    </option>
                                <?php endfor; ?>
                            </select>

                            <label class="mr-2">Tahun:</label>
                            <select name="tahun" class="form-control mr-2">
                                <?php for ($i = date('Y'); $i >= 2020; $i--): ?>
                                    <option value="<?= $i ?>" <?= ($tahun == $i) ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>

                            <button type="submit" class="btn btn-info">Filter</button>
                        </form>
                    </div>
                </div>

                <!-- Tabel -->
                <div class="card">
                    <div class="card-body table-responsive">
                        <table id="tabelPPIC" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>No PO</th>
                                    <th>Nama Barang</th>
                                    <th>Customer</th>
                                    <th>Jumlah</th>
                                    <th>Tanggal</th>
                                    <th>Pengirim</th>
                                    <th>Status</th>
                                    <th>Alasan Penolakan</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1; // nomor urut
                                while($row = $result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= $row['po_number'] ?? '-' ?></td>
                                    <td><?= $row['nama_barang'] ?></td>
                                    <td><?= $row['nama_supplier'] ?></td>
                                    <td><?= $row['jumlah'] ?></td>
                                    <td><?= $row['tanggal'] ?></td>
                                    <td><?= $row['pengirim'] ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'Diterima'): ?>
                                            <span class="badge badge-success">Diterima</span>
                                        <?php elseif ($row['status'] == 'Ditolak'): ?>
                                            <span class="badge badge-danger">Ditolak</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= $row['reason_rejected'] ?></td>
                                    <td>
                                        <?php if ($row['status'] == 'Pending'): ?>
                                            <form method="POST" class="mb-2">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <input type="hidden" name="status" value="Diterima">
                                                <button class="btn btn-success btn-sm" type="submit"><i class="fas fa-check"></i> Terima</button>
                                            </form>
                                            <form method="POST">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <input type="hidden" name="status" value="Ditolak">
                                                <input type="text" name="alasan" class="form-control mb-1" placeholder="Alasan" required>
                                                <button class="btn btn-danger btn-sm" type="submit"><i class="fas fa-times"></i> Tolak</button>
                                            </form>
                                        <?php else: ?>
                                            <em>-</em>
                                        <?php endif; ?>
                                    </td>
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

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
<script>
$(document).ready(function(){
    $('#tabelPPIC').DataTable({
        "lengthMenu": [ [10, 25, 50, -1], [10, 25, 50, "All"] ],
        "pageLength": 10
    });
});
</script>
<?php app_close(); ?>
</body>
</html>
