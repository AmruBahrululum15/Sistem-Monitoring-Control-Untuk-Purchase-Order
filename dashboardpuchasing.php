<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
require 'koneksi.php';

$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$query = "SELECT * FROM po_masuk WHERE status_ppic = 'Diterima' AND MONTH(tanggal) = ? AND YEAR(tanggal) = ?";
$stmt = $mysqli->prepare($query);
$stmt->bind_param("ss", $bulan, $tahun);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Purchasing</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Dashboard Purchasing'); ?>
<div class="container mt-4">
  <h2>PO Diterima oleh PPIC</h2>

  <form method="get" class="row g-3 mb-3">
    <div class="col-md-3">
      <label for="bulan" class="form-label">Bulan</label>
      <select name="bulan" id="bulan" class="form-select">
        <?php for ($i = 1; $i <= 12; $i++): ?>
          <option value="<?= str_pad($i, 2, '0', STR_PAD_LEFT) ?>" <?= ($bulan == str_pad($i, 2, '0', STR_PAD_LEFT)) ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $i, 10)) ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-md-3">
      <label for="tahun" class="form-label">Tahun</label>
      <select name="tahun" id="tahun" class="form-select">
        <?php for ($y = 2022; $y <= date('Y'); $y++): ?>
          <option value="<?= $y ?>" <?= ($tahun == $y) ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="col-md-3 align-self-end">
      <button type="submit" class="btn btn-primary">Filter</button>
    </div>
    <div class="col-md-3 align-self-end">
      <button onclick="window.print()" class="btn btn-secondary">Cetak PDF</button>
      <a href="exportpomasuk.php?type=excel&status_ppic=Diterima&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="btn btn-success">Export Excel</a>
    </div>
  </form>

  <input type="text" id="searchInput" class="form-control mb-3" placeholder="Cari PO...">

  <table class="table table-bordered table-striped" id="poTable">
    <thead>
      <tr>
        <th>ID</th>
        <th>Nama Barang</th>
        <th>Supplier</th>
        <th>Tanggal PO</th>
        <th>Jumlah</th>
        <th>Status PPIC</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
          <td><?= $row['id'] ?></td>
          <td><?= $row['nama_barang'] ?></td>
          <td><?= $row['supplier'] ?></td>
          <td><?= $row['tanggal'] ?></td>
          <td><?= $row['jumlah'] ?></td>
          <td><?= $row['status_ppic'] ?></td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<script>
  $(document).ready(function () {
    $('#searchInput').on('keyup', function () {
      var value = $(this).val().toLowerCase();
      $('#poTable tbody tr').filter(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
      });
    });
  });
</script>
<?php app_close(); ?>
</body>
</html>
