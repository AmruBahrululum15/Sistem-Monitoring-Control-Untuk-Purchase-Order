<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php'; // Pastikan file ini menghubungkan ke database

// Koneksi ke database
$controlpo = auth_db(false);

if (!$controlpo) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
$id = $_GET['id'];
$pembelian = $conn->query("SELECT * FROM pembelian WHERE id = $id")->fetch_assoc();
$detail = $conn->query("SELECT * FROM pembelian_detail WHERE id_pembelian = $id");
?>

<!DOCTYPE html>
<html>
<head>
  <title>Detail Pembelian</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Detail Pembelian'); ?>
  <h3>Detail Pembelian - <?= htmlspecialchars($pembelian['no_pembelian']) ?></h3>
  <p><strong>Tanggal:</strong> <?= $pembelian['tanggal'] ?></p>
  <p><strong>Supplier:</strong><br><?= nl2br($pembelian['supplier']) ?></p>

  <table class="table table-bordered mt-3">
    <thead>
      <tr>
        <th>Item ID</th>
        <th>Description</th>
        <th>Unit</th>
        <th>Qty</th>
        <th>Harga</th>
        <th>Amount</th>
      </tr>
    </thead>
    <tbody>
      <?php while ($d = $detail->fetch_assoc()): ?>
      <tr>
        <td><?= htmlspecialchars($d['item_id']) ?></td>
        <td><?= nl2br(htmlspecialchars($d['description'])) ?></td>
        <td><?= $d['unit'] ?></td>
        <td><?= $d['quantity'] ?></td>
        <td><?= number_format($d['unit_price'], 2) ?></td>
        <td><?= number_format($d['amount'], 2) ?></td>
      </tr>
      <?php endwhile ?>
    </tbody>
  </table>
<?php app_close(); ?>
</body>
</html>
