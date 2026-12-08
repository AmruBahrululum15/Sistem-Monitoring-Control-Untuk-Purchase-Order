<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

if ($_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $po_number = $_POST['po_number'];
    $supplier = $_POST['supplier'];
    $nama_barang = $_POST['nama_barang'];
    $jumlah = $_POST['jumlah'];
    $tanggal = $_POST['tanggal'];
    $harga = $_POST['harga'];

    $stmt = $mysqli->prepare("INSERT INTO po_masuk 
        (po_number, supplier, nama_barang, jumlah, tanggal, harga) 
        VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiss", $po_number, $supplier, $nama_barang, $jumlah, $tanggal, $harga);

    if ($stmt->execute()) {
        $_SESSION['success'] = "PO berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan PO: " . $stmt->error;
    }
    header("Location: datapomasuk.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah PO Baru</title>


<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Tambah PO Baru'); ?>
<div class="container mt-4">
    <h2>Tambah Purchase Order Baru</h2>
    <form method="POST">
        <div class="form-group">
            <label>Nomor PO</label>
            <input type="text" class="form-control" name="po_number" required>
        </div>

        <div class="form-group">
            <label>Supplier</label>
            <input type="text" class="form-control" name="supplier" required>
        </div>

        <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" class="form-control" name="nama_barang" required>
        </div>

        <div class="form-group">
            <label>Jumlah</label>
            <input type="number" class="form-control" name="jumlah" min="1" required>
        </div>

        <div class="form-group">
            <label>Tanggal PO</label>
            <input type="date" class="form-control" name="tanggal" required>
        </div>

        <div class="form-group">
            <label>Harga (Rp)</label>
            <input type="number" class="form-control" name="harga" step="0.01" required>
        </div>

        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="datapomasuk.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
<?php app_close(); ?>
</body>
</html>