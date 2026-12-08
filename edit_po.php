<?php require_once __DIR__ . '/auth/guard.php'; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
require 'function.php';

if ($_SESSION['role'] !== 'ppic') {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'];
$po = $mysqli->query("SELECT * FROM po_masuk WHERE id = $id")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];

    $stmt = $mysqli->prepare("UPDATE po_masuk SET 
        po_number = ?, 
        supplier = ?, 
        nama_barang = ?,
        jumlah = ?,
        tanggal = ?,
        harga = ?,
        status = ?
        WHERE id = ?");

    $stmt->bind_param("sssissi", 
        $_POST['po_number'],
        $_POST['supplier'],
        $_POST['nama_barang'],
        $_POST['jumlah'],
        $_POST['tanggal'],
        $_POST['harga'],
        $status,
        $id
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "PO berhasil diupdate!";
    } else {
        $_SESSION['error'] = "Error: " . $stmt->error;
    }
    header("Location: datapomasuk.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit PO</title>


<link rel="stylesheet" href="assets/compat/bootstrap4.min.css">
<?php require_once __DIR__ . '/layouts/app.php'; app_head(); ?>
</head>
<body class="ws-app">
<?php app_open('Edit PO'); ?>
<div class="container mt-4">
    <h2>Edit PO: <?= $po['po_number'] ?></h2>

    <form method="POST">
        <!-- Form fields sama seperti create_po.php -->
        <!-- Tambahkan dropdown untuk status -->
        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status">
                <option value="Pending" <?= $po['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                <option value="Approved" <?= $po['status'] == 'Approved' ? 'selected' : '' ?>>Approved</option>
                <option value="Rejected" <?= $po['status'] == 'Rejected' ? 'selected' : '' ?>>Rejected</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Update</button>
        <a href="datapomasuk.php" class="btn btn-secondary">Batal</a>
    </form>
</div>
<?php app_close(); ?>
</body>
</html>