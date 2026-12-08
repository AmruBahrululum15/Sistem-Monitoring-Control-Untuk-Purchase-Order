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


// Ambil filter bulan dan tahun
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

// Query berdasarkan bulan & tahun
$query = "SELECT no_surat, tanggal, no_po, nama_customer, alamat_customer, pengirim, no_kendaraan 
          FROM surat_jalan 
          WHERE MONTH(tanggal) = '$bulan' AND YEAR(tanggal) = '$tahun'
          GROUP BY no_surat 
          ORDER BY tanggal DESC";

$result = mysqli_query($controlpo, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Surat Jalan</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        .content-wrapper { padding: 20px; }
        .search-box { max-width: 300px; margin-bottom: 15px; }
        .table th, .table td { vertical-align: middle; }
    </style>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Data Surat Jalan'); ?>
<div class="wrapper">

    <!-- Navbar -->


    <!-- Sidebar -->


    <!-- Content -->
    <div class="content-wrapper">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h4 class="mb-0">Data Surat Jalan</h4>
                    <input type="text" id="searchInput" class="form-control search-box" placeholder="Cari No Surat...">
                </div>
                <div class="card-body">
                    <!-- Form Filter -->
                    <form method="GET" class="form-inline mb-3">
                        <label class="mr-2">Bulan:</label>
                        <select name="bulan" class="form-control mr-3">
                            <?php for ($m=1; $m<=12; $m++): ?>
                                <option value="<?= sprintf('%02d',$m) ?>" <?= $bulan == sprintf('%02d',$m) ? 'selected' : '' ?>>
                                    <?= date('F', mktime(0,0,0,$m,1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <label class="mr-2">Tahun:</label>
                        <select name="tahun" class="form-control mr-3">
                            <?php for ($y=2020; $y<=date('Y'); $y++): ?>
                                <option value="<?= $y ?>" <?= $tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                        <button type="submit" class="btn btn-success mr-2"><i class="fas fa-search"></i> Tampilkan</button>
                        <a href="export_surat_jalan_bulanan.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-danger" target="_blank">
                            <i class="fas fa-file-pdf"></i> Export PDF
                        </a>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover table-bordered mb-0" id="suratTable">
                            <thead class="thead-light">
                                <tr>
                                    <th>No</th>
                                    <th>No Surat</th>
                                    <th>No PO</th>
                                    <th>Tanggal</th>
                                    <th>Customer</th>
                                    <th>Alamat</th>
                                    <th>Driver</th>
                                    <th>No Kendaraan</th>
                                    <th style="width: 150px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($row['no_surat']) ?></td>
                                        <td><?= htmlspecialchars($row['no_po']) ?></td>
                                        <td><?= htmlspecialchars($row['tanggal']) ?></td>
                                        <td><?= htmlspecialchars($row['nama_customer']) ?></td>
                                        <td><?= htmlspecialchars($row['alamat_customer']) ?></td>
                                        <td><?= htmlspecialchars($row['pengirim']) ?></td>
                                        <td><?= htmlspecialchars($row['no_kendaraan']) ?></td>
                                        <td>
                                            <a href="export_surat_jalan.php?no_surat=<?= urlencode($row['no_surat']) ?>" class="btn btn-sm btn-primary mb-1" target="_blank"><i class="fas fa-file-pdf"></i> Export</a>
                                            <a href="hapus_surat_jalan.php?no_surat=<?= urlencode($row['no_surat']) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus surat jalan ini?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                                <?php if ($no === 1): ?>
                                    <tr><td colspan="9" class="text-center">Belum ada data surat jalan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
    // Fitur pencarian berdasarkan No Surat Jalan
    document.getElementById("searchInput").addEventListener("keyup", function () {
        const filter = this.value.toUpperCase();
        const rows = document.querySelectorAll("#suratTable tbody tr");
        rows.forEach(row => {
            const noSuratCell = row.cells[1];
            if (noSuratCell) {
                const textValue = noSuratCell.textContent || noSuratCell.innerText;
                row.style.display = textValue.toUpperCase().indexOf(filter) > -1 ? "" : "none";
            }
        });
    });
</script>

<!-- Footer -->

<?php app_close(); ?>
</body>
</html>
