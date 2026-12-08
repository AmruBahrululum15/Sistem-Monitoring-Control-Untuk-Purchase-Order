<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'koneksi.php';
require 'vendor/autoload.php'; // pastikan sudah "composer install"

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// koneksi
if (isset($mysqli) && $mysqli instanceof mysqli) {
    $conn = $mysqli;
} else {
    $conn = auth_db(false);
    if (!$conn) die("Koneksi gagal: ".mysqli_connect_error());
}

// Tambah Barang
if (isset($_POST['simpan_barang'])) {
    $nama_barang = $_POST['nama_barang'];
    $jumlah      = $_POST['jumlah'];
    $tanggal     = $_POST['tanggal'];

    $q = "INSERT INTO barang_consumable (nama_barang, jumlah, tanggal) 
          VALUES ('$nama_barang','$jumlah','$tanggal')";
    mysqli_query($conn, $q);
    header("Location: ".$_SERVER['PHP_SELF']);
    exit;
}

// Filter bulan & tahun
$bulan = isset($_POST['bulan']) ? intval($_POST['bulan']) : 0; // default 0 = semua
$tahun = isset($_POST['tahun']) ? intval($_POST['tahun']) : intval(date('Y'));
$search = isset($_POST['search']) ? mysqli_real_escape_string($conn, $_POST['search']) : '';

// Query dasar
$sql = "SELECT * FROM barang_consumable WHERE YEAR(tanggal)=$tahun";

// Jika bulan bukan 0 (berarti bukan "Semua"), tambahkan filter bulan
if ($bulan > 0) {
    $sql .= " AND MONTH(tanggal)=$bulan";
}

// Tambah filter pencarian jika ada
if (!empty($search)) {
    $sql .= " AND nama_barang LIKE '%$search%'";
}

$sql .= " ORDER BY tanggal DESC";
$result = mysqli_query($conn, $sql);
$total_data = mysqli_num_rows($result); 
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Barang Consumable</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"/>

  <style>
    .table-wrapper {
      max-height: 400px; /* tinggi area scroll */
      overflow-y: auto;
    }
    .table-wrapper table {
      margin-bottom: 0; /* hilangkan jarak bawah */
    }
  </style>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Barang Consumable'); ?>
<div class="wrapper">

  <!-- Sidebar -->


  <!-- Content Wrapper -->
  <div class="content-wrapper p-4">
    <h3>Barang Consumable</h3>

    <!-- Filter Form -->
    <form method="post" class="form-inline mb-3">
        <label class="mr-2">Bulan:</label>
        <select name="bulan" class="form-control mr-2">
          <option value="0" <?= ($bulan==0?'selected':'') ?>>Semua</option>
          <?php for ($i=1;$i<=12;$i++): ?>
            <option value="<?= $i ?>" <?= ($i==$bulan?'selected':'') ?>>
              <?= date('F', mktime(0,0,0,$i,10)) ?>
            </option>
          <?php endfor; ?>
        </select>

        <label class="mr-2">Tahun:</label>
        <select name="tahun" class="form-control mr-2">
          <?php for ($t=2022;$t<=date('Y');$t++): ?>
            <option value="<?= $t ?>" <?= ($t==$tahun?'selected':'') ?>><?= $t ?></option>
          <?php endfor; ?>
        </select>

        <input type="text" name="search" class="form-control mr-2" placeholder="Cari barang..." value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
    </form>

    <div class="mb-3">
      <button class="btn btn-primary" data-toggle="modal" data-target="#modalTambah"><i class="fas fa-plus"></i> Tambah Barang</button>
      <a href="export_excel_consumable.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&search=<?= urlencode($search) ?>" class="btn btn-success"><i class="fas fa-file-excel"></i> Export Excel</a>
      <a href="export_pdf_consumable.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&search=<?= urlencode($search) ?>" class="btn btn-danger"><i class="fas fa-file-pdf"></i> Export PDF</a>
    </div>

    <!-- CARD TABEL -->
    <div class="card">
      <div class="card-body p-0">
        <div class="table-wrapper">
          <table class="table table-bordered table-striped mb-0">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Barang</th>
                <th>Jumlah</th>
                <th>Tanggal</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
            <?php $no=1; while($row=mysqli_fetch_assoc($result)): ?>
              <tr>
                <td><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama_barang']) ?></td>
                <td><?= htmlspecialchars($row['jumlah']) ?></td>
                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                <td>
                  <a href="edit_barang_consumable.php?id=<?= $row['id'] ?>" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
                  <a href="hapus_barang_consumable.php?id=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Yakin hapus?')"><i class="fas fa-trash"></i> Hapus</a>
                </td>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Footer Data Info + Pagination -->
      <div class="card-footer d-flex justify-content-between align-items-center">
          <div>
              Showing 1 to <?= ($no-1) ?> of <?= $total_data ?> entries
          </div>
          <div>
              <ul class="pagination pagination-sm mb-0">
                  <li class="page-item disabled"><a class="page-link" href="#">Previous</a></li>
                  <li class="page-item active"><a class="page-link" href="#">1</a></li>
                  <li class="page-item"><a class="page-link" href="#">2</a></li>
                  <li class="page-item"><a class="page-link" href="#">Next</a></li>
              </ul>
          </div>
      </div>

      <!-- Footer Copyright -->
      <div class="card-footer text-center text-muted small">
          Copyright &copy; PT Namura Tehnik Sejahtera 2025
      </div>
    </div>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title">Tambah Barang</h5>
          <button type="button" class="close" data-dismiss="modal">&times;</button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" name="nama_barang" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Jumlah</label>
            <input type="number" name="jumlah" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="tanggal" class="form-control" required>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="simpan_barang" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/js/bootstrap.bundle.min.js"></script>

<?php app_close(); ?>
</body>
</html>
